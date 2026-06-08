<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UnitKerja;
use Illuminate\Http\Request;

class UnitKerjaController extends Controller
{
    public function index()
    {
        $units = UnitKerja::query()
            ->withCount('users')
            ->orderBy('nama_unit')
            ->paginate(10)
            ->withQueryString();

        return view('admin.unit_kerja.index', [
            'units' => $units,
        ]);
    }

    public function create()
    {
        return view('admin.unit_kerja.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_unit' => 'required|string|max:150',
        ]);

        $namaUnit = trim($validated['nama_unit']);
        UnitKerja::create([
            'nama_unit' => $namaUnit,
        ]);

        return redirect()->route('admin.units.index')
            ->with('success', 'Unit kerja berhasil ditambahkan.');
    }

    public function edit(UnitKerja $unit)
    {
        return view('admin.unit_kerja.edit', [
            'unit' => $unit,
        ]);
    }

    public function update(Request $request, UnitKerja $unit)
    {
        $validated = $request->validate([
            'nama_unit' => 'required|string|max:150',
        ]);

        $namaUnit = trim($validated['nama_unit']);
        $unit->update([
            'nama_unit' => $namaUnit,
        ]);

        return redirect()->route('admin.units.index')
            ->with('success', 'Unit kerja berhasil diperbarui.');
    }

    public function destroy(UnitKerja $unit)
    {
        if ($unit->users()->exists()) {
            return back()->with('error', 'Unit kerja tidak bisa dihapus karena masih dipakai oleh pegawai.');
        }

        $unit->delete();

        return redirect()->route('admin.units.index')
            ->with('success', 'Unit kerja berhasil dihapus.');
    }
}

