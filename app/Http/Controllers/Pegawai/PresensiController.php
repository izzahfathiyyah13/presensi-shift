<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Concerns\ChecksMobileDevice;
use App\Http\Controllers\Controller;
use App\Models\Izin;
use App\Models\Log;
use App\Models\Presensi;
use App\Models\PresensiLocation;
use App\Models\ShiftSchedule;
use App\Models\User;
use App\Services\InAppNotifier;
use App\Services\TelegramNotifier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class PresensiController extends Controller
{
    use ChecksMobileDevice;

    private const MAX_GPS_ACCURACY_METERS = 200;
    private const MIN_LOCATION_TOLERANCE_METERS = 35;
    private const MAX_LOCATION_TOLERANCE_METERS = 80;

    public function index(Request $request)
    {
        $userId = Auth::id();
        if (!$userId) {
            return redirect()->route('login');
        }

        // Validasi: hanya mobile device yang boleh absen
        if (!$this->isMobileDevice($request)) {
            return view('pegawai.presensi.index', [
                'errorMessage' => 'Presensi hanya dapat dilakukan melalui perangkat mobile (smartphone/tablet). Silakan gunakan smartphone untuk melakukan absen.',
                'shiftSchedule' => null,
                'presensiMode' => null,
                'presensiDate' => null,
                'hasIzinToday' => false,
                'existingPresensi' => null,
                'windowInfo' => null,
                'outsideMessage' => null,
                'activeLocation' => null,
                'activeLocationPayload' => null,
                'isRadiusValidationActive' => false,
                'presensiBlockedMessage' => null,
            ]);
        }

        $context = $this->resolvePresensiContext($userId, now());
        $hasIzinToday = $this->hasIzinOnDate($userId, $context['presensi_date']);
        $pegawai = User::with('unitKerja')->find($userId);
        $activeLocation = $this->resolveActiveLocationForUser($pegawai);
        $isRadiusValidationActive = $this->isRadiusValidationActiveForUser($pegawai);
        $activeLocationPayload = $activeLocation
            ? [
                'name' => $activeLocation->nama_lokasi,
                'latitude' => (float) $activeLocation->latitude,
                'longitude' => (float) $activeLocation->longitude,
                'radius_meter' => (int) $activeLocation->radius_meter,
                'is_radius_active' => $isRadiusValidationActive,
            ]
            : null;
        $existingPresensi = null;
        $presensiBlockedMessage = null;

        if ($context['schedule']) {
            $existingPresensi = $this->findPresensiByMode(
                $userId,
                $context['presensi_date'],
                (int) $context['schedule']->shift_id,
                (string) $context['mode']
            );

            if ($existingPresensi && $context['mode'] === 'masuk' && $existingPresensi->jam_masuk) {
                $presensiBlockedMessage = 'Anda sudah melakukan absen masuk untuk jadwal ini.';
            } elseif ($existingPresensi && $context['mode'] === 'keluar' && $existingPresensi->jam_keluar) {
                $presensiBlockedMessage = 'Anda sudah melakukan absen keluar untuk jadwal ini.';
            }
        }

        return view('pegawai.presensi.index', [
            'shiftSchedule' => $context['schedule'],
            'presensiMode' => $context['mode'],
            'presensiDate' => $context['presensi_date'],
            'hasIzinToday' => $hasIzinToday,
            'existingPresensi' => $existingPresensi,
            'windowInfo' => $context['window_info'],
            'outsideMessage' => $context['outside_message'],
            'activeLocation' => $activeLocation,
            'activeLocationPayload' => $activeLocationPayload,
            'isRadiusValidationActive' => $isRadiusValidationActive,
            'presensiBlockedMessage' => $presensiBlockedMessage,
        ]);
    }

    public function store(Request $request)
    {
        $userId = Auth::id();
        if (!$userId) {
            return redirect()->route('login');
        }

        // Validasi: hanya mobile device yang boleh absen
        if (!$this->isMobileDevice($request)) {
            return back()->with('error', 'Presensi hanya dapat dilakukan melalui perangkat mobile (smartphone/tablet). Silakan gunakan smartphone untuk melakukan absen.');
        }

        // Validasi: Blokir jika ada indikasi developer tools / inspect mode
        if ($this->detectDeveloperToolsActivity($request)) {
            $this->logPresensiSecurityEvent(
                $request,
                'presensi_blocked_devtools',
                'Presensi ditolak karena terdeteksi akses developer tools atau request tidak normal.'
            );
            return back()->with('error', 'Presensi tidak dapat dilakukan. Sistem terdeteksi akses tools pengembang atau akses tidak normal dari perangkat Anda.');
        }

        $request->validate([
            'foto' => 'required|file|mimetypes:image/webp|max:2048',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'gps_accuracy_meter' => 'required|numeric|min:0.1|max:1000',
            'gps_captured_at' => 'required|date',
            'client_mobile_check' => 'required|in:1',
            'client_security_check' => 'required|in:1',
            'client_platform' => 'nullable|string|max:80',
            'client_ua_platform' => 'nullable|string|max:80',
        ]);

        $now = now();
        $context = $this->resolvePresensiContext($userId, $now);

        if (!$context['schedule']) {
            return back()->with('error', 'Tidak ada jadwal shift yang aktif untuk waktu ini.');
        }

        if (!$context['mode']) {
            return back()->with('error', $context['outside_message'] ?? 'Presensi belum tersedia atau sudah ditutup.');
        }

        $pegawai = User::with(['atasan', 'unitKerja', 'presensiLocation.unitKerja'])->find($userId);
        if (!$pegawai?->atasan_id) {
            return back()->with('error', 'Presensi tidak dapat diproses karena atasan penanggung jawab belum ditetapkan admin.');
        }

        $activeLocation = $this->resolveActiveLocationForUser($pegawai);
        $isRadiusValidationActive = $this->isRadiusValidationActiveForUser($pegawai);
        $isFreeRadiusMode = !$isRadiusValidationActive || !$activeLocation || ((float) ($activeLocation->radius_meter ?? 0) <= 0);

        if ($request->latitude === null || $request->longitude === null) {
            return back()->with('error', 'Lokasi GPS wajib diaktifkan untuk melakukan presensi.');
        }

        $gpsCapturedAt = Carbon::parse($request->gps_captured_at);
        if ($gpsCapturedAt->lt($now->copy()->subMinutes(5)) || $gpsCapturedAt->gt($now->copy()->addMinute())) {
            return back()->with('error', 'Data GPS sudah kedaluwarsa. Ambil ulang lokasi lalu coba lagi.');
        }

        $gpsAccuracy = (float) $request->gps_accuracy_meter;

        if ($gpsAccuracy > self::MAX_GPS_ACCURACY_METERS) {
            return back()->with('error', 'Akurasi GPS terlalu lemah. Dekatkan perangkat ke area terbuka lalu coba lagi.');
        }

        if (!$isFreeRadiusMode) {
            $distanceMeters = $this->calculateDistanceMeters(
                (float) $request->latitude,
                (float) $request->longitude,
                (float) $activeLocation->latitude,
                (float) $activeLocation->longitude
            );

            $allowedDistanceMeters = $this->resolveAllowedDistanceMeters((float) $activeLocation->radius_meter, $gpsAccuracy);

            if ($distanceMeters > $allowedDistanceMeters) {
                return back()->with('error', 'Anda berada di luar radius lokasi presensi ' . $activeLocation->nama_lokasi . '. Jarak Anda sekitar ' . number_format($distanceMeters) . ' meter, batas toleransi saat ini ' . number_format($allowedDistanceMeters) . ' meter.');
            }
        }

        $presensiDate = $context['presensi_date'];

        if ($this->hasIzinOnDate($userId, $presensiDate)) {
            return back()->with('error', 'Tanggal ini sudah tercatat sebagai izin. Presensi dinonaktifkan.');
        }

        $fileName = 'presensi/' . $context['mode'] . '_' . $userId . '_' . $now->format('Ymd_His') . '.webp';
        $request->file('foto')->storeAs('presensi', basename($fileName), 'public');

        DB::beginTransaction();
        try {
            $presensi = $this->findPresensiByMode(
                $userId,
                $presensiDate,
                (int) $context['schedule']->shift_id,
                (string) $context['mode'],
                true
            );

            if ($context['mode'] === 'masuk') {
                if ($presensi?->jam_masuk) {
                    DB::rollBack();
                    return back()->with('error', 'Anda sudah melakukan absen masuk untuk jadwal ini.');
                }

                if (!$presensi) {
                    $createPayload = [
                        'user_id' => $userId,
                        'shift_id' => $context['schedule']->shift_id,
                        'presensi_mode' => 'masuk',
                        'tanggal' => $presensiDate,
                        'jam_masuk' => $now->toTimeString(),
                        'foto_masuk' => $fileName,
                        'latitude' => $request->latitude,
                        'longitude' => $request->longitude,
                        'gps_captured_at' => $gpsCapturedAt,
                        'status' => 'menunggu',
                        'waktu_batas_validasi' => $now->copy()->addDays(3),
                    ];
                    if (Schema::hasColumn('presensis', 'atasan_id')) {
                        $createPayload['atasan_id'] = $pegawai->atasan_id;
                    }
                    $presensi = Presensi::create($createPayload);
                } else {
                    $updatePayload = [
                        'presensi_mode' => 'masuk',
                        'jam_masuk' => $now->toTimeString(),
                        'foto_masuk' => $fileName,
                        'latitude' => $request->latitude,
                        'longitude' => $request->longitude,
                        'gps_captured_at' => $gpsCapturedAt,
                        'status' => 'menunggu',
                        'waktu_batas_validasi' => $now->copy()->addDays(3),
                        'tanggal_validasi' => null,
                        'keterangan_validasi' => null,
                    ];
                    if (Schema::hasColumn('presensis', 'atasan_id')) {
                        $updatePayload['atasan_id'] = $pegawai->atasan_id;
                    }
                    $presensi->update($updatePayload);
                }
            } else {
                if ($presensi?->jam_keluar) {
                    DB::rollBack();
                    return back()->with('error', 'Anda sudah melakukan absen keluar untuk jadwal ini.');
                }

                if (!$presensi) {
                    $createPayload = [
                        'user_id' => $userId,
                        'shift_id' => $context['schedule']->shift_id,
                        'presensi_mode' => 'keluar',
                        'tanggal' => $presensiDate,
                        'jam_keluar' => $now->toTimeString(),
                        'foto_keluar' => $fileName,
                        'latitude' => $request->latitude,
                        'longitude' => $request->longitude,
                        'gps_captured_at' => $gpsCapturedAt,
                        'status' => 'menunggu',
                        'waktu_batas_validasi' => $now->copy()->addDays(3),
                    ];
                    if (Schema::hasColumn('presensis', 'atasan_id')) {
                        $createPayload['atasan_id'] = $pegawai->atasan_id;
                    }
                    $presensi = Presensi::create($createPayload);
                } else {
                    $updatePayload = [
                        'presensi_mode' => 'keluar',
                        'jam_keluar' => $now->toTimeString(),
                        'foto_keluar' => $fileName,
                        'latitude' => $request->latitude,
                        'longitude' => $request->longitude,
                        'gps_captured_at' => $gpsCapturedAt,
                        'status' => 'menunggu',
                        'waktu_batas_validasi' => $now->copy()->addDays(3),
                        'tanggal_validasi' => null,
                        'keterangan_validasi' => null,
                    ];
                    if (Schema::hasColumn('presensis', 'atasan_id')) {
                        $updatePayload['atasan_id'] = $pegawai->atasan_id;
                    }
                    $presensi->update($updatePayload);
                }
            }

            Log::create([
                'user_id' => $userId,
                'aktivitas' => 'Presensi ' . ucfirst($context['mode']),
                'keterangan' => 'Presensi ' . $context['mode'] . ' pada tanggal ' . $presensiDate,
                'ip_address' => $request->ip(),
            ]);

            $this->notifyAtasan($presensi ?? null, $context['mode']);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Terjadi kesalahan saat menyimpan presensi.');
        }

        return back()->with('success', 'Presensi ' . $context['mode'] . ' berhasil dikirim dan menunggu validasi.');
    }

    public function riwayat()
    {
        $userId = Auth::id();
        if (!$userId) {
            return redirect()->route('login');
        }

        $startDateInput = trim((string) request('start_date', ''));
        $endDateInput = trim((string) request('end_date', ''));
        $status = request('status', 'semua');
        $shouldShow = request()->boolean('tampilkan');

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDateInput)) {
            $startDateInput = '';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDateInput)) {
            $endDateInput = '';
        }

        $startDateFilter = $startDateInput !== ''
            ? Carbon::createFromFormat('Y-m-d', $startDateInput)->startOfDay()
            : null;
        $endDateFilter = $endDateInput !== ''
            ? Carbon::createFromFormat('Y-m-d', $endDateInput)->endOfDay()
            : null;

        if ($startDateFilter && $endDateFilter && $startDateFilter->gt($endDateFilter)) {
            [$startDateFilter, $endDateFilter] = [$endDateFilter, $startDateFilter];
            $startDateInput = $startDateFilter->format('Y-m-d');
            $endDateInput = $endDateFilter->format('Y-m-d');
        }

        $presensiRows = collect();
        if ($shouldShow) {
            $presensiQuery = Presensi::with('shift')
                ->where('user_id', $userId);

            if ($startDateFilter) {
                $presensiQuery->whereDate('tanggal', '>=', $startDateFilter->toDateString());
            }

            if ($endDateFilter) {
                $presensiQuery->whereDate('tanggal', '<=', $endDateFilter->toDateString());
            }

            $presensiRows = $presensiQuery
                ->orderBy('tanggal', 'desc')
                ->orderBy('created_at', 'desc')
                ->get();
        }

        $presensiDates = $presensiRows->pluck('tanggal')->unique()->flip();

        $izinRows = collect();
        if ($shouldShow) {
            $izinQuery = Izin::query()
                ->where('user_id', $userId);

            if ($startDateFilter && $endDateFilter) {
                $izinQuery->whereDate('tanggal_mulai', '<=', $endDateFilter->toDateString())
                    ->whereDate('tanggal_selesai', '>=', $startDateFilter->toDateString());
            } elseif ($startDateFilter) {
                $izinQuery->whereDate('tanggal_selesai', '>=', $startDateFilter->toDateString());
            } elseif ($endDateFilter) {
                $izinQuery->whereDate('tanggal_mulai', '<=', $endDateFilter->toDateString());
            }

            $izinRows = $izinQuery->get();
        }

        $izinEvents = collect();
        foreach ($izinRows as $izin) {
            $startDate = Carbon::parse($izin->tanggal_mulai)->startOfDay();
            $endDate = Carbon::parse($izin->tanggal_selesai)->startOfDay();

            if ($startDateFilter && $startDate->lt($startDateFilter)) {
                $startDate = $startDateFilter->copy()->startOfDay();
            }
            if ($endDateFilter && $endDate->gt($endDateFilter)) {
                $endDate = $endDateFilter->copy()->startOfDay();
            }

            if ($endDate->lt($startDate)) {
                continue;
            }

            for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
                $dateKey = $date->toDateString();

                if ($presensiDates->has($dateKey)) {
                    continue;
                }

                $izinEvents->push((object) [
                    'tanggal' => $dateKey,
                    'presensi_mode' => null,
                    'resolved_mode' => null,
                    'mode_label' => null,
                    'waktu_presensi' => null,
                    'foto_presensi' => null,
                    'shift' => null,
                    'jam_masuk' => null,
                    'jam_keluar' => null,
                    'foto_masuk' => null,
                    'foto_keluar' => null,
                    'status' => 'izin',
                    'status_label' => 'Izin',
                    'keterangan_validasi' => $izin->keterangan ?: ('Izin ' . ($izin->kategori ?: $izin->jenis)),
                    'created_at' => $izin->created_at ?? now(),
                ]);
            }
        }

        $events = $presensiRows
            ->map(fn ($row) => (object) [
                'tanggal' => $row->tanggal,
                'presensi_mode' => $row->presensi_mode,
                'resolved_mode' => $row->resolved_mode,
                'mode_label' => $row->mode_label,
                'waktu_presensi' => $row->waktu_presensi,
                'foto_presensi' => $row->foto_presensi,
                'shift' => $row->shift,
                'jam_masuk' => $row->jam_masuk,
                'jam_keluar' => $row->jam_keluar,
                'foto_masuk' => $row->foto_masuk,
                'foto_keluar' => $row->foto_keluar,
                'status' => $row->status,
                'status_label' => $row->status_label,
                'keterangan_validasi' => $row->keterangan_validasi,
                'created_at' => $row->created_at,
            ])
            ->concat($izinEvents)
            ->sortByDesc(function ($item) {
                return Carbon::parse($item->tanggal)->timestamp . sprintf('%06d', optional($item->created_at)->timestamp ?? 0);
            })
            ->values();

        $summary = [
            'diterima' => $events->whereIn('status', ['disetujui', 'auto'])->count(),
            'ditolak' => $events->where('status', 'ditolak')->count(),
            'menunggu' => $events->where('status', 'menunggu')->count(),
            'izin' => $events->where('status', 'izin')->count(),
        ];

        if ($status !== 'semua') {
            $events = $events->where('status', $status)->values();
        }

        $perPage = 5;
        $currentPage = max((int) request('page', 1), 1);
        $total = $events->count();
        $currentItems = $events->slice(($currentPage - 1) * $perPage, $perPage)->values();
        $presensis = new LengthAwarePaginator(
            $currentItems,
            $total,
            $perPage,
            $currentPage,
            [
                'path' => Paginator::resolveCurrentPath(),
                'query' => request()->query(),
            ]
        );

        $filterStartDate = $startDateInput;
        $filterEndDate = $endDateInput;

        $hasDateFilter = $filterStartDate !== '' || $filterEndDate !== '';

        return view('pegawai.presensi.riwayat', compact(
            'presensis',
            'summary',
            'status',
            'filterStartDate',
            'filterEndDate',
            'shouldShow',
            'hasDateFilter'
        ));
    }

    private function resolvePresensiContext(int $userId, Carbon $now): array
    {
        $today = $now->copy()->startOfDay();
        $yesterday = $today->copy()->subDay();

        $todaySchedule = $this->resolveScheduleByDate($userId, $today);
        $yesterdaySchedule = $this->resolveScheduleByDate($userId, $yesterday);

        $candidates = [];
        if ($todaySchedule && $todaySchedule->shift) {
            $candidates[] = ['schedule' => $todaySchedule, 'date' => $today];
        }

        if ($yesterdaySchedule && $yesterdaySchedule->shift) {
            $shift = $yesterdaySchedule->shift;
            if ((bool) $shift->is_overnight || $shift->jam_keluar <= $shift->jam_masuk) {
                $candidates[] = ['schedule' => $yesterdaySchedule, 'date' => $yesterday];
            }
        }

        foreach ($candidates as $candidate) {
            $schedule = $candidate['schedule'];
            $shift = $schedule->shift;
            $baseDate = $candidate['date']->copy();

            $window = $this->resolveShiftWindow($shift, $baseDate);
            $masukMulai = $window['masuk_mulai'];
            $masukSelesai = $window['masuk_selesai'];
            $keluarMulai = $window['keluar_mulai'];
            $keluarSelesai = $window['keluar_selesai'];

            if ($now->betweenIncluded($masukMulai, $masukSelesai)) {
                return [
                    'schedule' => $schedule,
                    'mode' => 'masuk',
                    'presensi_date' => $baseDate->toDateString(),
                    'window_info' => 'Masuk: ' . $masukMulai->format('H:i') . ' - ' . $masukSelesai->format('H:i'),
                    'outside_message' => null,
                ];
            }

            if ($now->betweenIncluded($keluarMulai, $keluarSelesai)) {
                return [
                    'schedule' => $schedule,
                    'mode' => 'keluar',
                    'presensi_date' => $baseDate->toDateString(),
                    'window_info' => 'Keluar: ' . $keluarMulai->format('H:i') . ' - ' . $keluarSelesai->format('H:i'),
                    'outside_message' => null,
                ];
            }
        }

        $primary = $todaySchedule ?? $yesterdaySchedule;

        $outsideMessage = 'Presensi belum tersedia atau sudah ditutup berdasarkan jadwal shift.';
        if ($primary && $primary->shift) {
            $baseDate = $todaySchedule ? $today->copy() : $yesterday->copy();
            $shift = $primary->shift;

            $window = $this->resolveShiftWindow($shift, $baseDate);
            $masukMulai = $window['masuk_mulai'];
            $masukSelesai = $window['masuk_selesai'];
            $keluarMulai = $window['keluar_mulai'];
            $keluarSelesai = $window['keluar_selesai'];

            $outsideMessage = 'Presensi di luar window. '
                . 'Masuk: ' . $masukMulai->format('H:i') . '-' . $masukSelesai->format('H:i')
                . ', Keluar: ' . $keluarMulai->format('H:i') . '-' . $keluarSelesai->format('H:i') . '.';
        }

        return [
            'schedule' => $primary,
            'mode' => null,
            'presensi_date' => $today->toDateString(),
            'window_info' => null,
            'outside_message' => $outsideMessage,
        ];
    }

    private function resolveActiveLocationForUser(?User $pegawai): ?PresensiLocation
    {
        if (!Schema::hasColumn('users', 'presensi_location_id')) {
            $unitId = $pegawai?->unit_id;

            $baseQuery = PresensiLocation::query()
                ->with('unitKerja:id,nama_unit');

            if ($unitId) {
                return (clone $baseQuery)
                    ->where('unit_id', $unitId)
                    ->latest('id')
                    ->first()
                    ?? (clone $baseQuery)
                        ->whereNull('unit_id')
                        ->latest('id')
                        ->first();
            }

            return (clone $baseQuery)
                ->whereNull('unit_id')
                ->latest('id')
                ->first();
        }

        $assignedLocation = $pegawai?->presensiLocation;

        if (!$assignedLocation) {
            return null;
        }

        return PresensiLocation::query()
            ->with('unitKerja:id,nama_unit')
            ->whereKey($assignedLocation->id)
            ->first();
    }

    private function isRadiusValidationActiveForUser(?User $pegawai): bool
    {
        if (!$pegawai) {
            return true;
        }

        if (!Schema::hasColumn('users', 'is_presensi_radius_active')) {
            return true;
        }

        return (bool) ($pegawai->is_presensi_radius_active ?? true);
    }

    private function resolveAllowedDistanceMeters(float $radiusMeters, float $gpsAccuracyMeters): float
    {
        $accuracyTolerance = max(
            self::MIN_LOCATION_TOLERANCE_METERS,
            min(self::MAX_LOCATION_TOLERANCE_METERS, $gpsAccuracyMeters)
        );

        return $radiusMeters + $accuracyTolerance;
    }

    private function resolveScheduleByDate(int $userId, Carbon $date): ?ShiftSchedule
    {
        $schedule = ShiftSchedule::with('shift')
            ->where('user_id', $userId)
            ->whereDate('tanggal_khusus', $date->toDateString())
            ->first();

        return $schedule;
    }

    private function hasIzinOnDate(int $userId, string $date): bool
    {
        return DB::table('izins')
            ->where('user_id', $userId)
            ->whereDate('tanggal_mulai', '<=', $date)
            ->whereDate('tanggal_selesai', '>=', $date)
            ->exists();
    }

    private function notifyAtasan(?Presensi $presensi, string $mode): void
    {
        if (!$presensi) {
            return;
        }

        $pegawai = User::with(['atasan', 'unitKerja'])->find($presensi->user_id);
        $atasan = $this->resolveAtasanForNotification($presensi, $pegawai);

        if (!$atasan) {
            return;
        }

        $text = "Notifikasi Absen Pegawai\n"
            . "Pegawai: " . ($pegawai?->nama ?? '-') . "\n"
            . "NIP: " . ($pegawai?->nip ?? '-') . "\n"
            . "Mode: " . strtoupper($mode) . "\n"
            . "Unit Kerja: " . ($pegawai?->unitKerja?->nama_unit ?? '-') . "\n"
            . "Tanggal: {$presensi->tanggal}\n"
            . "Waktu: " . ($mode === 'masuk' ? $presensi->jam_masuk : $presensi->jam_keluar) . "\n"
            . "Koordinat: " . (($presensi->latitude && $presensi->longitude) ? ($presensi->latitude . ', ' . $presensi->longitude) : '-') . "\n"
            . "Status: MENUNGGU VALIDASI\n"
            . "Link: " . route('atasan.presensi.validasi');

        $inAppNotifier = new InAppNotifier();
        $inAppNotifier->notifyUser(
            (int) $atasan->id,
            'Presensi Menunggu Validasi',
            'Pegawai ' . ($pegawai?->nama ?? '-') . ' melakukan presensi ' . $mode . ' pada ' . $presensi->tanggal . '.',
            route('atasan.presensi.validasi')
        );
        $inAppNotifier->notifyRole(
            'admin',
            'Info Presensi Baru',
            'Ada presensi ' . $mode . ' menunggu validasi atasan dari ' . ($pegawai?->nama ?? '-') . '.',
            route('admin.dashboard')
        );
        $inAppNotifier->notifyRole(
            'kepegawaian',
            'Info Presensi Baru',
            'Presensi ' . $mode . ' pegawai ' . ($pegawai?->nama ?? '-') . ' telah dikirim.',
            route('kepegawaian.dashboard')
        );

        $notifier = new TelegramNotifier();
        $sentCount = 0;
        if ($atasan->telegram_chat_id && $notifier->sendMessage($atasan->telegram_chat_id, $text)) {
            $sentCount++;
        }

        if ($sentCount > 0) {
            Log::create([
                'user_id' => $presensi->user_id,
                'aktivitas' => 'Kirim Notifikasi Telegram',
                'keterangan' => 'Notifikasi absen ' . $mode . ' terkirim ke atasan ' . ($atasan->nama ?? '-') . '.',
                'ip_address' => '127.0.0.1',
            ]);
        }
    }

    private function resolveAtasanForNotification(Presensi $presensi, ?User $pegawai): ?User
    {
        if (Schema::hasColumn('presensis', 'atasan_id') && $presensi->atasan_id) {
            return User::find($presensi->atasan_id);
        }

        return $pegawai?->atasan;
    }

    private function calculateDistanceMeters(
        float $lat1,
        float $lng1,
        float $lat2,
        float $lng2
    ): float {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    private function resolveShiftWindow(object $shift, Carbon $baseDate): array
    {
        $jamMasuk = Carbon::parse($baseDate->toDateString() . ' ' . $shift->jam_masuk);
        $jamKeluar = Carbon::parse($baseDate->toDateString() . ' ' . $shift->jam_keluar);
        if ((bool) $shift->is_overnight || $shift->jam_keluar <= $shift->jam_masuk) {
            $jamKeluar->addDay();
        }

        $masukMulai = $shift->batas_masuk_awal
            ? Carbon::parse($baseDate->toDateString() . ' ' . $shift->batas_masuk_awal)
            : $jamMasuk->copy()->subHour();

        $masukSelesai = $shift->batas_masuk_akhir
            ? Carbon::parse($baseDate->toDateString() . ' ' . $shift->batas_masuk_akhir)
            : $jamMasuk->copy()->addHour();

        $keluarMulai = $shift->batas_keluar_awal
            ? Carbon::parse($baseDate->toDateString() . ' ' . $shift->batas_keluar_awal)
            : $jamKeluar->copy();

        $keluarSelesai = $shift->batas_keluar_akhir
            ? Carbon::parse($baseDate->toDateString() . ' ' . $shift->batas_keluar_akhir)
            : $jamKeluar->copy()->addHour();

        if ((bool) $shift->is_overnight || $shift->jam_keluar <= $shift->jam_masuk) {
            if ($masukMulai->lt($baseDate->copy()->startOfDay())) {
                $masukMulai->addDay();
            }
            if ($masukSelesai->lt($baseDate->copy()->startOfDay())) {
                $masukSelesai->addDay();
            }
            if ($keluarMulai->lt($jamMasuk)) {
                $keluarMulai->addDay();
            }
            if ($keluarSelesai->lt($jamMasuk)) {
                $keluarSelesai->addDay();
            }
        }

        return [
            'masuk_mulai' => $masukMulai,
            'masuk_selesai' => $masukSelesai,
            'keluar_mulai' => $keluarMulai,
            'keluar_selesai' => $keluarSelesai,
        ];
    }

    private function findPresensiByMode(
        int $userId,
        string $tanggal,
        int $shiftId,
        string $mode,
        bool $lockForUpdate = false
    ): ?Presensi {
        $query = Presensi::query()
            ->where('user_id', $userId)
            ->whereDate('tanggal', $tanggal)
            ->where('shift_id', $shiftId);

        if (Schema::hasColumn('presensis', 'presensi_mode')) {
            $query->where('presensi_mode', $mode);
        } elseif ($mode === 'masuk') {
            $query->whereNotNull('jam_masuk');
        } else {
            $query->whereNotNull('jam_keluar');
        }

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->latest('created_at')->first();
    }

    /**
     * Deteksi indikasi developer tools / inspect mode aktif atau bypass attempt
     * Backend-side validation untuk detect manipulation
     */
    private function detectDeveloperToolsActivity(Request $request): bool
    {
        // 1. Validasi semua required fields HARUS ada dan filled
        $required_fields = ['foto', 'latitude', 'longitude', 'gps_accuracy_meter', 'gps_captured_at', 'client_mobile_check', 'client_security_check'];
        foreach ($required_fields as $field) {
            if (!$request->has($field) || ($field !== 'foto' && !$request->filled($field))) {
                $this->logPresensiSecurityEvent($request, 'presensi_missing_field', "Missing required field: $field");
                return true;
            }
        }

        if ($request->input('client_mobile_check') !== '1' || $request->input('client_security_check') !== '1') {
            $this->logPresensiSecurityEvent(
                $request,
                'presensi_invalid_client_security_check',
                'Client mobile/security check failed. mobile=' . $request->input('client_mobile_check') . ', security=' . $request->input('client_security_check')
            );
            return true;
        }

        if ($this->hasDesktopClientPlatform($request)) {
            $this->logPresensiSecurityEvent(
                $request,
                'presensi_desktop_platform_detected',
                'Desktop platform detected. platform=' . $request->input('client_platform') . ', ua_platform=' . $request->input('client_ua_platform')
            );
            return true;
        }

        // 2. Validasi timing - GPS data HARUS reasonable
        try {
            $gpsCapturedAt = Carbon::parse($request->gps_captured_at);
            $now = now();

            if ($gpsCapturedAt->lt($now->copy()->subMinutes(5)) || $gpsCapturedAt->gt($now->copy()->addMinute())) {
                $this->logPresensiSecurityEvent(
                    $request,
                    'presensi_suspicious_gps_timing',
                    'GPS captured time is invalid: ' . $gpsCapturedAt->toIso8601String()
                );
                return true;
            }
        } catch (\Exception $e) {
            $this->logPresensiSecurityEvent($request, 'presensi_invalid_gps_timestamp', 'Cannot parse GPS timestamp: ' . $request->gps_captured_at);
            return true;
        }

        // 3. Validasi file upload KETAT
        if (!$request->hasFile('foto')) {
            return true;
        }

        $file = $request->file('foto');
        
        // Hanya webp yang diizinkan
        if ($file->getMimeType() !== 'image/webp' && $file->getClientMimeType() !== 'image/webp') {
            $this->logPresensiSecurityEvent($request, 'presensi_invalid_file_type', 'File mime: ' . $file->getMimeType());
            return true;
        }

        // Extension harus webp
        if ($file->getClientOriginalExtension() !== 'webp') {
            $this->logPresensiSecurityEvent($request, 'presensi_invalid_extension', 'Extension: ' . $file->getClientOriginalExtension());
            return true;
        }

        // File size harus dalam range reasonable (portrait foto webp)
        $size = $file->getSize();
        if ($size < 5000 || $size > 2097152) { // 5KB - 2MB
            $this->logPresensiSecurityEvent($request, 'presensi_suspicious_file_size', "File size: $size bytes");
            return true;
        }

        // 4. Deteksi jika request content-type tidak sesuai dengan form data
        $contentType = $request->header('Content-Type', '');
        if (!str_contains($contentType, 'multipart/form-data')) {
            $this->logPresensiSecurityEvent($request, 'presensi_invalid_content_type', 'Content-Type: ' . $contentType);
            return true;
        }

        // 5. Validasi coordinates logical
        $lat = (float) $request->latitude;
        $lng = (float) $request->longitude;
        
        // Latitude harus antara -90 dan 90, Longitude antara -180 dan 180
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return true;
        }

        // 6. Validasi GPS accuracy
        $accuracy = (float) $request->gps_accuracy_meter;
        if ($accuracy <= 0 || $accuracy > 1000) { // Harus positif dan reasonable
            return true;
        }

        // 7. Deteksi pattern suspicious - jika multiple fields adalah 0 atau default
        if ($lat === 0.0 && $lng === 0.0) {
            $this->logPresensiSecurityEvent($request, 'presensi_zero_coordinates', 'Both latitude and longitude are 0');
            return true;
        }

        // 8. Validasi request method - hanya POST
        if (!$request->isMethod('POST')) {
            return true;
        }

        // 9. Check referer - harus dari aplikasi sendiri
        $referer = $request->header('Referer', '');
        $refererHost = parse_url($referer, PHP_URL_HOST);
        if (empty($refererHost) || $refererHost !== $request->getHost()) {
            $this->logPresensiSecurityEvent($request, 'presensi_invalid_referer', 'Referer: ' . $referer);
            return true;
        }

        return false;
    }

    private function hasDesktopClientPlatform(Request $request): bool
    {
        $platformText = trim((string) $request->input('client_platform') . ' ' . (string) $request->input('client_ua_platform'));

        if ($platformText === '') {
            return false;
        }

        return (bool) preg_match('/Win32|Win64|Windows|MacIntel|MacPPC|Mac68K|Linux x86_64|Linux i686|CrOS/i', $platformText);
    }

    private function logPresensiSecurityEvent(Request $request, string $eventType, string $description): void
    {
        try {
            Log::create([
                'user_id' => Auth::id(),
                'aktivitas' => 'Security Event - ' . $eventType,
                'keterangan' => $description,
                'ip_address' => $request->ip(),
                'user_agent' => $request->header('User-Agent'),
            ]);
        } catch (\Throwable $e) {
            // Logging tidak boleh mengganggu respons presensi.
        }
    }
}





