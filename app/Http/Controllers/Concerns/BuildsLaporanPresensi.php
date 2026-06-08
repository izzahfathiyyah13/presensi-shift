<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Izin;
use App\Models\Presensi;
use App\Models\ShiftSchedule;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

trait BuildsLaporanPresensi
{
    protected function resolvePeriod(Request $request): array
    {
        $currentYear = (int) now()->year;
        $allowedYears = [$currentYear, $currentYear - 1];
        $validated = Validator::make($request->query(), [
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:semua,hadir,menunggu,ditolak,alpa,izin'],
            'unit_id' => ['nullable', 'integer', 'exists:unit_kerja,id'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ])->validate();

        $selectedMonth = (int) ($validated['month'] ?? now()->month);
        $selectedYear = (int) ($validated['year'] ?? $currentYear);
        abort_unless(in_array($selectedYear, $allowedYears, true), 422, 'Tahun laporan tidak valid.');

        $periodStart = Carbon::create($selectedYear, $selectedMonth, 1)->startOfMonth();
        $periodEnd = $periodStart->copy()->endOfMonth();
        $start = $periodStart->toDateString();
        $end = $periodEnd->toDateString();
        $status = $validated['status'] ?? 'semua';
        $unitId = isset($validated['unit_id']) ? (int) $validated['unit_id'] : null;
        $userId = isset($validated['user_id']) ? (int) $validated['user_id'] : null;

        $selectedUser = null;
        if ($userId) {
            $selectedUser = User::query()
                ->select(['id', 'role', 'unit_id'])
                ->find($userId);
            abort_if(!$selectedUser || $selectedUser->role !== 'pegawai', 422, 'Pegawai yang dipilih tidak valid.');
        }

        if (Auth::user()?->role === 'kepegawaian') {
            $unitId = (int) (Auth::user()?->unit_id ?? 0);
            abort_if($unitId <= 0, 403, 'Akun kepegawaian ini belum memiliki unit kerja.');
            abort_if($selectedUser && (int) $selectedUser->unit_id !== $unitId, 403);
        }

        return [$start, $end, $status, $unitId, $userId];
    }

    protected function buildLaporanData(string $start, string $end, string $status = 'semua', ?int $unitId = null, ?int $userId = null): array
    {
        $selectedUnit = $unitId ? UnitKerja::query()->find($unitId) : null;
        $selectedPegawai = $userId
            ? User::query()
                ->where('role', 'pegawai')
                ->with('unitKerja:id,nama_unit')
                ->find($userId)
            : null;
        $scopedPegawais = User::query()
            ->where('role', 'pegawai')
            ->when($unitId, fn ($query) => $query->where('unit_id', $unitId))
            ->when($userId, fn ($query) => $query->where('id', $userId))
            ->with('unitKerja:id,nama_unit')
            ->orderBy('nama')
            ->get(['id', 'nama', 'unit_id']);

        $presensiItems = Presensi::with(['user.unitKerja', 'shift'])
            ->when($unitId, fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->where('unit_id', $unitId)))
            ->when($userId, fn ($query) => $query->where('user_id', $userId))
            ->whereBetween('tanggal', [$start, $end])
            ->get();

        $presensiDateKey = $presensiItems
            ->groupBy(fn ($item) => $item->user_id . '|' . $item->tanggal)
            ->map(fn ($items) => $this->mergeLaporanPresensiRows($items));

        $presensiDateIndex = collect(
            $presensiDateKey
                ->mapWithKeys(fn ($item, $key) => [$key => true])
                ->all()
        );

        $izins = Izin::with(['user.unitKerja'])
            ->when($unitId, fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->where('unit_id', $unitId)))
            ->when($userId, fn ($query) => $query->where('user_id', $userId))
            ->whereDate('tanggal_mulai', '<=', $end)
            ->whereDate('tanggal_selesai', '>=', $start)
            ->get();

        $shiftSchedules = ShiftSchedule::query()
            ->with(['user.unitKerja', 'shift'])
            ->when($unitId, fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->where('unit_id', $unitId)))
            ->when($userId, fn ($query) => $query->where('user_id', $userId))
            ->whereBetween('tanggal_khusus', [$start, $end])
            ->get();

        $izinEvents = collect();
        $izinDateMap = collect();
        foreach ($izins as $izin) {
            $startDate = Carbon::parse($izin->tanggal_mulai)->startOfDay();
            $endDate = Carbon::parse($izin->tanggal_selesai)->startOfDay();

            $periodStart = Carbon::parse($start)->startOfDay();
            $periodEnd = Carbon::parse($end)->startOfDay();

            if ($startDate->lt($periodStart)) {
                $startDate = $periodStart->copy();
            }
            if ($endDate->gt($periodEnd)) {
                $endDate = $periodEnd->copy();
            }

            if ($endDate->lt($startDate)) {
                continue;
            }

            foreach (CarbonPeriod::create($startDate, $endDate) as $date) {
                $dateString = $date->toDateString();
                $key = $izin->user_id . '|' . $dateString;
                $izinDateMap->put($key, $izin);

                $izinEvents->push((object) [
                    'user_id' => $izin->user_id,
                    'user' => $izin->user,
                    'tanggal' => $dateString,
                    'jam_masuk' => null,
                    'jam_keluar' => null,
                    'shift_nama' => null,
                    'status' => 'izin',
                    'status_label' => 'Izin',
                    'keterangan' => trim((string) ($izin->keterangan ?? '')),
                    'created_at' => $izin->created_at,
                ]);
            }
        }

        $occupiedDateIndex = $presensiDateIndex->merge(
            $izinEvents
                ->mapWithKeys(fn ($item) => [$item->user_id . '|' . $item->tanggal => true])
                ->all()
        );

        $scheduledAlpaEvents = $shiftSchedules
            ->filter(function (ShiftSchedule $schedule) use ($occupiedDateIndex) {
                $dateString = optional($schedule->tanggal_khusus)?->toDateString();
                $key = $schedule->user_id . '|' . $dateString;

                if (!$dateString || $occupiedDateIndex->has($key) || !$schedule->shift) {
                    return false;
                }

                return $this->shouldMarkScheduledAlpa($schedule);
            })
            ->map(function (ShiftSchedule $schedule) {
                $dateString = optional($schedule->tanggal_khusus)?->toDateString();

                return (object) [
                    'user_id' => $schedule->user_id,
                    'user' => $schedule->user,
                    'tanggal' => $dateString,
                    'jam_masuk' => null,
                    'jam_keluar' => null,
                    'shift_nama' => optional($schedule->shift)->nama_shift,
                    'status' => 'alpa',
                    'status_label' => 'Tidak Absen',
                    'status_code' => 'tidak_hadir',
                    'keterangan' => 'Ada jadwal shift tetapi tidak ada data absensi.',
                    'created_at' => $schedule->updated_at ?? $schedule->created_at,
                ];
            });

        $attendanceService = app(AttendanceService::class);
        $presensiEvents = $presensiDateKey->map(function ($item, $key) use ($attendanceService, $izinDateMap) {
            $izin = $izinDateMap->get($key);
            $attendanceStatus = $attendanceService->evaluate(
                $item->jam_masuk,
                $item->jam_keluar,
                $izin,
                $item->tanggal
            );

            [$status, $statusLabel] = $this->normalizeLaporanStatus(
                $item->status,
                $attendanceStatus['status_category'],
                $attendanceStatus['status_label']
            );

            return (object) [
                'user_id' => $item->user_id,
                'user' => $item->user,
                'tanggal' => $item->tanggal,
                'jam_masuk' => $status === 'izin' ? null : $item->jam_masuk,
                'jam_keluar' => $status === 'izin' ? null : $item->jam_keluar,
                'durasi_kerja_menit' => $attendanceStatus['work_duration_minutes'],
                'durasi_kerja_label' => $attendanceStatus['work_duration_human'],
                'shift_nama' => optional($item->shift)->nama_shift,
                'status' => $status,
                'status_label' => $statusLabel,
                'status_code' => $attendanceStatus['status_code'],
                'keterangan' => trim((string) $item->keterangan_validasi),
                'created_at' => $item->created_at,
            ];
        });

        $izinOnlyEvents = $izinEvents
            ->filter(fn ($item) => !$presensiDateIndex->has($item->user_id . '|' . $item->tanggal))
            ->map(function ($item) use ($attendanceService, $izinDateMap) {
                $izin = $izinDateMap->get($item->user_id . '|' . $item->tanggal);
                $attendanceStatus = $attendanceService->evaluate(null, null, $izin, $item->tanggal);

                return (object) [
                    'user_id' => $item->user_id,
                    'user' => $item->user,
                    'tanggal' => $item->tanggal,
                    'jam_masuk' => null,
                    'jam_keluar' => null,
                    'durasi_kerja_menit' => null,
                    'durasi_kerja_label' => null,
                    'shift_nama' => null,
                    'status' => $attendanceStatus['status_category'],
                    'status_label' => $attendanceStatus['status_label'],
                    'status_code' => $attendanceStatus['status_code'],
                    'keterangan' => trim((string) ($izin?->keterangan ?? '')),
                    'created_at' => $item->created_at,
                ];
            });

        $allPresensis = $presensiEvents
            ->concat($izinOnlyEvents)
            ->concat($scheduledAlpaEvents)
            ->sortByDesc(function ($item) {
                $date = Carbon::parse($item->tanggal)->format('Ymd');
                $created = optional($item->created_at)?->format('His') ?? '000000';
                return $date . $created;
            })
            ->values();

        $pendingPresensis = $allPresensis
            ->where('status', 'menunggu')
            ->values();

        $finalPresensis = $allPresensis
            ->where('status', '!=', 'menunggu')
            ->values();

        $presensis = match ($status) {
            'semua' => $finalPresensis,
            'menunggu' => collect(),
            default => $finalPresensis->where('status', $status)->values(),
        };

        $rekapDates = collect(CarbonPeriod::create($start, $end))
            ->map(fn (Carbon $date) => $date->toDateString())
            ->values();

        $presensisByPegawai = $presensis->groupBy('user_id');
        $scheduledCountByPegawai = $shiftSchedules
            ->groupBy('user_id')
            ->map(fn ($items) => $items->count());
        $completedPresencePointsByPegawai = $presensiItems
            ->filter(fn ($item) => in_array($item->status, ['disetujui', 'auto'], true))
            ->unique(fn ($item) => $item->user_id . '|' . $item->tanggal . '|' . $item->resolved_mode)
            ->groupBy('user_id')
            ->map(fn ($items) => $items->count());

        $rekapByPegawai = $scopedPegawais
            ->map(function (User $pegawai) use ($rekapDates, $presensisByPegawai, $scheduledCountByPegawai, $completedPresencePointsByPegawai) {
                $rows = collect($presensisByPegawai->get($pegawai->id, collect()))->values();
                $nama = $pegawai->nama ?? '-';
                $unitKerja = optional($pegawai->unitKerja)->nama_unit ?? '-';
                $scheduledCount = (int) ($scheduledCountByPegawai->get($pegawai->id) ?? 0);
                $completedPresencePoints = (int) ($completedPresencePointsByPegawai->get($pegawai->id) ?? 0);
                $presenceTargetPoints = $scheduledCount * 2;
                $attendancePercentage = $presenceTargetPoints > 0
                    ? round(($completedPresencePoints / $presenceTargetPoints) * 100, 2)
                    : 0;
                $statusByDate = $rekapDates->mapWithKeys(function ($date) use ($rows) {
                    $item = $rows->firstWhere('tanggal', $date);

                    return [$date => $item ? [
                        'status' => $item->status,
                        'status_label' => $item->status_label,
                        'status_code' => $item->status_code,
                    ] : null];
                });

                return [
                    'user_id' => $pegawai->id,
                    'nama' => $nama,
                    'unit_kerja' => $unitKerja,
                    'status_by_date' => $statusByDate,
                    'hadir_lengkap' => $rows->where('status_code', AttendanceService::STATUS_HADIR_LENGKAP)->count(),
                    'hadir_masuk_saja' => $rows->where('status_code', AttendanceService::STATUS_HADIR_MASUK_SAJA)->count(),
                    'hadir_keluar_saja' => $rows->where('status_code', AttendanceService::STATUS_HADIR_KELUAR_SAJA)->count(),
                    'hadir_disetujui' => $rows->where('status', 'hadir')->count(),
                    'menunggu' => $rows->where('status', 'menunggu')->count(),
                    'ditolak' => $rows->where('status', 'ditolak')->count(),
                    'alpa' => $rows->where('status', 'alpa')->count(),
                    'izin' => $rows->where('status', 'izin')->count(),
                    'total_presensi' => $rows->count(),
                    'total_jadwal' => $scheduledCount,
                    'total_target_absen' => $presenceTargetPoints,
                    'total_absen_tercapai' => $completedPresencePoints,
                    'attendance_percentage' => $attendancePercentage,
                ];
            })
            ->values();

        $summary = [
            'hadir_disetujui' => $presensis->where('status', 'hadir')->count(),
            'menunggu' => 0,
            'ditolak' => $presensis->where('status', 'ditolak')->count(),
            'alpa' => $presensis->where('status', 'alpa')->count(),
            'izin' => $presensis->where('status', 'izin')->count(),
        ];

        $rekapPaginator = $this->paginateCollection($rekapByPegawai, 10, 'rekap_page');
        $menungguPaginator = $this->paginateCollection(
            $pendingPresensis,
            10,
            'menunggu_page'
        );
        $detailPaginator = $this->paginateCollection(
            $presensis->where('status', '!=', 'menunggu')->values(),
            10,
            'detail_page'
        );
        $currentYear = (int) now()->year;
        $monthOptions = collect(range(1, 12))
            ->mapWithKeys(fn ($month) => [$month => Carbon::create(2000, $month, 1)->translatedFormat('F')]);

        return [
            'start' => $start,
            'end' => $end,
            'selectedMonth' => Carbon::parse($start)->month,
            'selectedYear' => Carbon::parse($start)->year,
            'monthOptions' => $monthOptions,
            'yearOptions' => [$currentYear, $currentYear - 1],
            'status' => $status,
            'unitId' => $unitId,
            'userId' => $userId,
            'selectedUnit' => $selectedUnit,
            'selectedPegawai' => $selectedPegawai,
            'unitOptions' => $this->resolveUnitOptions($unitId),
            'pegawaiOptions' => $this->resolvePegawaiOptions($unitId),
            'presensis' => $presensis,
            'pendingPresensis' => $pendingPresensis,
            'rekapDates' => $rekapDates,
            'rekapByPegawai' => $rekapByPegawai,
            'rekapPaginator' => $rekapPaginator,
            'menungguPaginator' => $menungguPaginator,
            'detailPaginator' => $detailPaginator,
            'summary' => $summary,
        ];
    }

    protected function resolveUnitOptions(?int $unitId)
    {
        if (Auth::user()?->role === 'kepegawaian') {
            return UnitKerja::query()
                ->where('id', $unitId)
                ->orderBy('nama_unit')
                ->get(['id', 'nama_unit']);
        }

        return UnitKerja::query()->orderBy('nama_unit')->get(['id', 'nama_unit']);
    }

    protected function resolvePegawaiOptions(?int $unitId)
    {
        $query = User::query()
            ->where('role', 'pegawai')
            ->orderBy('nama');

        if (Auth::user()?->role === 'kepegawaian') {
            return $query
                ->where('unit_id', (int) (Auth::user()?->unit_id ?? 0))
                ->get(['id', 'nama', 'unit_id']);
        }

        return $query
            ->when($unitId, fn ($builder) => $builder->where('unit_id', $unitId))
            ->get(['id', 'nama', 'unit_id']);
    }

    protected function paginateCollection($items, int $perPage = 10, string $pageName = 'page'): LengthAwarePaginator
    {
        $items = collect($items)->values();
        $currentPage = LengthAwarePaginator::resolveCurrentPage($pageName);
        $currentItems = $items->slice(($currentPage - 1) * $perPage, $perPage)->values();

        return new LengthAwarePaginator(
            $currentItems,
            $items->count(),
            $perPage,
            $currentPage,
            [
                'path' => request()->url(),
                'pageName' => $pageName,
                'query' => request()->query(),
            ]
        );
    }

    protected function normalizeLaporanStatus(string $status, ?string $resolvedCategory = null, ?string $resolvedLabel = null): array
    {
        return match ($status) {
            'disetujui', 'auto', 'hadir' => [$resolvedCategory ?: 'hadir', $resolvedLabel ?: 'Hadir'],
            'menunggu' => ['menunggu', 'Menunggu'],
            'ditolak' => ['ditolak', 'Ditolak'],
            'alpa' => ['alpa', 'Tidak Absen'],
            'izin' => [$resolvedCategory ?: 'izin', $resolvedLabel ?: 'Izin'],
            default => [$status, ucfirst((string) $status)],
        };
    }

    protected function mergeLaporanPresensiRows($items): object
    {
        $items = collect($items)->values();
        $masuk = $items->first(fn ($item) => $item->resolved_mode === 'masuk');
        $keluar = $items->first(fn ($item) => $item->resolved_mode === 'keluar');
        $statuses = $items->pluck('status')->filter()->values();

        $status = 'menunggu';
        if ($statuses->contains('menunggu')) {
            $status = 'menunggu';
        } elseif ($statuses->contains('ditolak')) {
            $status = 'ditolak';
        } elseif ($statuses->contains('alpa')) {
            $status = 'alpa';
        } elseif ($statuses->contains('izin')) {
            $status = 'izin';
        } elseif ($statuses->isNotEmpty() && $statuses->every(fn ($value) => in_array($value, ['disetujui', 'auto'], true))) {
            $status = $statuses->contains('auto') ? 'auto' : 'disetujui';
        }

        $notes = [];
        foreach ($items as $item) {
            $text = trim((string) $item->keterangan_validasi);
            if ($text !== '') {
                $notes[] = $item->resolved_mode === 'keluar'
                    ? 'Keluar: ' . $text
                    : 'Masuk: ' . $text;
            }
        }

        return (object) [
            'user_id' => $items->first()->user_id,
            'user' => $items->first()->user,
            'tanggal' => $items->first()->tanggal,
            'jam_masuk' => $masuk?->jam_masuk,
            'jam_keluar' => $keluar?->jam_keluar,
            'shift' => $masuk?->shift ?? $keluar?->shift ?? $items->first()?->shift,
            'status' => $status,
            'raw_statuses' => $statuses,
            'keterangan_validasi' => implode(' | ', array_unique($notes)),
            'created_at' => $items->max('created_at'),
        ];
    }

    protected function shouldMarkScheduledAlpa(ShiftSchedule $schedule): bool
    {
        if (!$schedule->shift || !$schedule->tanggal_khusus) {
            return false;
        }

        $window = $this->resolveShiftWindow($schedule->shift, Carbon::parse($schedule->tanggal_khusus));

        return now()->gt($window['keluar_selesai']);
    }

    protected function resolveShiftWindow(object $shift, Carbon $baseDate): array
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
}
