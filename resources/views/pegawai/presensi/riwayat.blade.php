@extends('layouts.app')

@section('title', 'Riwayat Presensi')
@section('header_note', 'Riwayat presensi pribadi beserta status validasi.')

@section('content')
@php
    $statusOptions = [
        'semua' => 'Semua Status',
        'disetujui' => 'Diterima',
        'auto' => 'Auto Approval',
        'menunggu' => 'Menunggu',
        'ditolak' => 'Ditolak',
        'izin' => 'Izin',
        'alpa' => 'Tidak Absen',
    ];
    $totalSummary = ($summary['diterima'] ?? 0) + ($summary['ditolak'] ?? 0) + ($summary['menunggu'] ?? 0) + ($summary['izin'] ?? 0);
@endphp

<div class="space-y-6">
    <div class="panel border border-slate-200 bg-gradient-to-br from-slate-50 to-white p-6">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-slate-900">Riwayat Presensi Saya</h2>
                <p class="mt-1 text-sm text-slate-600">Gunakan rentang tanggal dan status, lalu klik <span class="font-semibold text-slate-800">Tampilkan</span> untuk memuat data.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-600">
                    Total Riwayat: {{ $totalSummary }}
                </span>
                @if ($shouldShow)
                    <span class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                        Data Ditampilkan
                    </span>
                @else
                    <span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">
                        Menunggu Filter
                    </span>
                @endif
            </div>
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="panel border border-emerald-100 bg-emerald-50/80 p-5">
            <p class="text-sm font-medium text-slate-600">Diterima</p>
            <div class="mt-2 flex items-center justify-between">
                <p class="text-4xl font-extrabold text-emerald-700">{{ $summary['diterima'] }}</p>
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m5 13 4 4L19 7"/></svg>
                </span>
            </div>
        </div>

        <div class="panel border border-rose-100 bg-rose-50/80 p-5">
            <p class="text-sm font-medium text-slate-600">Ditolak</p>
            <div class="mt-2 flex items-center justify-between">
                <p class="text-4xl font-extrabold text-rose-700">{{ $summary['ditolak'] }}</p>
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-rose-100 text-rose-600">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </span>
            </div>
        </div>

        <div class="panel border border-amber-100 bg-amber-50/80 p-5">
            <p class="text-sm font-medium text-slate-600">Menunggu</p>
            <div class="mt-2 flex items-center justify-between">
                <p class="text-4xl font-extrabold text-amber-700">{{ $summary['menunggu'] }}</p>
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-amber-100 text-amber-600">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 8v5"/><path d="M12 16h.01"/></svg>
                </span>
            </div>
        </div>

        <div class="panel border border-blue-100 bg-blue-50/80 p-5">
            <p class="text-sm font-medium text-slate-600">Izin</p>
            <div class="mt-2 flex items-center justify-between">
                <p class="text-4xl font-extrabold text-blue-700">{{ $summary['izin'] }}</p>
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-blue-100 text-blue-600">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 12h8"/><path d="M12 8v8"/><circle cx="12" cy="12" r="9"/></svg>
                </span>
            </div>
        </div>
    </div>

    <div class="panel border border-slate-200 p-5">
        <form id="riwayatFilterForm" method="GET" class="grid gap-3 xl:grid-cols-[minmax(180px,1fr)_minmax(180px,1fr)_minmax(220px,1fr)_auto] xl:items-end">
            <div>
                <label class="mb-1 block text-xs font-semibold tracking-wide text-slate-600">Tanggal Awal</label>
                <input type="date" name="start_date" value="{{ $filterStartDate }}" class="app-input">
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold tracking-wide text-slate-600">Tanggal Akhir</label>
                <input type="date" name="end_date" value="{{ $filterEndDate }}" class="app-input">
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold tracking-wide text-slate-600">Status</label>
                <select name="status" class="app-select">
                    @foreach($statusOptions as $value => $label)
                        <option value="{{ $value }}" {{ $status === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex gap-2">
                <button type="submit" name="tampilkan" value="1" class="btn-main">Tampilkan</button>
                <a href="{{ route('pegawai.presensi.riwayat') }}" class="btn-soft">Reset</a>
            </div>
        </form>
    </div>

    @if (!$shouldShow)
        <div class="panel border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
            Pilih filter yang diinginkan lalu klik <span class="font-semibold">Tampilkan</span> untuk melihat riwayat presensi.
        </div>
    @elseif ($hasDateFilter)
        <div class="panel border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600">
            Menampilkan hasil berdasarkan rentang tanggal yang dipilih.
        </div>
    @endif

    <div class="panel p-0 overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
            <h3 class="text-lg font-semibold text-slate-900">Daftar Riwayat</h3>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">{{ $presensis->total() }} data</span>
        </div>

        <div class="table-wrap border-0 overflow-x-auto">
            <table class="app-table min-w-full">
                <thead>
                    <tr>
                        <th>TANGGAL</th>
                        <th>MODE</th>
                        <th>SHIFT</th>
                        <th>WAKTU</th>
                        <th>FOTO</th>
                        <th>STATUS</th>
                        <th>KETERANGAN</th>
                    </tr>
                </thead>
                <tbody>
                    @if (!$shouldShow)
                        <tr>
                            <td colspan="7" class="py-10 text-center text-slate-500">
                                Data belum ditampilkan. Klik tombol <span class="font-semibold text-slate-700">Tampilkan</span> terlebih dahulu.
                            </td>
                        </tr>
                    @else
                        @forelse ($presensis as $item)
                            @php
                                $isAccepted = in_array($item->status, ['disetujui', 'auto']);
                                $isRejected = $item->status === 'ditolak';
                                $isWaiting = $item->status === 'menunggu';
                                $isIzin = $item->status === 'izin';

                                $badgeClass = 'bg-slate-100 text-slate-700';
                                if ($isAccepted) $badgeClass = 'bg-emerald-100 text-emerald-700';
                                if ($isRejected) $badgeClass = 'bg-rose-100 text-rose-700';
                                if ($isWaiting) $badgeClass = 'bg-amber-100 text-amber-700';
                                if ($isIzin) $badgeClass = 'bg-blue-100 text-blue-700';

                                $keterangan = $item->keterangan_validasi;
                                if (!$keterangan && $isIzin) {
                                    $keterangan = 'Izin';
                                }
                            @endphp
                            <tr>
                                <td class="font-semibold text-slate-900">{{ \Carbon\Carbon::parse($item->tanggal)->format('d-m-Y') }}</td>
                                <td>
                                    @if ($isIzin)
                                        -
                                    @else
                                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                                            {{ $item->mode_label ?? '-' }}
                                        </span>
                                    @endif
                                </td>
                                <td>{{ $item->shift?->nama_shift ?? '-' }}</td>
                                <td class="font-semibold text-slate-900">{{ $item->waktu_presensi ?? ($item->jam_masuk ?? $item->jam_keluar ?? '-') }}</td>
                                <td>
                                    <div class="flex flex-wrap gap-2">
                                        @if(!empty($item->foto_presensi))
                                            <a href="{{ asset('storage/' . $item->foto_presensi) }}" target="_blank" class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-100">Lihat Foto</a>
                                        @elseif(!empty($item->foto_masuk))
                                            <a href="{{ asset('storage/' . $item->foto_masuk) }}" target="_blank" class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-100">Foto Masuk</a>
                                        @elseif(!empty($item->foto_keluar))
                                            <a href="{{ asset('storage/' . $item->foto_keluar) }}" target="_blank" class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">Foto Keluar</a>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <span class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-sm font-semibold {{ $badgeClass }}">
                                        {{ $item->status_label }}
                                    </span>
                                </td>
                                <td class="max-w-sm text-slate-600">{{ $keterangan ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-10 text-center text-slate-500">Tidak ada data pada filter yang dipilih.</td>
                            </tr>
                        @endforelse
                    @endif
                </tbody>
            </table>
            @if ($shouldShow)
                <x-table-pagination :paginator="$presensis" />
            @endif
        </div>
    </div>
</div>

@endsection
