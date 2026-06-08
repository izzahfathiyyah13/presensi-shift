@extends('layouts.app')

@section('title', 'Dashboard Atasan')
@section('header_note', 'Pantau dan validasi antrian presensi tim secara cepat.')

@section('content')
@php
    $totalDecision = max(1, $stats['disetujui_hari_ini'] + $stats['ditolak_hari_ini'] + $stats['menunggu_validasi']);
    $resolveRate = (int) round((($stats['disetujui_hari_ini'] + $stats['ditolak_hari_ini']) / $totalDecision) * 100);
@endphp

<div class="space-y-6">
    <div class="panel dashboard-hero">
        <div class="dashboard-hero-grid">
            <div class="dashboard-hero-copy">
                <span class="dashboard-hero-eyebrow">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 6 9 17l-5-5"/>
                    </svg>
                    Dashboard Atasan
                </span>
                <h2 class="dashboard-hero-title">Validasi Presensi</h2>
                <p class="dashboard-hero-text">Pantau antrean persetujuan tim, lanjutkan validasi dari satu tempat, dan baca status terbaru dengan tampilan yang lebih rapih di mobile.</p>
                <div class="dashboard-hero-actions">
                    <a href="{{ route('atasan.presensi.validasi') }}" class="dashboard-hero-action dashboard-hero-action--primary">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 6 9 17l-5-5"/>
                        </svg>
                        Buka Validasi
                    </a>
                    <a href="{{ route('atasan.dashboard') }}" class="dashboard-hero-action dashboard-hero-action--secondary">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 12a9 9 0 1 1-2.64-6.36"/>
                            <path d="M21 3v6h-6"/>
                        </svg>
                        Refresh
                    </a>
                </div>
            </div>
            <div class="dashboard-hero-metric">
                <div class="dashboard-hero-metric-head">
                    <p class="dashboard-hero-metric-label">Tingkat Penyelesaian</p>
                    <span class="dashboard-hero-metric-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 3v18h18"/>
                            <path d="m7 14 3-3 3 2 4-5"/>
                        </svg>
                    </span>
                </div>
                <p class="dashboard-hero-metric-value">{{ $resolveRate }}%</p>
                <p class="dashboard-hero-metric-note">Dihitung dari presensi yang sudah diproses dan antrean validasi hari ini.</p>
            </div>
        </div>
    </div>

    <div class="dashboard-kpis md:grid-cols-2 xl:grid-cols-4">
        <div class="dashboard-kpi">
            <div class="dashboard-kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 8v4l2.5 2.5"/><circle cx="12" cy="12" r="9"/></svg></div>
            <div class="dashboard-kpi-value">{{ $stats['menunggu_validasi'] }}</div>
            <div class="dashboard-kpi-label">Menunggu Validasi</div>
        </div>
        <div class="dashboard-kpi">
            <div class="dashboard-kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg></div>
            <div class="dashboard-kpi-value">{{ $stats['disetujui_hari_ini'] }}</div>
            <div class="dashboard-kpi-label">Disetujui Hari Ini</div>
        </div>
        <div class="dashboard-kpi">
            <div class="dashboard-kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m18 6-12 12"/><path d="m6 6 12 12"/></svg></div>
            <div class="dashboard-kpi-value">{{ $stats['ditolak_hari_ini'] }}</div>
            <div class="dashboard-kpi-label">Ditolak Hari Ini</div>
        </div>
        <div class="dashboard-kpi">
            <div class="dashboard-kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg></div>
            <div class="dashboard-kpi-value">{{ $stats['auto_approve_hari_ini'] }}</div>
            <div class="dashboard-kpi-label">Auto Approve</div>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-[1.05fr_0.95fr]">
        <div class="panel dashboard-section-card">
            <div class="dashboard-card-head">
                <div>
                    <h2>Antrian Validasi</h2>
                    <p>Daftar menunggu validasi ditata ulang supaya informasi pegawai, mode, dan status tetap nyaman dibaca saat tabel digeser.</p>
                </div>
                <a href="{{ route('atasan.presensi.validasi') }}" class="dashboard-card-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M5 12h14"/>
                        <path d="m12 5 7 7-7 7"/>
                    </svg>
                    Halaman validasi
                </a>
            </div>
            <div class="table-wrap">
                <table class="app-table min-w-full">
                    <thead>
                        <tr>
                            <th>Pegawai</th>
                            <th>Tanggal</th>
                            <th>Shift</th>
                            <th>Mode / Waktu</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pending as $item)
                            <tr>
                                <td>
                                    <div class="font-medium text-slate-900">{{ $item->user->nama ?? '-' }}</div>
                                    <div class="text-xs text-slate-500">{{ $item->user->nip ?? '-' }}</div>
                                </td>
                                <td>{{ \Carbon\Carbon::parse($item->tanggal)->format('d-m-Y') }}</td>
                                <td>{{ $item->shift->nama_shift ?? '-' }}</td>
                                <td>{{ $item->mode_label }} - {{ $item->waktu_presensi ?? '-' }}</td>
                                <td><span class="rounded-full bg-yellow-100 px-2 py-1 text-xs font-semibold text-yellow-700">Menunggu</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-slate-500">Tidak ada antrian validasi saat ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel dashboard-section-card">
            <div class="dashboard-card-head">
                <div>
                    <h2>Keputusan Terbaru</h2>
                    <p>Riwayat keputusan disusun dengan header yang konsisten agar lebih mudah dipindai pada layar sempit.</p>
                </div>
            </div>
            <div class="dashboard-feed">
                @forelse($recentDecisions as $item)
                    @php
                        $isApproved = $item->status === 'disetujui';
                        $isAuto = $item->status === 'auto';
                        $isRejected = $item->status === 'ditolak';
                        $iconClass = $isApproved
                            ? 'dashboard-feed-icon--approved'
                            : ($isAuto
                                ? 'dashboard-feed-icon--auto'
                                : 'dashboard-feed-icon--rejected');
                    @endphp
                    <div class="dashboard-feed-item">
                        <span class="dashboard-feed-icon {{ $iconClass }}">
                            @if ($isApproved)
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M20 6 9 17l-5-5"/>
                                </svg>
                            @elseif ($isAuto)
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="9"/>
                                    <path d="M12 7v5l3 3"/>
                                </svg>
                            @else
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="m18 6-12 12"/>
                                    <path d="m6 6 12 12"/>
                                </svg>
                            @endif
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-semibold text-slate-900">{{ $item->user->nama ?? '-' }}</p>
                                </div>
                                <span class="rounded-full bg-[#e8f0ff] px-3 py-1 text-[11px] font-semibold text-[#153b7a]">
                                    {{ optional($item->tanggal_validasi)->format('d-m-Y H:i') ?? '-' }}
                                </span>
                            </div>
                            <p class="mt-2 text-sm leading-6 text-slate-500">
                                Diproses oleh: {{ $item->status === 'auto' ? 'Sistem' : 'Atasan' }}
                            </p>
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-[#cbdcf6] bg-[#f6f9ff] px-4 py-8 text-center text-sm text-slate-500">
                        Belum ada keputusan validasi terbaru.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
