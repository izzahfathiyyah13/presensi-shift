@extends('layouts.app')

@section('title', 'Master Data Shift')
@section('header_note', 'Kelola jadwal shift kerja dan batas waktu presensi pegawai.')

@section('content')
<div class="space-y-4">
    @if(session('success'))
        <div class="app-alert success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="app-alert error">{{ session('error') }}</div>
    @endif

    @if($errors->any())
        <div class="app-alert error">{{ $errors->first() }}</div>
    @endif

    <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800">
        <p class="font-semibold">Tentang Batas Waktu Presensi:</p>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            <li><b>Batas Awal Masuk:</b> Waktu paling awal pegawai bisa absen masuk</li>
            <li><b>Batas Akhir Masuk:</b> Waktu paling akhir pegawai bisa absen masuk (setelah ini dianggap terlambat)</li>
            <li><b>Batas Awal Keluar:</b> Waktu paling awal pegawai bisa absen keluar</li>
            <li><b>Batas Akhir Keluar:</b> Waktu paling akhir pegawai bisa absen keluar</li>
        </ul>
    </div>

    <div class="panel p-0 overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <h3 class="text-xl font-bold text-slate-900">Daftar Shift</h3>
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3">
                    <span class="text-sm font-semibold text-blue-600">{{ $shifts->total() }} data</span>
                    <a href="{{ route('admin.shift.create') }}" class="btn-main inline-flex items-center gap-2 !py-2 !text-xs">
                        <span>+</span>
                        <span>Tambah Shift</span>
                    </a>
                </div>
            </div>
        </div>

        <div class="table-wrap border-0">
            <table class="app-table">
                <thead>
                    <tr>
                        <th>NAMA SHIFT</th>
                        <th>JAM MASUK</th>
                        <th>BATAS MASUK</th>
                        <th>JAM KELUAR</th>
                        <th>BATAS KELUAR</th>
                        <th>AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($shifts as $shift)
                        @php
                            $jamMasuk = \Illuminate\Support\Str::of($shift->jam_masuk)->substr(0,5);
                            $jamKeluar = \Illuminate\Support\Str::of($shift->jam_keluar)->substr(0,5);
                            $batasMasukAwal = \Illuminate\Support\Str::of($shift->batas_masuk_awal ?: $shift->jam_masuk)->substr(0,5);
                            $batasMasukAkhir = \Illuminate\Support\Str::of($shift->batas_masuk_akhir ?: $shift->jam_masuk)->substr(0,5);
                            $batasKeluarAwal = \Illuminate\Support\Str::of($shift->batas_keluar_awal ?: $shift->jam_keluar)->substr(0,5);
                            $batasKeluarAkhir = \Illuminate\Support\Str::of($shift->batas_keluar_akhir ?: $shift->jam_keluar)->substr(0,5);
                        @endphp
                        <tr>
                            <td class="font-semibold text-slate-900">{{ $shift->nama_shift }}</td>
                            <td><span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700">{{ $jamMasuk }}</span></td>
                            <td>
                                <div class="space-y-1 text-xs">
                                    <div>Awal: <span class="rounded bg-green-100 px-2 py-[2px] text-green-700">{{ $batasMasukAwal }}</span></div>
                                    <div>Akhir: <span class="rounded bg-red-100 px-2 py-[2px] text-red-700">{{ $batasMasukAkhir }}</span></div>
                                </div>
                            </td>
                            <td><span class="rounded-full bg-purple-100 px-3 py-1 text-xs font-semibold text-purple-700">{{ $jamKeluar }}</span></td>
                            <td>
                                <div class="space-y-1 text-xs">
                                    <div>Awal: <span class="rounded bg-green-100 px-2 py-[2px] text-green-700">{{ $batasKeluarAwal }}</span></div>
                                    <div>Akhir: <span class="rounded bg-red-100 px-2 py-[2px] text-red-700">{{ $batasKeluarAkhir }}</span></div>
                                </div>
                            </td>
                            <td class="table-actions">
                                <a href="{{ route('admin.shift.edit', $shift->id) }}" class="icon-btn edit" title="Edit">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>
                                </a>

                                <form action="{{ route('admin.shift.destroy', $shift->id) }}" method="POST" class="inline" data-confirm="Shift ini akan dihapus dari master data." data-confirm-title="Hapus Shift?" data-confirm-ok="Ya, hapus">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="icon-btn delete" title="Hapus">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-slate-500">Belum ada data shift.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <x-table-pagination :paginator="$shifts" :show-info="false" />
        </div>
    </div>
</div>
@endsection
