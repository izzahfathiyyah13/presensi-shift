<?php

namespace App\Http\Controllers\Kepegawaian;

use App\Http\Controllers\Controller;
use App\Models\Izin;
use App\Models\Presensi;
use App\Models\User;
use App\Services\InAppNotifier;
use App\Services\MonthlyAttendanceRecapService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class IzinController extends Controller
{
    public function __construct(
        private readonly MonthlyAttendanceRecapService $monthlyAttendanceRecapService
    ) {
    }

    public function index()
    {
        $unitId = $this->kepegawaianUnitId();

        $pegawai = User::where('role', 'pegawai')
            ->where('unit_id', $unitId)
            ->orderBy('nama')
            ->get(['id', 'nama', 'nip']);

        $izins = Izin::with('user')
            ->whereHas('user', fn ($query) => $query->where('unit_id', $unitId))
            ->orderBy('tanggal_mulai', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('kepegawaian.izin.index', [
            'pegawai' => $pegawai,
            'izins' => $izins,
            'managedUnit' => Auth::user()?->unitKerja,
        ]);
    }

    public function store(Request $request)
    {
        $unitId = $this->kepegawaianUnitId();

        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'jenis' => 'required|in:izin biasa,sakit,dadakan,cuti,dinas luar',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'keterangan' => 'nullable|string',
            'dokumen' => 'sometimes|nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $user = User::where('role', 'pegawai')
            ->where('unit_id', $unitId)
            ->findOrFail($validated['user_id']);

        $this->monthlyAttendanceRecapService->ensurePeriodEditable(
            (int) $user->id,
            $validated['tanggal_mulai'],
            $validated['tanggal_selesai'],
            'Data izin tidak dapat diinput karena rentang tanggal tersebut masuk ke bulan rekap yang sudah disetujui pegawai'
        );

        $existingIzin = Izin::query()
            ->where('user_id', $user->id)
            ->whereDate('tanggal_mulai', '<=', $validated['tanggal_selesai'])
            ->whereDate('tanggal_selesai', '>=', $validated['tanggal_mulai'])
            ->first();

        if ($existingIzin) {
            return back()
                ->withInput()
                ->with('error', 'Pegawai ini sudah memiliki izin pada tanggal yang sama atau masih dalam rentang izin lain.');
        }

        $dokumenPath = null;
        if ($request->hasFile('dokumen')) {
            $dokumenPath = $request->file('dokumen')->store('izin-dokumen', 'public');
        }

        $tanggalMulai = Carbon::parse($validated['tanggal_mulai'])->startOfDay();
        $kategori = now()->startOfDay()->gt($tanggalMulai) ? 'post' : 'pra';

        $izinPayload = [
            'user_id' => $user->id,
            'jenis' => $validated['jenis'],
            'kategori' => $kategori,
            'tanggal_mulai' => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'],
            'keterangan' => $validated['keterangan'] ?? null,
            'dokumen' => $dokumenPath,
        ];

        $izin = Izin::create($izinPayload);

        if ($izin->kategori === 'post') {
            Presensi::query()
                ->where('user_id', $user->id)
                ->whereBetween('tanggal', [$izin->tanggal_mulai, $izin->tanggal_selesai])
                ->where('status', 'alpa')
                ->update([
                    'status' => 'izin',
                    'tanggal_validasi' => now(),
                    'keterangan_validasi' => 'Status diubah otomatis menjadi izin berdasarkan input izin post.',
                ]);
        }

        $notifier = new InAppNotifier();
        $notifier->notifyUser(
            (int) $user->id,
            'Data Izin Ditambahkan',
            'Izin ' . $validated['jenis'] . ' untuk periode ' . $validated['tanggal_mulai'] . ' s/d ' . $validated['tanggal_selesai'] . ' telah diinput.',
            route('pegawai.dashboard')
        );
        $notifier->notifyRole(
            'admin',
            'Input Izin Baru',
            'Bagian kepegawaian menambahkan izin ' . $validated['jenis'] . ' untuk pegawai ' . $user->nama . '.',
            route('admin.dashboard')
        );

        return redirect()->route('kepegawaian.izin.index')
            ->with('success', 'Data izin berhasil disimpan.');
    }

    public function dokumen(Izin $izin)
    {
        $unitId = $this->kepegawaianUnitId();

        $isAllowed = User::query()
            ->where('id', $izin->user_id)
            ->where('role', 'pegawai')
            ->where('unit_id', $unitId)
            ->exists();

        abort_unless($isAllowed, 403, 'Anda tidak berwenang membuka dokumen izin ini.');
        abort_if(empty($izin->dokumen), 404, 'Dokumen tidak tersedia.');
        abort_unless(Storage::disk('public')->exists($izin->dokumen), 404, 'Dokumen tidak ditemukan.');

        return response()->file(
            Storage::disk('public')->path($izin->dokumen),
            ['Content-Disposition' => 'inline; filename="' . basename($izin->dokumen) . '"']
        );
    }

    private function kepegawaianUnitId(): int
    {
        $unitId = (int) (Auth::user()?->unit_id ?? 0);

        abort_if($unitId <= 0, 403, 'Akun kepegawaian ini belum memiliki unit kerja.');

        return $unitId;
    }
}
