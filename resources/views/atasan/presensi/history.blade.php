@extends('layouts.app')

@section('title', 'Riwayat Validasi')
@section('header_note', 'Lihat seluruh keputusan validasi presensi yang sudah diproses.')

@section('content')
<div class="space-y-6">
    <div class="grid gap-4 md:grid-cols-3">
        <div class="panel border border-[#d8e7ff] bg-[#f4f8ff] p-5">
            <p class="text-sm text-[#215fcc]">Disetujui</p>
            <p class="mt-2 text-3xl font-bold text-[#0f2a5a]">{{ $summary['disetujui'] }}</p>
        </div>
        <div class="panel border border-[#cfe0ff] bg-[#edf4ff] p-5">
            <p class="text-sm text-[#1b4fa8]">Disetujui Otomatis</p>
            <p class="mt-2 text-3xl font-bold text-[#153b7a]">{{ $summary['auto'] }}</p>
        </div>
        <div class="panel border border-[#bfd4fb] bg-[#e2ecff] p-5">
            <p class="text-sm text-[#153b7a]">Ditolak</p>
            <p class="mt-2 text-3xl font-bold text-[#0f2a5a]">{{ $summary['ditolak'] }}</p>
        </div>
    </div>

    <div class="panel p-6">
        <div class="mb-4 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Filter Riwayat</h2>
                <p class="text-sm text-slate-500">Saring berdasarkan pegawai, tanggal, dan hasil validasi.</p>
            </div>
            <a href="{{ route('atasan.presensi.validasi') }}" class="inline-flex items-center justify-center rounded-xl bg-[#e8f0ff] px-4 py-2 text-sm font-semibold text-[#153b7a] hover:bg-[#dbe8ff]">
                Kembali ke Approval
            </a>
        </div>

        <form method="GET" class="grid gap-4 md:grid-cols-5">
            <div class="md:col-span-2">
                <label class="mb-1 block text-sm font-medium text-slate-700">Keyword</label>
                <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Nama pegawai, NIP, shift..." class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none focus:border-[#215fcc]">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Tanggal Awal</label>
                <input type="date" name="tanggal_awal" value="{{ request('tanggal_awal') }}" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none focus:border-[#215fcc]">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Tanggal Akhir</label>
                <input type="date" name="tanggal_akhir" value="{{ request('tanggal_akhir') }}" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none focus:border-[#215fcc]">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Status</label>
                <select name="status" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none focus:border-[#215fcc]">
                    <option value="">Semua Status</option>
                    <option value="disetujui" @selected(request('status') === 'disetujui')>Disetujui</option>
                    <option value="auto" @selected(request('status') === 'auto')>Disetujui Otomatis</option>
                    <option value="ditolak" @selected(request('status') === 'ditolak')>Ditolak</option>
                </select>
            </div>
            <div class="md:col-span-5 flex flex-wrap gap-3">
                <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-[#153b7a] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#0f2a5a]">
                    Tampilkan
                </button>
                <a href="{{ route('atasan.presensi.history') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <div class="panel p-6">
        <div class="mb-4">
            <h2 class="text-lg font-semibold text-slate-900">Daftar Riwayat Validasi</h2>
            <p class="text-sm text-slate-500">Semua keputusan presensi bawahan yang sudah final.</p>
        </div>
        <div class="table-wrap overflow-x-auto">
            <table class="app-table min-w-full">
                <thead>
                    <tr>
                        <th>Pegawai</th>
                        <th>Tanggal</th>
                        <th>Mode</th>
                        <th>Shift</th>
                        <th>Status</th>
                        <th>Waktu Validasi</th>
                        <th>Keterangan</th>
                        <th>Diproses Oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($presensis as $item)
                        <tr>
                            <td>
                                <div class="font-medium text-slate-900">{{ $item->user->nama ?? '-' }}</div>
                                <div class="text-xs text-slate-500">{{ $item->user->nip ?? '-' }}</div>
                            </td>
                            <td>{{ \Carbon\Carbon::parse($item->tanggal)->format('d-m-Y') }}</td>
                            <td>{{ $item->mode_label }}</td>
                            <td>{{ $item->shift->nama_shift ?? '-' }}</td>
                            <td>
                                @php
                                    $statusClass = match ($item->status) {
                                        'disetujui' => 'bg-[#e8f0ff] text-[#153b7a]',
                                        'auto' => 'bg-[#edf4ff] text-[#215fcc]',
                                        'ditolak' => 'bg-[#e2ecff] text-[#0f2a5a]',
                                        default => 'bg-slate-100 text-slate-700',
                                    };
                                @endphp
                                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $statusClass }}">
                                    {{ $item->status_label }}
                                </span>
                            </td>
                            <td>{{ optional($item->tanggal_validasi)->format('d-m-Y H:i') ?? '-' }}</td>
                            <td class="text-sm text-slate-600">
                                {{ $item->keterangan_validasi ?: '-' }}
                            </td>
                            <td>{{ $item->status === 'auto' ? 'Sistem' : 'Atasan' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-slate-500">Belum ada riwayat validasi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <x-table-pagination :paginator="$presensis" />
        </div>

    </div>
</div>
@endsection
