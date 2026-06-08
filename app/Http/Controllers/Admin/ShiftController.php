<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ShiftController extends Controller
{
    public function index()
    {
        $shifts = Shift::query()->latest()->paginate(10)->withQueryString();
        return view('admin.shift.index', compact('shifts'));
    }

    public function create()
    {
        return view('admin.shift.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_shift' => 'required',
            'jam_masuk' => 'required|date_format:H:i',
            'jam_keluar' => 'required|date_format:H:i',
            'batas_masuk_awal' => 'required|date_format:H:i',
            'batas_masuk_akhir' => 'required|date_format:H:i',
            'batas_keluar_awal' => 'required|date_format:H:i',
            'batas_keluar_akhir' => 'required|date_format:H:i',
        ]);

        $isOvernight = $request->jam_keluar < $request->jam_masuk;
        $batas = $this->resolveBatasWaktu($request);

        Shift::create([
            'nama_shift' => $request->nama_shift,
            'jam_masuk' => $request->jam_masuk,
            'jam_keluar' => $request->jam_keluar,
            'is_overnight' => $isOvernight,
            'batas_masuk_awal' => $batas['batas_masuk_awal'],
            'batas_masuk_akhir' => $batas['batas_masuk_akhir'],
            'batas_keluar_awal' => $batas['batas_keluar_awal'],
            'batas_keluar_akhir' => $batas['batas_keluar_akhir'],
        ]);

        return redirect()->route('admin.shift.index')->with('success', 'Shift berhasil ditambahkan');
    }

    public function edit($id)
    {
        $shift = Shift::findOrFail($id);
        return view('admin.shift.edit', compact('shift'));
    }

    public function update(Request $request, $id)
    {
        $shift = Shift::findOrFail($id);

        $request->validate([
            'nama_shift' => 'required',
            'jam_masuk' => 'required|date_format:H:i',
            'jam_keluar' => 'required|date_format:H:i',
            'batas_masuk_awal' => 'nullable|date_format:H:i',
            'batas_masuk_akhir' => 'nullable|date_format:H:i',
            'batas_keluar_awal' => 'nullable|date_format:H:i',
            'batas_keluar_akhir' => 'nullable|date_format:H:i',
        ]);

        $isOvernight = $request->jam_keluar < $request->jam_masuk;
        $batas = $this->resolveBatasWaktu($request);

        $shift->update([
            'nama_shift' => $request->nama_shift,
            'jam_masuk' => $request->jam_masuk,
            'jam_keluar' => $request->jam_keluar,
            'is_overnight' => $isOvernight,
            'batas_masuk_awal' => $batas['batas_masuk_awal'],
            'batas_masuk_akhir' => $batas['batas_masuk_akhir'],
            'batas_keluar_awal' => $batas['batas_keluar_awal'],
            'batas_keluar_akhir' => $batas['batas_keluar_akhir'],
        ]);

        return back()->with('success', 'Shift berhasil diupdate');
    }

    public function destroy($id)
    {
        $shift = Shift::findOrFail($id);

        if ($shift->schedules()->count() > 0) {
            return back()->with('error', 'Shift masih digunakan!');
        }

        $shift->delete();

        return back()->with('success', 'Shift berhasil dihapus');
    }

    private function resolveBatasWaktu(Request $request): array
    {
        $jamMasuk = Carbon::createFromFormat('H:i', $request->jam_masuk);
        $jamKeluar = Carbon::createFromFormat('H:i', $request->jam_keluar);

        return [
            'batas_masuk_awal' => $request->input('batas_masuk_awal') ?: $jamMasuk->copy()->subHour()->format('H:i:s'),
            'batas_masuk_akhir' => $request->input('batas_masuk_akhir') ?: $jamMasuk->copy()->addHour()->format('H:i:s'),
            'batas_keluar_awal' => $request->input('batas_keluar_awal') ?: $jamKeluar->copy()->format('H:i:s'),
            'batas_keluar_akhir' => $request->input('batas_keluar_akhir') ?: $jamKeluar->copy()->addHour()->format('H:i:s'),
        ];
    }
}

