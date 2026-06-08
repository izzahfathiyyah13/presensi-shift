<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\Izin;
use App\Models\MonthlyAttendanceRecap;
use App\Models\Presensi;
use App\Models\ShiftSchedule;
use App\Services\AttendanceService;
use App\Services\MonthlyAttendanceRecapService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LaporanController extends Controller
{
    public function __construct(
        private readonly MonthlyAttendanceRecapService $monthlyAttendanceRecapService,
        private readonly AttendanceService $attendanceService
    ) {
    }

    public function index(Request $request)
    {
        $userId = Auth::id();
        if (!$userId) {
            return redirect()->route('login');
        }

        [$start, $end, $status] = $this->resolveFilter($request);
        $report = $this->buildReportData((int) $userId, $start, $end, $status);
        $achievement = $this->monthlyAttendanceRecapService->calculatePresenceAchievement((int) $userId, $start, $end);
        $paginatedRows = $this->paginateRows($report['rows'], $request, 10);
        $monthlyRecapContext = $this->resolveMonthlyRecapContext((int) $userId, $start, $end);

        return view('pegawai.laporan.index', [
            'summary' => $report['summary'],
            'rows' => $paginatedRows,
            'totalData' => $paginatedRows->total(),
            'start' => $start,
            'end' => $end,
            'status' => $status,
            'monthlyRecap' => $monthlyRecapContext['recap'],
            'monthlyRecapMonthLabel' => $monthlyRecapContext['month_label'],
            'isMonthlyPeriod' => $monthlyRecapContext['is_monthly_period'],
            'canPrintMonthlyReport' => $monthlyRecapContext['can_print'],
            'monthlyPrintMessage' => $monthlyRecapContext['message'],
            'attendanceRate' => $achievement['attendance_percentage'],
            'presenceAchievement' => $achievement,
        ]);
    }

    public function monthlyPreview(MonthlyAttendanceRecap $recap, Request $request)
    {
        $userId = (int) Auth::id();
        if (!$userId) {
            return redirect()->route('login');
        }

        abort_unless($recap->user_id === $userId, 403);

        $start = Carbon::parse($recap->period_start)->toDateString();
        $end = Carbon::parse($recap->period_end)->toDateString();
        $report = $this->buildReportData($userId, $start, $end, 'semua');
        $achievement = $this->monthlyAttendanceRecapService->calculatePresenceAchievement($userId, $start, $end);
        $paginatedRows = $this->paginateRows($report['rows'], $request, 31);
        $monthlyRecapContext = $this->resolveMonthlyRecapContext($userId, $start, $end);

        return view('pegawai.laporan.preview', [
            'summary' => $report['summary'],
            'rows' => $paginatedRows,
            'start' => $start,
            'end' => $end,
            'monthlyRecap' => $monthlyRecapContext['recap'],
            'monthlyRecapMonthLabel' => $monthlyRecapContext['month_label'],
            'canPrintMonthlyReport' => $monthlyRecapContext['can_print'],
            'canConfirmMonthlyReport' => $monthlyRecapContext['can_confirm'],
            'monthlyPrintMessage' => $monthlyRecapContext['message'],
            'confirmationDeadline' => $monthlyRecapContext['confirmation_deadline'],
            'windowExpired' => $monthlyRecapContext['window_expired'],
            'attendanceRate' => $achievement['attendance_percentage'],
            'presenceAchievement' => $achievement,
        ]);
    }

    public function exportPdf(Request $request)
    {
        $userId = Auth::id();
        if (!$userId) {
            return redirect()->route('login');
        }

        [$start, $end, $status] = $this->resolveFilter($request);
        
        // For pegawai, allow printing if confirmed OR if deadline has passed
        $monthStart = $this->monthlyAttendanceRecapService->resolveCalendarMonth($start, $end);
        if (!$monthStart || !$this->monthlyAttendanceRecapService->isMonthClosed($monthStart)) {
            return redirect()->route('pegawai.laporan.index', [
                'month' => $request->input('month'),
                'year' => $request->input('year'),
                'status' => $status,
            ])->with('error', 'Laporan hanya dapat dicetak untuk 1 bulan penuh setelah bulan selesai.');
        }
        
        $recap = $this->monthlyAttendanceRecapService->ensureForUserMonth((int) $userId, $monthStart);
        $isPrintAllowed = $recap && ($recap->status === 'disetujui' || $this->monthlyAttendanceRecapService->hasConfirmationWindowExpired($monthStart));
        
        if (!$isPrintAllowed) {
            return redirect()->route('pegawai.laporan.index', [
                'month' => $request->input('month'),
                'year' => $request->input('year'),
                'status' => $status,
            ])->with('error', 'Laporan belum dapat dicetak karena rekap masih dalam jendela konfirmasi.');
        }
        
        $report = $this->buildReportData((int) $userId, $start, $end, $status);
        $monthlyRecapContext = $this->resolveMonthlyRecapContext((int) $userId, $start, $end);
        $achievement = $this->monthlyAttendanceRecapService->calculatePresenceAchievement((int) $userId, $start, $end);
        $attendanceRate = $achievement['attendance_percentage'];

        return view('pegawai.laporan.print', array_merge($report, [
            'start' => $start,
            'end' => $end,
            'status' => $status,
            'rekapItems' => $report['rekap_items'],
            'monthlyRecap' => $monthlyRecapContext['recap'],
            'attendanceRate' => $attendanceRate,
            'presenceAchievement' => $achievement,
        ]));
    }

    public function exportExcel(Request $request)
    {
        $userId = Auth::id();
        if (!$userId) {
            return redirect()->route('login');
        }

        [$start, $end, $status] = $this->resolveFilter($request);
        
        // For pegawai, allow export if confirmed OR if deadline has passed
        $monthStart = $this->monthlyAttendanceRecapService->resolveCalendarMonth($start, $end);
        if (!$monthStart || !$this->monthlyAttendanceRecapService->isMonthClosed($monthStart)) {
            return redirect()->route('pegawai.laporan.index', [
                'month' => $request->input('month'),
                'year' => $request->input('year'),
                'status' => $status,
            ])->with('error', 'Laporan hanya dapat diekspor untuk 1 bulan penuh setelah bulan selesai.');
        }
        
        $recap = $this->monthlyAttendanceRecapService->ensureForUserMonth((int) $userId, $monthStart);
        $isExportAllowed = $recap && ($recap->status === 'disetujui' || $this->monthlyAttendanceRecapService->hasConfirmationWindowExpired($monthStart));
        
        if (!$isExportAllowed) {
            return redirect()->route('pegawai.laporan.index', [
                'month' => $request->input('month'),
                'year' => $request->input('year'),
                'status' => $status,
            ])->with('error', 'Laporan belum dapat diekspor karena rekap masih dalam jendela konfirmasi.');
        }
        
        $report = $this->buildReportData((int) $userId, $start, $end, $status);
        $rows = $report['rows'];
        $fileName = 'laporan-presensi-' . $start . '-sd-' . $end . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['No', 'Tanggal', 'Status', 'Shift', 'Masuk', 'Keluar', 'Keterangan']);
            foreach ($rows as $index => $row) {
                fputcsv($output, [
                    $index + 1,
                    Carbon::parse($row['tanggal'])->format('d-m-Y'),
                    $row['status_label'],
                    $row['shift_nama'] ?? '-',
                    $row['jam_masuk'] ?? '-',
                    $row['jam_keluar'] ?? '-',
                    $row['keterangan'] ?? '-',
                ]);
            }
            fclose($output);
        }, $fileName, ['Content-Type' => 'text/csv']);
    }

    public function approveMonthlyRecap(Request $request, MonthlyAttendanceRecap $recap)
    {
        $userId = (int) Auth::id();
        abort_unless($recap->user_id === $userId, 403);

        try {
            $this->monthlyAttendanceRecapService->approveByPegawai($recap);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()
            ->route('pegawai.laporan.rekap.preview', $recap)
            ->with('success', 'Rekap bulanan berhasil dikonfirmasi. Laporan bulan tersebut sekarang dapat dicetak.');
    }

    private function resolveFilter(Request $request): array
    {
        $validated = $request->validate([
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'min:2000'],
            'status' => ['nullable', 'in:semua,hadir,izin,alpa,alfa,menunggu,ditolak'],
        ]);

        $today = now()->toDateString();
        
        // Determine month and year
        $month = $validated['month'] ?? (int) now()->format('m');
        $year = $validated['year'] ?? (int) now()->format('Y');
        
        // Create date range for the entire month
        $monthDate = Carbon::createFromDate($year, $month, 1);
        $start = $monthDate->startOfMonth()->toDateString();
        $end = $monthDate->endOfMonth()->toDateString();
        
        $status = $validated['status'] ?? 'semua';
        if ($status === 'alfa') {
            $status = 'alpa';
        }

        // Don't allow dates in the future
        if ($end > $today) {
            $end = $today;
        }

        if ($start > $today) {
            $start = $today;
        }

        return [$start, $end, $status];
    }

    private function buildReportData(int $userId, string $start, string $end, string $statusFilter): array
    {
        $presensis = Presensi::query()
            ->with('shift')
            ->where('user_id', $userId)
            ->whereBetween('tanggal', [$start, $end])
            ->orderBy('created_at', 'desc')
            ->get()
            ->groupBy('tanggal')
            ->map(fn ($items) => $this->mergePresensiByDate($items));

        $shiftSchedules = ShiftSchedule::query()
            ->with('shift')
            ->where('user_id', $userId)
            ->whereBetween('tanggal_khusus', [$start, $end])
            ->get()
            ->keyBy(fn ($item) => optional($item->tanggal_khusus)->toDateString());

        $izins = Izin::query()
            ->where('user_id', $userId)
            ->whereDate('tanggal_mulai', '<=', $end)
            ->whereDate('tanggal_selesai', '>=', $start)
            ->get(['id', 'tanggal_mulai', 'tanggal_selesai', 'keterangan']);

        $izinDates = [];
        foreach ($izins as $izin) {
            $izinStart = Carbon::parse($izin->tanggal_mulai)->max(Carbon::parse($start));
            $izinEnd = Carbon::parse($izin->tanggal_selesai)->min(Carbon::parse($end));
            foreach (CarbonPeriod::create($izinStart, $izinEnd) as $date) {
                $izinDates[$date->toDateString()] = $izin;
            }
        }

        $rowsAll = collect();
        foreach (CarbonPeriod::create($start, $end) as $date) {
            $dateKey = $date->toDateString();
            $presensi = $presensis->get($dateKey);
            $shiftSchedule = $shiftSchedules->get($dateKey);
            $izin = $izinDates[$dateKey] ?? null;
            $hasShiftSchedule = (bool) $shiftSchedule;
            $shiftNama = $presensi?->shift?->nama_shift ?? $shiftSchedule?->shift?->nama_shift ?? '-';
            $keterangan = '-';
            $status = 'belum';
            $statusLabel = 'Belum Ada';
            $attendanceStatus = $this->attendanceService->evaluate(
                $presensi?->jam_masuk,
                $presensi?->jam_keluar,
                $izin,
                $dateKey
            );

            if ($presensi) {
                if ($presensi->status === 'menunggu') {
                    $status = 'menunggu';
                    $statusLabel = 'Menunggu';
                } elseif ($presensi->status === 'ditolak') {
                    $status = 'ditolak';
                    $statusLabel = 'Ditolak';
                } else {
                    $status = $attendanceStatus['status_category'];
                    $statusLabel = $attendanceStatus['status_label'];
                }

                $keterangan = trim((string) ($presensi->keterangan ?? ''));
                if ($keterangan === '' && $izin) {
                    $keterangan = trim((string) ($izin->keterangan ?? ''));
                }
                if ($keterangan === '') {
                    $keterangan = '-';
                }
            } elseif ($izin) {
                $status = $attendanceStatus['status_category'];
                $statusLabel = $attendanceStatus['status_label'];
                $keterangan = trim((string) ($izin->keterangan ?? '')) ?: 'Izin';
                if ($status === AttendanceService::CATEGORY_IZIN) {
                    $shiftNama = '-';
                }
            } elseif ($hasShiftSchedule) {
                $shiftWindow = $this->resolveShiftWindow($shiftSchedule->shift, Carbon::parse($dateKey));

                if (now()->gt($shiftWindow['keluar_selesai'])) {
                    $status = 'alpa';
                    $statusLabel = 'Tidak Absen';
                }
            }

            $rowsAll->push([
                'tanggal' => $dateKey,
                'status' => $status,
                'status_label' => $statusLabel,
                'status_code' => $attendanceStatus['status_code'],
                'shift_nama' => $shiftNama,
                'jam_masuk' => $status === AttendanceService::CATEGORY_IZIN ? null : $presensi?->jam_masuk,
                'jam_keluar' => $status === AttendanceService::CATEGORY_IZIN ? null : $presensi?->jam_keluar,
                'durasi_kerja_menit' => $attendanceStatus['work_duration_minutes'],
                'durasi_kerja_label' => $attendanceStatus['work_duration_human'],
                'keterangan' => $keterangan,
            ]);
        }

        $summary = [
            'hadir' => $rowsAll->where('status', 'hadir')->count(),
            'izin' => $rowsAll->where('status', 'izin')->count(),
            'alpa' => $rowsAll->where('status', 'alpa')->count(),
            'alfa' => $rowsAll->where('status', 'alpa')->count(),
            'menunggu' => $rowsAll->where('status', 'menunggu')->count(),
            'ditolak' => $rowsAll->where('status', 'ditolak')->count(),
        ];

        $rows = $statusFilter === 'semua'
            ? $rowsAll
            : $rowsAll->where('status', $statusFilter)->values();

        return [
            'summary' => $summary,
            'rows' => $rows,
            'rekap_items' => $rowsAll,
            'totalData' => $rows->count(),
        ];
    }

    private function paginateRows(Collection $rows, Request $request, int $perPage = 10): LengthAwarePaginator
    {
        $currentPage = max((int) $request->query('page', 1), 1);
        $total = $rows->count();
        $items = $rows->forPage($currentPage, $perPage)->values();

        return new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );
    }

    private function mergePresensiByDate(Collection $items): object
    {
        $masuk = $items->first(fn ($item) => $item->resolved_mode === 'masuk');
        $keluar = $items->first(fn ($item) => $item->resolved_mode === 'keluar');
        $statuses = $items->pluck('status')->filter()->values();

        $status = 'belum';
        if ($statuses->contains('menunggu')) {
            $status = 'menunggu';
        } elseif ($statuses->contains('ditolak')) {
            $status = 'ditolak';
        } elseif ($statuses->contains('alpa')) {
            $status = 'alpa';
        } elseif ($statuses->isNotEmpty() && $statuses->every(fn ($value) => in_array($value, ['hadir', 'disetujui', 'auto', 'izin'], true))) {
            $status = 'hadir';
        }

        $keteranganParts = [];
        foreach ($items as $item) {
            $text = trim((string) $item->keterangan_validasi);
            if ($text !== '') {
                $keteranganParts[] = $item->resolved_mode === 'keluar'
                    ? 'Keluar: ' . $text
                    : 'Masuk: ' . $text;
            }
        }

        return (object) [
            'tanggal' => $items->max('tanggal'),
            'shift' => $masuk?->shift ?? $keluar?->shift ?? $items->first()?->shift,
            'status' => $status,
            'raw_statuses' => $statuses,
            'jam_masuk' => $masuk?->jam_masuk,
            'jam_keluar' => $keluar?->jam_keluar,
            'keterangan' => implode(' | ', array_unique($keteranganParts)),
        ];
    }

    private function resolveMonthlyRecapContext(int $userId, string $start, string $end): array
    {
        $monthStart = $this->monthlyAttendanceRecapService->resolveCalendarMonth($start, $end);
        if (!$monthStart) {
            return [
                'recap' => null,
                'month_label' => null,
                'is_monthly_period' => false,
                'can_print' => false,
                'can_confirm' => false,
                'confirmation_deadline' => null,
                'window_expired' => false,
                'message' => 'Cetak laporan hanya tersedia untuk satu bulan penuh, dari tanggal 1 sampai akhir bulan.',
            ];
        }

        $monthLabel = $monthStart->translatedFormat('F Y');
        if (!$this->monthlyAttendanceRecapService->isMonthClosed($monthStart)) {
            return [
                'recap' => null,
                'month_label' => $monthLabel,
                'is_monthly_period' => true,
                'can_print' => false,
                'can_confirm' => false,
                'confirmation_deadline' => null,
                'window_expired' => false,
                'message' => 'Rekap bulanan ' . $monthLabel . ' baru tersedia setelah bulan berakhir.',
            ];
        }

        $recap = $this->monthlyAttendanceRecapService->ensureForUserMonth($userId, $monthStart);
        $canPrint = $recap?->status === 'disetujui' || $this->monthlyAttendanceRecapService->hasConfirmationWindowExpired($monthStart);
        $confirmationDeadline = $this->monthlyAttendanceRecapService->resolveConfirmationDeadline($monthStart);
        $canConfirm = (bool) $recap && $recap->status === 'pending' && $this->monthlyAttendanceRecapService->isWithinConfirmationWindow($monthStart);
        $windowExpired = (bool) $recap && $recap->status === 'pending' && $this->monthlyAttendanceRecapService->hasConfirmationWindowExpired($monthStart);
        $message = match (true) {
            $recap?->status === 'disetujui' => 'Rekap bulanan sudah dikonfirmasi pegawai dan laporan dapat dicetak.',
            $windowExpired => 'Batas konfirmasi rekap sudah lewat. Laporan bulan ini tetap dapat dicetak walaupun belum dikonfirmasi, namun jika terdapat kesalahan tidak dapat lagi dilakukan perubahan.',
            $canConfirm => 'Periksa rekap absensi terlebih dahulu. Jika sudah sesuai, lakukan konfirmasi paling lambat ' . $confirmationDeadline->translatedFormat('d F Y') . '.',
            default => 'Rekap bulanan belum bisa dikonfirmasi saat ini.',
        };

        return [
            'recap' => $recap,
            'month_label' => $monthLabel,
            'is_monthly_period' => true,
            'can_print' => $canPrint,
            'can_confirm' => $canConfirm,
            'confirmation_deadline' => $confirmationDeadline,
            'window_expired' => $windowExpired,
            'message' => $message,
        ];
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

}

