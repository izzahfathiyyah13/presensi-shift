<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\BuildsLaporanPresensi;
use App\Http\Controllers\Controller;
use App\Models\MonthlyAttendanceRecap;
use App\Services\InAppNotifier;
use App\Services\MonthlyAttendanceRecapService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LaporanController extends Controller
{
    use BuildsLaporanPresensi;

    public function __construct(
        private readonly MonthlyAttendanceRecapService $monthlyAttendanceRecapService
    ) {
    }

    public function index(Request $request)
    {
        [$start, $end, $status, $unitId, $userId] = $this->resolvePeriod($request);
        $reportData = $this->buildLaporanData($start, $end, $status, $unitId, $userId);

        // Auto-confirm recaps yang sudah melewati confirmation window
        $monthStart = $this->monthlyAttendanceRecapService->resolveCalendarMonth($start, $end);
        if ($monthStart && $this->monthlyAttendanceRecapService->isMonthClosed($monthStart)) {
            $this->monthlyAttendanceRecapService->autoConfirmExpiredRecaps(
                collect($reportData['rekapByPegawai'])->pluck('user_id')->all(),
                $monthStart
            );
        }

        $monthlyRecapContext = $this->resolveMonthlyRecapContext($reportData, $start, $end);

        return view('laporan.index', array_merge($reportData, [
            'routePrefix' => 'admin',
            'roleLabel' => 'Admin',
            'monthlyRecaps' => $monthlyRecapContext['recaps'],
            'isMonthlyPeriod' => $monthlyRecapContext['is_monthly_period'],
            'monthlyRecapMonthLabel' => $monthlyRecapContext['month_label'],
            'canPrintMonthlyReport' => $monthlyRecapContext['can_print'],
            'monthlyPrintMessage' => $monthlyRecapContext['message'],
        ]));
    }

    public function print(Request $request)
    {
        [$start, $end, $status, $unitId, $userId] = $this->resolvePeriod($request);
        
        // Admin harus memilih unit kerja terlebih dahulu untuk mencetak laporan
        if (Auth::user()?->role === 'admin' && !$unitId) {
            return redirect()->route('admin.laporan.index', [
                'month' => Carbon::parse($start)->month,
                'year' => Carbon::parse($start)->year,
                'status' => $status,
            ])->with('error', 'Silakan pilih unit kerja terlebih dahulu sebelum mencetak laporan.');
        }
        
        $reportData = $this->buildLaporanData($start, $end, $status, $unitId, $userId);
        $pendingCount = collect($reportData['pendingPresensis'] ?? [])->count();
        if ($pendingCount > 0) {
            return redirect()->route('admin.laporan.index', [
                'month' => Carbon::parse($start)->month,
                'year' => Carbon::parse($start)->year,
                'status' => $status,
                'unit_id' => $unitId,
                'user_id' => $userId,
            ])->with('error', 'Laporan tidak dapat dicetak karena masih ada presensi berstatus menunggu validasi.');
        }

        // Auto-confirm recaps yang sudah melewati confirmation window
        $monthStart = Carbon::create(
            Carbon::parse($start)->year,
            Carbon::parse($start)->month,
            1
        );
        $this->monthlyAttendanceRecapService->autoConfirmExpiredRecaps(
            collect($reportData['rekapByPegawai'])->pluck('user_id')->all(),
            $monthStart
        );

        $gate = $this->monthlyAttendanceRecapService->buildPrintGate(
            collect($reportData['rekapByPegawai'])->pluck('user_id')->all(),
            $start,
            $end
        );
        if (!$gate['allowed']) {
            return redirect()->route('admin.laporan.index', [
                'month' => Carbon::parse($start)->month,
                'year' => Carbon::parse($start)->year,
                'status' => $status,
                'unit_id' => $unitId,
                'user_id' => $userId,
            ])->with('error', $gate['reason']);
        }
        $printRows = $reportData['presensis']->where('status', '!=', 'menunggu')->values();

        $reportData['presensis'] = $printRows;
        $reportData['summary'] = array_merge($reportData['summary'], [
            'hadir_disetujui' => $printRows->where('status', 'hadir')->count(),
            'menunggu' => 0,
            'ditolak' => $printRows->where('status', 'ditolak')->count(),
            'alpa' => $printRows->where('status', 'alpa')->count(),
            'izin' => $printRows->where('status', 'izin')->count(),
        ]);

        return view('laporan.print', array_merge($reportData, [
            'roleLabel' => 'Admin',
        ]));
    }

    public function returnRecapToPending(Request $request, MonthlyAttendanceRecap $recap)
    {
        $validated = $request->validate([
            'review_notes' => ['nullable', 'string'],
        ]);

        try {
            $this->monthlyAttendanceRecapService->returnToPending(
                $recap,
                (int) Auth::id(),
                $validated['review_notes'] ?? null
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        $notifier = new InAppNotifier();
        $notifier->notifyUser(
            (int) $recap->user_id,
            'Rekap Bulanan Perlu Dikonfirmasi Ulang',
            'Rekap absensi bulan ' . Carbon::parse($recap->period_start)->translatedFormat('F Y') . ' sudah direview dan dikembalikan ke status pending.',
            route('pegawai.laporan.index', [
                'start_date' => Carbon::parse($recap->period_start)->startOfMonth()->toDateString(),
                'end_date' => Carbon::parse($recap->period_start)->endOfMonth()->toDateString(),
            ])
        );

        return back()->with('success', 'Rekap bulanan berhasil dikembalikan ke status pending untuk konfirmasi ulang pegawai.');
    }

    private function resolveMonthlyRecapContext(array $reportData, string $start, string $end): array
    {
        $monthStart = $this->monthlyAttendanceRecapService->resolveCalendarMonth($start, $end);
        $pendingCount = collect($reportData['pendingPresensis'] ?? [])->count();
        if ($pendingCount > 0) {
            return [
                'recaps' => collect(),
                'is_monthly_period' => (bool) $monthStart,
                'month_label' => $monthStart?->translatedFormat('F Y'),
                'can_print' => false,
                'message' => 'Laporan tidak dapat dicetak karena masih ada presensi berstatus menunggu validasi.',
            ];
        }

        $gate = $this->monthlyAttendanceRecapService->buildPrintGate(
            collect($reportData['rekapByPegawai'])->pluck('user_id')->all(),
            $start,
            $end
        );
        $recaps = collect($gate['recaps'] ?? [])
            ->map(function ($recap) use ($start, $end) {
                if (!$recap) {
                    return $recap;
                }

                $recap->attendance_percentage = $this->monthlyAttendanceRecapService
                    ->calculatePresenceAchievement((int) $recap->user_id, $start, $end)['attendance_percentage'];

                return $recap;
            });

        return [
            'recaps' => $recaps,
            'is_monthly_period' => (bool) $gate['month_start'],
            'month_label' => $gate['month_start']?->translatedFormat('F Y'),
            'can_print' => $gate['allowed'],
            'message' => $gate['reason'] ?: 'Semua rekap bulanan pada periode ini sudah disetujui dan laporan dapat dicetak.',
        ];
    }

}

