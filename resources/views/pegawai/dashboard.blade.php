@extends('layouts.app')

@section('title', 'Dashboard Pegawai')
@section('header_note', 'Ringkasan presensi pribadi dan aktivitas terbaru.')

@section('content')
@php
    $approved = (int) $statBulanIni['hadir'];
    $pending = (int) $statBulanIni['menunggu'];
    $rejected = (int) $statBulanIni['ditolak'];
    $alpa = (int) ($statBulanIni['alpa'] ?? 0);
    $izin = (int) ($statBulanIni['izin'] ?? 0);
    $scheduledCount = (int) ($statBulanIni['total_jadwal'] ?? 0);
    $presenceTargetPoints = (int) ($statBulanIni['total_target_absen'] ?? 0);
    $presenceCompletedPoints = (int) ($statBulanIni['total_absen_tercapai'] ?? 0);
    $presenceRate = $presenceTargetPoints > 0
        ? (int) round(($presenceCompletedPoints / $presenceTargetPoints) * 100)
        : 0;
@endphp

<div class="space-y-6">
    <div class="panel dashboard-hero">
        <div class="dashboard-hero-grid">
            <div class="dashboard-hero-copy">
                <span class="dashboard-hero-eyebrow">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 20v-6"/>
                        <path d="M9 20h6"/>
                        <path d="M10 3h4a2 2 0 0 1 2 2v3H8V5a2 2 0 0 1 2-2z"/>
                        <path d="M6 8h12v5a6 6 0 0 1-12 0z"/>
                    </svg>
                    Dashboard Pegawai
                </span>
                <h2 class="dashboard-hero-title">Ringkasan Kehadiran Anda</h2>
                <p class="dashboard-hero-text">Lihat progres presensi bulan ini, akses absen harian lebih cepat, dan cek rekap tanpa perlu berpindah-pindah halaman.</p>
                <div class="dashboard-hero-actions">
                    <a href="{{ route('pegawai.presensi.index') }}" class="dashboard-hero-action dashboard-hero-action--primary">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 20v-6"/>
                            <path d="M9 20h6"/>
                            <path d="M10 3h4a2 2 0 0 1 2 2v3H8V5a2 2 0 0 1 2-2z"/>
                            <path d="M6 8h12v5a6 6 0 0 1-12 0z"/>
                        </svg>
                        Halaman Presensi
                    </a>
                    @if($pendingMonthlyRecap)
                        <a href="{{ route('pegawai.laporan.rekap.preview', $pendingMonthlyRecap) }}" class="dashboard-hero-action dashboard-hero-action--secondary">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M3 12s3.5-6 9-6 9 6 9 6-3.5 6-9 6-9-6-9-6Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            Preview Rekap Bulanan
                        </a>
                    @else
                        <a href="{{ route('pegawai.laporan.index') }}" class="dashboard-hero-action dashboard-hero-action--secondary">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <path d="M14 2v6h6"/>
                                <path d="M8 13h8"/>
                                <path d="M8 17h6"/>
                            </svg>
                            Laporan Pribadi
                        </a>
                    @endif
                </div>
            </div>
            <div class="dashboard-hero-metric">
                <div class="dashboard-hero-metric-head">
                    <p class="dashboard-hero-metric-label">Capaian Presensi</p>
                    <span class="dashboard-hero-metric-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 3v18h18"/>
                            <path d="m7 14 3-3 3 2 4-5"/>
                        </svg>
                    </span>
                </div>
                <p class="dashboard-hero-metric-value">{{ $presenceRate }}%</p>
                <p class="dashboard-hero-metric-note">{{ $presenceCompletedPoints }} dari {{ $presenceTargetPoints }} titik absen pada {{ $scheduledCount }} jadwal bulan ini.</p>
            </div>
        </div>
    </div>

    @if($pendingMonthlyRecap)
        <div class="panel border border-amber-200 bg-amber-50 p-4 shadow-[0_14px_32px_rgba(180,120,20,0.08)] sm:p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-[0.16em] text-amber-700">Rekap Bulanan</p>
                    <h2 class="mt-2 text-lg font-extrabold text-slate-900 sm:text-xl">Preview Rekap {{ $pendingMonthlyRecapMonthLabel }} Siap Dicek</h2>
                    <p class="mt-2 text-sm leading-6 text-slate-600">
                        Silakan buka preview rekap bulanan untuk memeriksa hasil rekapan presensi. Jika data sudah sesuai, lakukan konfirmasi dari halaman preview tersebut.
                        @if($pendingMonthlyRecapCanConfirm && $pendingMonthlyRecapDeadline)
                            Konfirmasi tersedia sampai {{ $pendingMonthlyRecapDeadline->translatedFormat('d F Y H:i') }}.
                        @endif
                    </p>
                </div>
                <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                    <a href="{{ route('pegawai.laporan.rekap.preview', $pendingMonthlyRecap) }}" class="btn-main">Buka Preview Rekap</a>
                </div>
            </div>
        </div>
    @endif

    <div class="dashboard-kpis">
        <div class="dashboard-kpi">
            <div class="dashboard-kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></div>
            <div class="dashboard-kpi-value text-[1.3rem]">{{ $shiftToday?->shift?->nama_shift ?? '-' }}</div>
            <div class="dashboard-kpi-label">Shift Hari Ini</div>
            <div class="dashboard-kpi-note">{{ $shiftToday?->shift?->jam_masuk ?? '-' }} - {{ $shiftToday?->shift?->jam_keluar ?? '-' }}</div>
        </div>
        <div class="dashboard-kpi">
            <div class="dashboard-kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg></div>
            <div class="dashboard-kpi-value text-[1.3rem]">{{ $presensiHariIni?->status_label ?? 'Belum Presensi' }}</div>
            <div class="dashboard-kpi-label">Status Hari Ini</div>
            <div class="dashboard-kpi-note">Masuk {{ $presensiHariIni?->jam_masuk ?? '-' }} | Keluar {{ $presensiHariIni?->jam_keluar ?? '-' }}</div>
        </div>
        <div class="dashboard-kpi">
            <div class="dashboard-kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 8v4l2.5 2.5"/><circle cx="12" cy="12" r="9"/></svg></div>
            <div class="dashboard-kpi-value">{{ $pending }}</div>
            <div class="dashboard-kpi-label">Menunggu Validasi</div>
        </div>
        <div class="dashboard-kpi">
            <div class="dashboard-kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1v22"/><path d="M17 5H9a4 4 0 0 0 0 8h6a4 4 0 0 1 0 8H7"/></svg></div>
            <div class="dashboard-kpi-value text-[1.3rem]">{{ $izinAktif ? ucfirst($izinAktif->jenis) : '-' }}</div>
            <div class="dashboard-kpi-label">Izin Aktif</div>
            <div class="dashboard-kpi-note">{{ $izinAktif ? \Carbon\Carbon::parse($izinAktif->tanggal_mulai)->format('d-m-Y').' s/d '.\Carbon\Carbon::parse($izinAktif->tanggal_selesai)->format('d-m-Y') : 'Tidak ada izin aktif hari ini.' }}</div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="panel dashboard-section-card">
            <div class="dashboard-card-head">
                <div>
                    <h2>Riwayat Presensi Terbaru</h2>
                    <p>Ringkasan absen terbaru agar perubahan status lebih cepat terlihat, termasuk saat dibuka dari layar ponsel.</p>
                </div>
                <a href="{{ route('pegawai.presensi.riwayat') }}" class="dashboard-card-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M5 12h14"/>
                        <path d="m12 5 7 7-7 7"/>
                    </svg>
                    Lihat semua
                </a>
            </div>
            <div class="dashboard-history-container">
                <div class="hidden sm:block">
                    <div class="table-wrap">
                        <table class="app-table min-w-full">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Mode</th>
                                    <th>Shift</th>
                                    <th>Waktu</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($riwayatTerbaru as $item)
                                    <tr>
                                        <td>{{ \Carbon\Carbon::parse($item->tanggal)->format('d-m-Y') }}</td>
                                        <td>{{ $item->mode_label }}</td>
                                        <td>{{ $item->shift?->nama_shift ?? '-' }}</td>
                                        <td>{{ $item->waktu_presensi ?? '-' }}</td>
                                        <td><span class="rounded-full bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-700">{{ $item->status_label }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-slate-500">Belum ada data presensi.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="block sm:hidden">
                    <div class="space-y-3">
                        @forelse ($riwayatTerbaru as $item)
                            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                                <div class="mb-3 flex items-start justify-between gap-2">
                                    <div>
                                        <p class="text-sm font-bold text-slate-900">{{ \Carbon\Carbon::parse($item->tanggal)->translatedFormat('d F Y') }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $item->shift?->nama_shift ?? '-' }}</p>
                                    </div>
                                    <span class="whitespace-nowrap rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{{ $item->status_label }}</span>
                                </div>
                                <div class="space-y-2">
                                    <div class="flex justify-between text-sm">
                                        <span class="text-slate-600">Mode:</span>
                                        <span class="font-semibold text-slate-900">{{ $item->mode_label }}</span>
                                    </div>
                                    <div class="flex justify-between text-sm">
                                        <span class="text-slate-600">Waktu Presensi:</span>
                                        <span class="font-semibold text-slate-900">{{ $item->waktu_presensi ?? '-' }}</span>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 py-8 text-center text-sm text-slate-500">
                                Belum ada data presensi.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <div class="panel dashboard-section-card">
            <div class="dashboard-card-head">
                <div>
                    <h2>Aktivitas Terbaru</h2>
                    <p>Daftar aktivitas pribadi dengan label waktu yang konsisten supaya lebih mudah dipindai di desktop maupun mobile.</p>
                </div>
            </div>
            <div class="dashboard-feed">
                @forelse($personalLogs as $log)
                    @php
                        $activityText = strtolower($log->aktivitas ?? '');
                        $isLogin = str_contains($activityText, 'login');
                        $isPresensi = str_contains($activityText, 'presensi') || str_contains($activityText, 'absen');
                        $iconClass = $isLogin
                            ? 'dashboard-feed-icon--login'
                            : ($isPresensi
                                ? 'dashboard-feed-icon--presensi'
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
                            @elseif ($isPresensi)
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="9"/>
                                    <path d="M12 7v5l3 3"/>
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
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                <div>
                                    <p class="font-semibold text-slate-900">{{ $log->aktivitas }}</p>
                                </div>
                                <span class="whitespace-nowrap rounded-full bg-[#e8f0ff] px-3 py-1 text-[11px] font-semibold text-[#153b7a]">
                                    {{ $log->created_at->format('d-m-Y H:i') }}
                                </span>
                            </div>
                            <p class="mt-2 text-sm leading-6 text-slate-500">{{ $log->keterangan ?: 'Tidak ada keterangan tambahan.' }}</p>
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-[#cbdcf6] bg-[#f6f9ff] px-4 py-8 text-center text-sm text-slate-500">
                        Belum ada aktivitas terbaru.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
