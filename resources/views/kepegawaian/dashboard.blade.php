@extends('layouts.app')

@section('title', 'Dashboard Kepegawaian')
@section('header_note', 'Ringkasan pengelolaan izin dan presensi pegawai.')

@section('content')
@php
$totalScope = max(1, $stats['total_pegawai']);
@endphp

<div class="space-y-6">

```
{{-- HERO --}}
<div class="panel dashboard-hero">
    <div class="dashboard-hero-grid">
        <div class="dashboard-hero-copy">
            <span class="dashboard-hero-eyebrow">
                Dashboard Kepegawaian
            </span>

            <h2 class="dashboard-hero-title">Ringkasan Izin & Presensi</h2>

            <p class="dashboard-hero-text">
                Akses pengelolaan izin, pantau kehadiran, dan lihat aktivitas terbaru.
            </p>

            <div class="dashboard-hero-actions">
                <a href="{{ route('kepegawaian.izin.index') }}" 
                   class="dashboard-hero-action dashboard-hero-action--primary">
                    Input Izin
                </a>

                <a href="{{ route('kepegawaian.laporan.index') }}" 
                   class="dashboard-hero-action dashboard-hero-action--secondary">
                    Laporan Presensi
                </a>
            </div>
        </div>
    </div>
</div>

{{-- KPI --}}
<div class="dashboard-kpis md:grid-cols-2 xl:grid-cols-4">

    <div class="dashboard-kpi">
        <div class="dashboard-kpi-value">{{ $stats['total_pegawai'] }}</div>
        <div class="dashboard-kpi-label">Total Pegawai</div>
    </div>

    <div class="dashboard-kpi">
        <div class="dashboard-kpi-value">{{ $stats['izin_bulan_ini'] }}</div>
        <div class="dashboard-kpi-label">Izin Bulan Ini</div>
    </div>

    <div class="dashboard-kpi">
        <div class="dashboard-kpi-value">{{ $stats['hadir_disetujui'] }}</div>
        <div class="dashboard-kpi-label">Hadir Disetujui</div>
    </div>

    <div class="dashboard-kpi">
        <div class="dashboard-kpi-value">{{ $stats['menunggu_validasi'] }}</div>
        <div class="dashboard-kpi-label">Menunggu Validasi</div>
    </div>

</div>

{{-- CONTENT --}}
<div class="grid gap-6 xl:grid-cols-[1.05fr_0.95fr]">

    {{-- IZIN TERBARU --}}
    <div class="panel dashboard-section-card">
        <div class="dashboard-card-head">
            <div>
                <h2>Izin Terbaru</h2>
                <p>Data izin terbaru pegawai.</p>
            </div>
            <a href="{{ route('kepegawaian.izin.index') }}" class="dashboard-card-link">
                Kelola izin
            </a>
        </div>

        <div class="table-wrap">
            <table class="app-table min-w-full">
                <thead>
                    <tr>
                        <th>Pegawai</th>
                        <th>Jenis</th>
                        <th>Kategori</th>
                        <th>Periode</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($izinTerbaru as $izin)
                        <tr>
                            <td>{{ $izin->user->nama ?? '-' }}</td>
                            <td>{{ $izin->jenis }}</td>
                            <td class="uppercase">{{ $izin->kategori }}</td>
                            <td>
                                {{ \Carbon\Carbon::parse($izin->tanggal_mulai)->format('d-m-Y') }}
                                -
                                {{ \Carbon\Carbon::parse($izin->tanggal_selesai)->format('d-m-Y') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-slate-500">
                                Belum ada data izin
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- AKTIVITAS --}}
    <div class="panel dashboard-section-card">
        <div class="dashboard-card-head">
            <div>
                <h2>Aktivitas Terbaru</h2>
                <p>Log aktivitas sistem terbaru.</p>
            </div>
        </div>

        <div class="dashboard-feed">
            @forelse($recentLogs as $item)
                <div class="dashboard-feed-item">
                    <div class="min-w-0 flex-1">
                        <div class="flex justify-between">
                            <p class="font-semibold text-slate-900">
                                {{ $item->aktivitas ?? '-' }}
                            </p>
                            <span class="text-xs text-slate-400">
                                {{ optional($item->created_at)->format('d-m-Y H:i') }}
                            </span>
                        </div>

                        <p class="mt-2 text-sm text-slate-500">
                            {{ $item->keterangan ?: '-' }}
                        </p>

                        <p class="mt-1 text-xs text-slate-400">
                            {{ $item->user->nama ?? 'Sistem' }}
                        </p>
                    </div>
                </div>
            @empty
                <div class="text-center text-sm text-slate-500 py-6">
                    Belum ada aktivitas
                </div>
            @endforelse
        </div>
    </div>

</div>
```

</div>
@endsection
