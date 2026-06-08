<?php

namespace App\Http\Controllers;

use App\Models\Izin;
use App\Models\Log;
use App\Models\Presensi;
use App\Models\PresensiLocation;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use App\Services\MonthlyAttendanceRecapService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function __construct(
        private readonly MonthlyAttendanceRecapService $monthlyAttendanceRecapService
    ) {
    }

    public function admin()
    {
        $today = Carbon::today();

        $stats = [
            'total_pegawai' => User::where('role', 'pegawai')->count(),
            'total_atasan' => User::where('role', 'atasan')->count(),
            'total_kepegawaian' => User::where('role', 'kepegawaian')->count(),
            'total_shift' => Shift::count(),
            'total_jadwal' => ShiftSchedule::count(),
            'presensi_hari_ini' => Presensi::whereDate('tanggal', $today)->count(),
            'menunggu_validasi' => Presensi::where('status', 'menunggu')->count(),
            'izin_hari_ini' => Izin::whereDate('tanggal_mulai', '<=', $today)
                ->whereDate('tanggal_selesai', '>=', $today)
                ->count(),
            'total_lokasi' => PresensiLocation::count(),
            'lokasi_aktif' => PresensiLocation::count(),
        ];

        $logs = Log::with('user')->latest()->take(5)->get();
        $recentPresensis = Presensi::with(['user', 'shift'])->latest('created_at')->take(6)->get();

        return view('admin.dashboard', compact('stats', 'logs', 'recentPresensis'));
    }

    public function adminLogs()
    {
        $logs = Log::with('user')->latest()->paginate(20);
        return view('admin.logs.index', compact('logs'));
    }

    public function pegawai()
    {
        $user = Auth::user();
        $today = Carbon::today();

        $shiftToday = $user->shiftHariIni();
        $presensiHariIniRows = Presensi::with('shift')
            ->where('user_id', $user->id)
            ->whereDate('tanggal', $today)
            ->orderBy('created_at', 'desc')
            ->get();
        $presensiHariIni = $this->summarizePresensiRows($presensiHariIniRows);
        $riwayatTerbaru = Presensi::with('shift')->where('user_id', $user->id)->latest('tanggal')->take(5)->get();
        $personalLogs = Log::where('user_id', $user->id)->latest()->take(5)->get();
        $izinAktif = Izin::where('user_id', $user->id)
            ->whereDate('tanggal_mulai', '<=', $today)
            ->whereDate('tanggal_selesai', '>=', $today)
            ->latest('tanggal_mulai')
            ->first();

        $startMonth = now()->startOfMonth()->toDateString();
        $endMonth = $today->toDateString();

        $presensiMonthRows = Presensi::query()
            ->where('user_id', $user->id)
            ->whereBetween('tanggal', [$startMonth, $endMonth])
            ->orderBy('created_at', 'desc')
            ->get();

        $presensiByDate = $presensiMonthRows
            ->groupBy('tanggal')
            ->map(fn ($items) => $this->summarizePresensiRows($items));
        $presenceAchievement = $this->monthlyAttendanceRecapService->calculatePresenceAchievement(
            (int) $user->id,
            $startMonth,
            $endMonth
        );

        $izinsBulanIni = Izin::query()
            ->where('user_id', $user->id)
            ->whereDate('tanggal_mulai', '<=', $endMonth)
            ->whereDate('tanggal_selesai', '>=', $startMonth)
            ->get(['tanggal_mulai', 'tanggal_selesai']);

        $izinDates = [];
        foreach ($izinsBulanIni as $izin) {
            $izinStart = Carbon::parse($izin->tanggal_mulai)->max(Carbon::parse($startMonth));
            $izinEnd = Carbon::parse($izin->tanggal_selesai)->min(Carbon::parse($endMonth));

            foreach (CarbonPeriod::create($izinStart, $izinEnd) as $date) {
                $izinDates[$date->toDateString()] = true;
            }
        }

        $statBulanIni = [
            'hadir' => 0,
            'menunggu' => 0,
            'ditolak' => 0,
            'alpa' => 0,
            'izin' => 0,
            'total_hari' => 0,
            'total_jadwal' => $presenceAchievement['scheduled_count'],
            'total_target_absen' => $presenceAchievement['presence_target_points'],
            'total_absen_tercapai' => $presenceAchievement['presence_completed_points'],
        ];

        foreach (CarbonPeriod::create($startMonth, $endMonth) as $date) {
            $dateKey = $date->toDateString();
            $presensi = $presensiByDate->get($dateKey);
            $statBulanIni['total_hari']++;

            if (isset($izinDates[$dateKey])) {
                $statBulanIni['izin']++;
                continue;
            }

            if (!$presensi) {
                continue;
            }

            if (in_array($presensi->status, ['disetujui', 'auto'], true)) {
                $statBulanIni['hadir']++;
                continue;
            }

            if ($presensi->status === 'menunggu') {
                $statBulanIni['menunggu']++;
                continue;
            }

            if ($presensi->status === 'ditolak') {
                $statBulanIni['ditolak']++;
                continue;
            }

            if ($presensi->status === 'alpa') {
                $statBulanIni['alpa']++;
            }
        }

        $pendingMonthlyRecap = $this->monthlyAttendanceRecapService->resolvePendingRecapForDashboard((int) $user->id);
        $pendingMonthlyRecapMonthLabel = $pendingMonthlyRecap
            ? Carbon::parse($pendingMonthlyRecap->period_start)->translatedFormat('F Y')
            : null;
        $pendingMonthlyRecapDeadline = $pendingMonthlyRecap
            ? $this->monthlyAttendanceRecapService->resolveConfirmationDeadline(Carbon::parse($pendingMonthlyRecap->period_start))
            : null;
        $pendingMonthlyRecapCanConfirm = $pendingMonthlyRecap
            ? $this->monthlyAttendanceRecapService->isWithinConfirmationWindow(Carbon::parse($pendingMonthlyRecap->period_start))
            : false;

        return view('pegawai.dashboard', compact(
            'shiftToday',
            'presensiHariIni',
            'riwayatTerbaru',
            'statBulanIni',
            'personalLogs',
            'izinAktif',
            'pendingMonthlyRecap',
            'pendingMonthlyRecapMonthLabel',
            'pendingMonthlyRecapDeadline',
            'pendingMonthlyRecapCanConfirm'
        ));
    }

    public function atasan()
    {
        $today = Carbon::today();
        $atasanId = Auth::id();

        $stats = [
            'menunggu_validasi' => $this->queryPresensiAtasan($atasanId)->where('status', 'menunggu')->count(),
            'disetujui_hari_ini' => $this->queryPresensiAtasan($atasanId)->whereDate('tanggal_validasi', $today)->where('status', 'disetujui')->count(),
            'ditolak_hari_ini' => $this->queryPresensiAtasan($atasanId)->whereDate('tanggal_validasi', $today)->where('status', 'ditolak')->count(),
            'auto_approve_hari_ini' => $this->queryPresensiAtasan($atasanId)->whereDate('tanggal_validasi', $today)->where('status', 'auto')->count(),
        ];

        $pending = $this->queryPresensiAtasan($atasanId)
            ->with(['user', 'shift'])
            ->where('status', 'menunggu')
            ->orderBy('tanggal', 'desc')
            ->take(8)
            ->get();

        $recentDecisions = $this->queryPresensiAtasan($atasanId)
            ->with(['user', 'shift'])
            ->whereIn('status', ['disetujui', 'ditolak', 'auto'])
            ->latest('tanggal_validasi')
            ->take(5)
            ->get();

        return view('atasan.dashboard', compact('stats', 'pending', 'recentDecisions'));
    }

    public function kepegawaian()
    {
        $startMonth = now()->startOfMonth()->toDateString();
        $endMonth = now()->endOfMonth()->toDateString();

        $stats = [
            'total_pegawai' => User::where('role', 'pegawai')->count(),
            'izin_bulan_ini' => Izin::whereDate('tanggal_mulai', '<=', $endMonth)->whereDate('tanggal_selesai', '>=', $startMonth)->count(),
            'hadir_disetujui' => Presensi::whereBetween('tanggal', [$startMonth, $endMonth])->whereIn('status', ['disetujui', 'auto'])->count(),
            'menunggu_validasi' => Presensi::where('status', 'menunggu')->count(),
        ];

        $izinTerbaru = Izin::with('user')->latest('created_at')->take(8)->get();
        $recentLogs = Log::with('user')
            ->whereHas('user', fn ($query) => $query->where('role', 'kepegawaian'))
            ->latest('created_at')
            ->take(5)
            ->get();

        return view('kepegawaian.dashboard', compact('stats', 'izinTerbaru', 'recentLogs'));
    }

    private function queryPresensiAtasan(int $atasanId)
    {
        if (!Schema::hasColumn('presensis', 'atasan_id')) {
            return Presensi::query()
                ->whereHas('user', fn ($userQuery) => $userQuery->where('atasan_id', $atasanId));
        }

        return Presensi::query()->where(function ($query) use ($atasanId) {
            $query->where('atasan_id', $atasanId)
                ->orWhere(function ($fallback) use ($atasanId) {
                    $fallback->whereNull('atasan_id')
                        ->whereHas('user', fn ($userQuery) => $userQuery->where('atasan_id', $atasanId));
                });
        });
    }

    private function summarizePresensiRows($rows): ?object
    {
        $rows = collect($rows)->filter();
        if ($rows->isEmpty()) {
            return null;
        }

        $masuk = $rows->first(fn ($row) => $row->resolved_mode === 'masuk');
        $keluar = $rows->first(fn ($row) => $row->resolved_mode === 'keluar');
        $statuses = $rows->pluck('status')->filter()->values();

        $statusLabel = 'Belum Presensi';
        $status = null;
        if ($statuses->contains('menunggu')) {
            $statusLabel = 'Menunggu Validasi';
            $status = 'menunggu';
        } elseif ($statuses->contains('ditolak')) {
            $statusLabel = 'Ada Yang Ditolak';
            $status = 'ditolak';
        } elseif ($statuses->isNotEmpty() && $statuses->every(fn ($status) => in_array($status, ['disetujui', 'auto'], true))) {
            $statusLabel = 'Disetujui';
            $status = $statuses->contains('auto') ? 'auto' : 'disetujui';
        } elseif ($statuses->contains('alpa')) {
            $statusLabel = 'Tidak Absen';
            $status = 'alpa';
        }

        return (object) [
            'tanggal' => $rows->max('tanggal'),
            'shift' => $masuk?->shift ?? $keluar?->shift ?? $rows->first()?->shift,
            'jam_masuk' => $masuk?->jam_masuk,
            'jam_keluar' => $keluar?->jam_keluar,
            'status' => $status,
            'status_label' => $statusLabel,
        ];
    }
}
