@extends('layouts.app')

@section('title', 'Laporan Presensi')
@section('header_note', 'Rekap presensi pegawai untuk kebutuhan kepegawaian.')

@section('content')
<div class="space-y-6">
    <div class="panel p-6">
        <form method="GET" class="grid gap-4 md:grid-cols-4 md:items-end">
            <div>
                <label class="app-label">Tanggal Mulai</label>
                <input type="date" name="start_date" value="{{ $start }}" class="app-input">
            </div>
            <div>
                <label class="app-label">Tanggal Selesai</label>
                <input type="date" name="end_date" value="{{ $end }}" class="app-input">
            </div>
            <button class="btn-main">Tampilkan</button>
        </form>
    </div>

    <div class="grid gap-4 md:grid-cols-4">
        <div class="panel p-5">
            <p class="text-sm text-slate-500">Hadir Disetujui</p>
            <p class="text-2xl font-bold text-emerald-600">{{ $summary['hadir_disetujui'] }}</p>
        </div>
        <div class="panel p-5">
            <p class="text-sm text-slate-500">Menunggu Validasi</p>
            <p class="text-2xl font-bold text-amber-600">{{ $summary['menunggu'] }}</p>
        </div>
        <div class="panel p-5">
            <p class="text-sm text-slate-500">Ditolak</p>
            <p class="text-2xl font-bold text-rose-600">{{ $summary['ditolak'] }}</p>
        </div>
        <div class="panel p-5">
            <p class="text-sm text-slate-500">Izin</p>
            <p class="text-2xl font-bold text-blue-600">{{ $summary['izin'] }}</p>
        </div>
    </div>

    <div class="panel p-6">
        <div class="table-wrap overflow-x-auto">
            <table class="app-table min-w-full">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Pegawai</th>
                        <th>Masuk</th>
                        <th>Keluar</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($presensis as $item)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($item->tanggal)->format('d-m-Y') }}</td>
                            <td>{{ $item->user->nama ?? '-' }}</td>
                            <td>{{ $item->jam_masuk ?? '-' }}</td>
                            <td>{{ $item->jam_keluar ?? '-' }}</td>
                            <td>{{ $item->status_label }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-slate-500">Tidak ada data pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
