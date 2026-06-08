<?php

namespace App\Http\Controllers\Atasan;

use App\Http\Controllers\Controller;
use App\Models\Presensi;
use App\Services\InAppNotifier;
use App\Services\MonthlyAttendanceRecapService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class ValidasiPresensiController extends Controller
{
    public function __construct(
        private readonly MonthlyAttendanceRecapService $monthlyAttendanceRecapService
    ) {
    }

    public function index()
    {
        $atasanId = Auth::id();
        $presensis = $this->queryPresensiAtasan($atasanId)
            ->with(['user', 'shift'])
            ->where('status', 'menunggu')
            ->orderBy('tanggal', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('atasan.presensi.index', compact('presensis'));
    }

    public function history(Request $request)
    {
        $atasanId = Auth::id();

        $query = $this->queryPresensiAtasan($atasanId)
            ->with(['user', 'shift'])
            ->whereIn('status', ['disetujui', 'ditolak', 'auto'])
            ->orderByDesc('tanggal_validasi')
            ->orderByDesc('tanggal');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('tanggal_awal')) {
            $query->whereDate('tanggal', '>=', $request->tanggal_awal);
        }

        if ($request->filled('tanggal_akhir')) {
            $query->whereDate('tanggal', '<=', $request->tanggal_akhir);
        }

        if ($request->filled('keyword')) {
            $keyword = trim((string) $request->keyword);
            $query->where(function ($builder) use ($keyword) {
                $builder->whereHas('user', function ($userQuery) use ($keyword) {
                    $userQuery->where('nama', 'like', '%' . $keyword . '%')
                        ->orWhere('nip', 'like', '%' . $keyword . '%');
                })->orWhereHas('shift', function ($shiftQuery) use ($keyword) {
                    $shiftQuery->where('nama_shift', 'like', '%' . $keyword . '%');
                })->orWhere('keterangan_validasi', 'like', '%' . $keyword . '%');
            });
        }

        $presensis = $query->paginate(12)->withQueryString();

        $summary = [
            'disetujui' => $this->queryPresensiAtasan($atasanId)
                ->where('status', 'disetujui')
                ->count(),
            'ditolak' => $this->queryPresensiAtasan($atasanId)
                ->where('status', 'ditolak')
                ->count(),
            'auto' => $this->queryPresensiAtasan($atasanId)
                ->where('status', 'auto')
                ->count(),
        ];

        return view('atasan.presensi.history', compact('presensis', 'summary'));
    }

    public function approve($id)
    {
        $presensi = Presensi::with('user')->findOrFail($id);

        if (!$this->canBeValidatedByCurrentAtasan($presensi)) {
            return back()->with('error', 'Anda tidak berwenang memvalidasi presensi ini.');
        }

        if ($presensi->status !== 'menunggu') {
            return back()->with('error', 'Presensi ini sudah divalidasi sebelumnya.');
        }

        $this->monthlyAttendanceRecapService->ensureMonthEditable(
            (int) $presensi->user_id,
            (string) $presensi->tanggal,
            'Presensi tidak dapat diubah karena rekap bulanan pada periode tersebut sudah disetujui pegawai.'
        );

        $presensi->update([
            'status' => 'disetujui',
            'tanggal_validasi' => now(),
            'keterangan_validasi' => 'Disetujui oleh atasan.',
        ]);

        $modeLabel = strtolower($presensi->mode_label);
        $notifier = new InAppNotifier();
        $notifier->notifyUser(
            (int) $presensi->user_id,
            'Presensi Disetujui',
            $presensi->mode_label . ' tanggal ' . $presensi->tanggal . ' telah disetujui atasan.',
            route('pegawai.presensi.riwayat')
        );
        $notifier->notifyRole(
            'admin',
            'Validasi Presensi Selesai',
            'Validasi ' . $modeLabel . ' pegawai telah disetujui oleh atasan untuk tanggal ' . $presensi->tanggal . '.',
            route('admin.dashboard')
        );
        $notifier->notifyRole(
            'kepegawaian',
            'Validasi Presensi Selesai',
            $presensi->mode_label . ' tanggal ' . $presensi->tanggal . ' sudah disetujui atasan.',
            route('kepegawaian.laporan.index')
        );

        return back()->with('success', $presensi->mode_label . ' berhasil disetujui.');
    }

    public function reject(Request $request, $id)
    {
        $request->validate([
            'alasan_penolakan' => 'required|string|min:5',
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
            'alasan_penolakan.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $presensi = Presensi::with('user')->findOrFail($id);

        if (!$this->canBeValidatedByCurrentAtasan($presensi)) {
            return back()->with('error', 'Anda tidak berwenang memvalidasi presensi ini.');
        }

        if ($presensi->status !== 'menunggu') {
            return back()->with('error', 'Presensi ini sudah divalidasi sebelumnya.');
        }

        $this->monthlyAttendanceRecapService->ensureMonthEditable(
            (int) $presensi->user_id,
            (string) $presensi->tanggal,
            'Presensi tidak dapat diubah karena rekap bulanan pada periode tersebut sudah disetujui pegawai.'
        );

        $presensi->update([
            'status' => 'ditolak',
            'tanggal_validasi' => now(),
            'keterangan_validasi' => 'Ditolak oleh atasan. Alasan: ' . trim((string) $request->alasan_penolakan),
        ]);

        $modeLabel = strtolower($presensi->mode_label);
        $notifier = new InAppNotifier();
        $notifier->notifyUser(
            (int) $presensi->user_id,
            'Presensi Ditolak',
            $presensi->mode_label . ' tanggal ' . $presensi->tanggal . ' ditolak. Alasan: ' . $request->alasan_penolakan,
            route('pegawai.presensi.riwayat')
        );
        $notifier->notifyRole(
            'admin',
            'Presensi Ditolak',
            'Ada ' . $modeLabel . ' yang ditolak atasan pada tanggal ' . $presensi->tanggal . '.',
            route('admin.dashboard')
        );
        $notifier->notifyRole(
            'kepegawaian',
            'Presensi Ditolak',
            $presensi->mode_label . ' pegawai tanggal ' . $presensi->tanggal . ' ditolak atasan.',
            route('kepegawaian.laporan.index')
        );

        return back()->with('success', $presensi->mode_label . ' berhasil ditolak.');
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

    private function canBeValidatedByCurrentAtasan(Presensi $presensi): bool
    {
        $currentAtasanId = (int) Auth::id();

        if (!Schema::hasColumn('presensis', 'atasan_id')) {
            return (int) ($presensi->user?->atasan_id ?? 0) === $currentAtasanId;
        }

        if ((int) ($presensi->atasan_id ?? 0) === $currentAtasanId) {
            return true;
        }

        return $presensi->atasan_id === null
            && (int) ($presensi->user?->atasan_id ?? 0) === $currentAtasanId;
    }
}

