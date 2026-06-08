@extends('layouts.app')

@section('title', 'Dashboard Admin')
@section('header_note', 'Ringkasan operasional sistem presensi berbasis shift.')

@section('content')
<div class="space-y-6">
    <div class="panel dashboard-hero">
        <div class="dashboard-hero-grid">
            <div class="dashboard-hero-copy">
                <span class="dashboard-hero-eyebrow">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M4 21v-7"/>
                        <path d="M10 21V3"/>
                        <path d="M16 21v-4"/>
                        <path d="M22 21v-9"/>
                    </svg>
                    Dashboard Admin
                </span>
                <h2 class="dashboard-hero-title">Ringkasan Operasional Sistem</h2>
                <p class="dashboard-hero-text">Akses cepat ke pengelolaan data, laporan presensi, dan pantauan aktivitas sistem dengan tampilan yang lebih konsisten antar perangkat.</p>
                <div class="dashboard-hero-actions">
                    <a href="{{ route('admin.users.index') }}" class="dashboard-hero-action dashboard-hero-action--primary">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                        Kelola User
                    </a>
                    <a href="{{ route('admin.laporan.index') }}" class="dashboard-hero-action dashboard-hero-action--secondary">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <path d="M14 2v6h6"/>
                            <path d="M8 13h8"/>
                            <path d="M8 17h6"/>
                        </svg>
                        Laporan Presensi
                    </a>
                </div>
            </div>
            <div class="dashboard-hero-metric">
                <div class="dashboard-hero-metric-head">
                    <p class="dashboard-hero-metric-label">Lokasi Aktif</p>
                    <span class="dashboard-hero-metric-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 21s-6-5.33-6-11a6 6 0 1 1 12 0c0 5.67-6 11-6 11Z"/>
                            <circle cx="12" cy="10" r="2.5"/>
                        </svg>
                    </span>
                </div>
                <p class="dashboard-hero-metric-value">{{ $stats['lokasi_aktif'] }}</p>
                <p class="dashboard-hero-metric-note">Total lokasi tersimpan {{ $stats['total_lokasi'] }} data dan siap dipakai untuk validasi presensi.</p>
            </div>
        </div>
    </div>

    <div class="dashboard-kpis md:grid-cols-2 xl:grid-cols-4">
        <div class="dashboard-kpi">
            <div class="dashboard-kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div>
            <div class="dashboard-kpi-value">{{ $stats['total_pegawai'] }}</div>
            <div class="dashboard-kpi-label">Total Pegawai</div>
        </div>
        <div class="dashboard-kpi">
            <div class="dashboard-kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21a8 8 0 1 0-16 0"/><circle cx="12" cy="7" r="4"/></svg></div>
            <div class="dashboard-kpi-value">{{ $stats['total_atasan'] }}</div>
            <div class="dashboard-kpi-label">Total Atasan</div>
        </div>
        <div class="dashboard-kpi">
            <div class="dashboard-kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20v-6"/><path d="M9 20h6"/><path d="M10 3h4a2 2 0 0 1 2 2v3H8V5a2 2 0 0 1 2-2z"/><path d="M6 8h12v5a6 6 0 0 1-12 0z"/></svg></div>
            <div class="dashboard-kpi-value">{{ $stats['total_kepegawaian'] }}</div>
            <div class="dashboard-kpi-label">Kepegawaian</div>
        </div>
        <div class="dashboard-kpi">
            <div class="dashboard-kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 8v4l2.5 2.5"/><circle cx="12" cy="12" r="9"/></svg></div>
            <div class="dashboard-kpi-value">{{ $stats['menunggu_validasi'] }}</div>
            <div class="dashboard-kpi-label">Menunggu Validasi</div>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-[1.05fr_0.95fr]">
        <div class="panel dashboard-section-card">
            <div class="dashboard-card-head">
                <div>
                    <h2>Presensi Terbaru</h2>
                    <p>Monitor data presensi terbaru dengan kolom yang tetap rapi dan mudah dibaca pada layar kecil.</p>
                </div>
                <a href="{{ route('admin.laporan.index') }}" class="dashboard-card-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M5 12h14"/>
                        <path d="m12 5 7 7-7 7"/>
                    </svg>
                    Buka laporan
                </a>
            </div>
            <div class="table-wrap">
                <table class="app-table min-w-full">
                    <thead>
                        <tr>
                            <th>Pegawai</th>
                            <th>Tanggal</th>
                            <th>Shift</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentPresensis as $item)
                            <tr>
                                <td>
                                    <div class="font-medium text-slate-900">{{ $item->user->nama ?? '-' }}</div>
                                    <div class="text-xs text-slate-500">{{ $item->user->nip ?? '-' }}</div>
                                </td>
                                <td>{{ \Carbon\Carbon::parse($item->tanggal)->format('d-m-Y') }}</td>
                                <td>{{ $item->shift->nama_shift ?? '-' }}</td>
                                <td><span class="rounded-full bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-700">{{ $item->status_label }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-slate-500">Belum ada data presensi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel dashboard-section-card">
            <div class="dashboard-card-head">
                <div>
                    <h2>Aktivitas Sistem</h2>
                    <p>Aktivitas penting disusun dengan ritme visual yang lebih konsisten agar status sistem cepat dipahami.</p>
                </div>
                <a href="{{ route('admin.logs.index') }}" class="dashboard-card-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M5 12h14"/>
                        <path d="m12 5 7 7-7 7"/>
                    </svg>
                    Lihat semua
                </a>
            </div>
            <div class="dashboard-feed">
                @forelse($logs as $log)
                    @php
                        $activityText = strtolower($log->aktivitas ?? '');
                        $isLogin = str_contains($activityText, 'login');
                        $isValidation = str_contains($activityText, 'valid') || str_contains($activityText, 'approve');
                        $iconClass = $isLogin
                            ? 'dashboard-feed-icon--login'
                            : ($isValidation
                                ? 'dashboard-feed-icon--validation'
                                : 'dashboard-feed-icon--general');
                    @endphp
                    <div class="dashboard-feed-item">
                        <span class="dashboard-feed-icon {{ $iconClass }}">
                            @if ($isLogin)
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                                    <path d="M10 17l5-5-5-5"/>
                                    <path d="M15 12H3"/>
                                </svg>
                            @elseif ($isValidation)
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M20 6 9 17l-5-5"/>
                                </svg>
                            @else
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M12 20v-6"/>
                                    <path d="M9 20h6"/>
                                    <path d="M10 3h4a2 2 0 0 1 2 2v3H8V5a2 2 0 0 1 2-2z"/>
                                    <path d="M6 8h12v5a6 6 0 0 1-12 0z"/>
                                </svg>
                            @endif
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-semibold text-slate-900">{{ $log->aktivitas }}</p>
                                </div>
                                <span class="rounded-full bg-[#e8f0ff] px-3 py-1 text-[11px] font-semibold text-[#153b7a]">
                                    {{ $log->created_at->format('d-m-Y H:i') }}
                                </span>
                            </div>
                            <p class="mt-2 text-sm leading-6 text-slate-500">{{ $log->keterangan ?: 'Tidak ada keterangan tambahan.' }}</p>
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-[#cbdcf6] bg-[#f6f9ff] px-4 py-8 text-center text-sm text-slate-500">
                        Belum ada log aktivitas terbaru.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
