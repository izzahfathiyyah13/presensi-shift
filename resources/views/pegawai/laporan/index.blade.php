@extends('layouts.app')

@section('title', 'Laporan Presensi')
@section('header_note', 'Ringkasan presensi pribadi berdasarkan periode yang dipilih.')

@section('content')
@php
    $statusOptions = [
        'semua' => 'Semua Status',
        'hadir' => 'Hadir',
        'izin' => 'Izin',
        'alpa' => 'Tidak Absen',
        'menunggu' => 'Menunggu',
        'ditolak' => 'Ditolak',
    ];

    $monthlyStatus = $monthlyRecap?->status ?? 'pending';
    $monthlyBannerClass = match ($monthlyStatus) {
        'disetujui' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'ditolak' => 'border-rose-200 bg-rose-50 text-rose-800',
        default => 'border-amber-200 bg-amber-50 text-amber-800',
    };
    $monthlyBadgeClass = match ($monthlyStatus) {
        'disetujui' => 'bg-emerald-100 text-emerald-700',
        'ditolak' => 'bg-rose-100 text-rose-700',
        default => 'bg-amber-100 text-amber-700',
    };

    $periodLabel = \Carbon\Carbon::parse($start)->isSameMonth(\Carbon\Carbon::parse($end))
        ? \Carbon\Carbon::parse($start)->translatedFormat('F Y')
        : \Carbon\Carbon::parse($start)->translatedFormat('d M Y') . ' - ' . \Carbon\Carbon::parse($end)->translatedFormat('d M Y');

    $needsReviewTotal = ($summary['menunggu'] ?? 0) + ($summary['ditolak'] ?? 0);
    
    // Extract current month and year from start date
    $currentMonth = (int) \Carbon\Carbon::parse($start)->format('m');
    $currentYear = (int) \Carbon\Carbon::parse($start)->format('Y');
    
    // Generate year options (current year - 2 to current year + 1)
    $currentYearValue = now()->year;
    $yearOptions = collect(range($currentYearValue - 2, $currentYearValue + 1))->reverse();
@endphp

<style>
    .pegawai-report-page {
        display: grid;
        gap: 20px;
    }
    .pegawai-report-card {
        border: 1px solid #dbe4f0;
        border-radius: 24px;
        background: #ffffff;
        box-shadow: 0 14px 34px rgba(15, 23, 42, 0.05);
        overflow: hidden;
    }
    .pegawai-report-banner {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 16px;
        padding: 18px 20px;
    }
    .pegawai-report-banner-icon {
        width: 40px;
        height: 40px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        background: rgba(255, 255, 255, 0.72);
        border: 1px solid rgba(148, 163, 184, 0.2);
    }
    .pegawai-report-banner-title {
        font-size: 15px;
        font-weight: 800;
        color: #0f172a;
    }
    .pegawai-report-banner-note {
        margin-top: 4px;
        font-size: 14px;
        line-height: 1.65;
    }
    .pegawai-report-banner-meta {
        margin-top: 6px;
        font-size: 13px;
        font-weight: 600;
        opacity: 0.9;
    }
    .pegawai-report-filter {
        display: grid;
        gap: 14px;
        grid-template-columns: 0.8fr 0.8fr 1fr auto auto auto;
        padding: 20px;
        align-items: end;
    }
    .pegawai-report-head {
        padding: 22px 24px 16px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 16px;
    }
    .pegawai-report-title {
        font-size: 18px;
        font-weight: 800;
        color: #0f172a;
    }
    .pegawai-report-subtitle {
        margin-top: 6px;
        font-size: 14px;
        line-height: 1.65;
        color: #64748b;
    }
    .pegawai-report-chip {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 999px;
        padding: 8px 14px;
        font-size: 12px;
        font-weight: 800;
        white-space: nowrap;
    }
    .pegawai-report-table-wrap {
        overflow-x: auto;
    }
    .pegawai-report-table {
        width: 100%;
        min-width: 880px;
    }
    .pegawai-report-table td,
    .pegawai-report-table th {
        white-space: nowrap;
    }
    .pegawai-report-table td:nth-child(2),
    .pegawai-report-table td:last-child {
        white-space: normal;
    }
    .pegawai-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border-radius: 999px;
        padding: 7px 12px;
        font-size: 12px;
        font-weight: 700;
    }
    .pegawai-status-dot {
        width: 8px;
        height: 8px;
        border-radius: 999px;
        background: currentColor;
        flex-shrink: 0;
    }
    .pegawai-time-badge {
        display: inline-flex;
        align-items: center;
        border-radius: 10px;
        padding: 4px 8px;
        font-size: 13px;
        font-weight: 700;
    }
    .pegawai-report-summary {
        display: grid;
        grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr) auto;
        border-top: 1px solid #e2e8f0;
        background: linear-gradient(180deg, #fbfdff 0%, #f4f8ff 100%);
    }
    .pegawai-report-summary-block {
        padding: 18px 20px;
    }
    .pegawai-report-summary-block + .pegawai-report-summary-block {
        border-left: 1px solid #e2e8f0;
    }
    .pegawai-report-summary-text {
        font-size: 14px;
        line-height: 1.7;
        color: #334155;
    }
    .pegawai-report-summary-text strong {
        color: #0f172a;
    }
    .pegawai-report-stat-grid {
        display: grid;
        gap: 12px;
        grid-template-columns: repeat(5, minmax(0, 1fr));
    }
    .pegawai-report-stat-card {
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 14px 16px;
        background: #fff;
    }
    .pegawai-report-stat-label {
        font-size: 12px;
        font-weight: 700;
        color: #64748b;
    }
    .pegawai-report-stat-value {
        margin-top: 8px;
        font-size: 28px;
        line-height: 1;
        font-weight: 800;
    }
    .pegawai-report-actions {
        display: flex;
        flex-direction: column;
        gap: 10px;
        min-width: 280px;
    }
    .pegawai-report-actions .btn-main,
    .pegawai-report-actions .btn-soft {
        width: 100%;
        text-align: center;
    }
    .pegawai-report-check {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        font-size: 14px;
        line-height: 1.6;
        color: #334155;
    }
    .pegawai-report-check input {
        margin-top: 3px;
    }
    .pegawai-report-reject {
        padding: 16px 20px 20px;
        border-top: 1px solid #e2e8f0;
        background: #fff;
    }
    body.theme-dark .pegawai-report-card {
        border-color: #243550;
        background: var(--app-card);
        box-shadow: 0 16px 34px rgba(0, 0, 0, 0.22);
    }
    body.theme-dark .pegawai-report-banner-icon {
        background: rgba(255, 255, 255, 0.06);
        border-color: rgba(148, 163, 184, 0.18);
    }
    body.theme-dark .pegawai-report-banner-title,
    body.theme-dark .pegawai-report-title,
    body.theme-dark .pegawai-report-summary-text strong {
        color: #edf4ff;
    }
    body.theme-dark .pegawai-report-subtitle,
    body.theme-dark .pegawai-report-summary-text,
    body.theme-dark .pegawai-report-check,
    body.theme-dark .pegawai-report-stat-label,
    body.theme-dark .pegawai-report-banner-note,
    body.theme-dark .pegawai-report-banner-meta {
        color: #a8b8cf;
    }
    body.theme-dark .pegawai-report-head,
    body.theme-dark .pegawai-report-summary,
    body.theme-dark .pegawai-report-reject,
    body.theme-dark .pegawai-report-summary-block + .pegawai-report-summary-block,
    body.theme-dark .pegawai-report-filter {
        border-color: #243550;
    }
    body.theme-dark .pegawai-report-summary,
    body.theme-dark .pegawai-report-reject {
        background: linear-gradient(180deg, #132138 0%, #101a2d 100%);
    }
    body.theme-dark .pegawai-report-stat-card {
        border-color: #2a3d59;
        background: #16243b;
    }
    body.theme-dark .pegawai-time-badge,
    body.theme-dark .pegawai-status-pill {
        box-shadow: inset 0 1px 0 rgba(255,255,255,.03);
    }
    @media (max-width: 1280px) {
        .pegawai-report-filter {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .pegawai-report-summary {
            grid-template-columns: 1fr;
        }
        .pegawai-report-stat-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .pegawai-report-summary-block + .pegawai-report-summary-block {
            border-left: 0;
            border-top: 1px solid #e2e8f0;
        }
        .pegawai-report-actions {
            min-width: 0;
        }
    }
    @media (max-width: 768px) {
        .pegawai-report-banner,
        .pegawai-report-head {
            flex-direction: column;
        }
        .pegawai-report-filter {
            grid-template-columns: minmax(0, 1fr);
        }
        .pegawai-report-stat-grid {
            grid-template-columns: minmax(0, 1fr);
        }
    }
</style>

<div class="pegawai-report-page">
    @if(session('success'))
        <div class="app-alert success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="app-alert error">{{ session('error') }}</div>
    @endif

    @if($errors->any())
        <div class="app-alert error">{{ $errors->first() }}</div>
    @endif

    <div class="pegawai-report-card {{ $monthlyBannerClass }}">
        <div class="pegawai-report-banner">
            <div class="flex items-start gap-4">
                <span class="pegawai-report-banner-icon">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="9"></circle>
                        <path d="M12 8h.01"></path>
                        <path d="M11 12h1v4h1"></path>
                    </svg>
                </span>
                <div>
                    <p class="pegawai-report-banner-title">
                        @if($monthlyStatus === 'disetujui')
                            Rekap Bulanan Sudah Disetujui
                        @elseif($monthlyStatus === 'ditolak')
                            Rekap Bulanan Ditolak
                        @else
                            Peringatan: Status Belum Konfirmasi
                        @endif
                    </p>
                    <p class="pegawai-report-banner-note">{{ $monthlyPrintMessage }}</p>
                    <p class="pegawai-report-banner-meta">{{ now()->translatedFormat('Y-m-d H:i:s') }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="pegawai-report-card">
        <div class="pegawai-report-summary-block">
            <div class="pegawai-report-stat-grid">
                <div class="pegawai-report-stat-card border-emerald-100 bg-emerald-50/80">
                    <p class="pegawai-report-stat-label">Total Hadir</p>
                    <p class="pegawai-report-stat-value text-emerald-700">{{ $summary['hadir'] }}</p>
                </div>
                <div class="pegawai-report-stat-card border-blue-100 bg-blue-50/80">
                    <p class="pegawai-report-stat-label">Izin</p>
                    <p class="pegawai-report-stat-value text-blue-700">{{ $summary['izin'] }}</p>
                </div>
                <div class="pegawai-report-stat-card border-rose-100 bg-rose-50/80">
                    <p class="pegawai-report-stat-label">Tidak Absen</p>
                    <p class="pegawai-report-stat-value text-rose-700">{{ $summary['alpa'] ?? $summary['alfa'] ?? 0 }}</p>
                </div>
                <div class="pegawai-report-stat-card border-amber-100 bg-amber-50/80">
                    <p class="pegawai-report-stat-label">Perlu Tinjau</p>
                    <p class="pegawai-report-stat-value text-amber-700">{{ $needsReviewTotal }}</p>
                </div>
                <div class="pegawai-report-stat-card border-slate-200 bg-slate-50">
                    <p class="pegawai-report-stat-label">Capaian</p>
                    <p class="pegawai-report-stat-value text-slate-800">{{ number_format($attendanceRate, 2) }}%</p>
                </div>
            </div>
        </div>

        <form method="GET" class="pegawai-report-filter border-t border-slate-200">
            <div>
                <label class="app-label">Bulan</label>
                <select name="month" class="app-select" required>
                    <option value="1" {{ $currentMonth === 1 ? 'selected' : '' }}>Januari</option>
                    <option value="2" {{ $currentMonth === 2 ? 'selected' : '' }}>Februari</option>
                    <option value="3" {{ $currentMonth === 3 ? 'selected' : '' }}>Maret</option>
                    <option value="4" {{ $currentMonth === 4 ? 'selected' : '' }}>April</option>
                    <option value="5" {{ $currentMonth === 5 ? 'selected' : '' }}>Mei</option>
                    <option value="6" {{ $currentMonth === 6 ? 'selected' : '' }}>Juni</option>
                    <option value="7" {{ $currentMonth === 7 ? 'selected' : '' }}>Juli</option>
                    <option value="8" {{ $currentMonth === 8 ? 'selected' : '' }}>Agustus</option>
                    <option value="9" {{ $currentMonth === 9 ? 'selected' : '' }}>September</option>
                    <option value="10" {{ $currentMonth === 10 ? 'selected' : '' }}>Oktober</option>
                    <option value="11" {{ $currentMonth === 11 ? 'selected' : '' }}>November</option>
                    <option value="12" {{ $currentMonth === 12 ? 'selected' : '' }}>Desember</option>
                </select>
            </div>
            <div>
                <label class="app-label">Tahun</label>
                <select name="year" class="app-select" required>
                    @foreach($yearOptions as $year)
                        <option value="{{ $year }}" {{ $currentYear === $year ? 'selected' : '' }}>{{ $year }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="app-label">Status</label>
                <select name="status" class="app-select">
                    @foreach($statusOptions as $value => $label)
                        <option value="{{ $value }}" {{ $status === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn-main w-full">Tampilkan</button>
            <a href="{{ route('pegawai.laporan.index') }}" class="btn-soft w-full text-center">Reset</a>
            @if($canPrintMonthlyReport)
                <a href="{{ route('pegawai.laporan.export.pdf', ['month' => $currentMonth, 'year' => $currentYear, 'status' => 'semua']) }}" target="_blank" class="btn-main w-full">Cetak Laporan</a>
            @else
                <span class="btn-soft w-full cursor-not-allowed text-center opacity-60">Preview Bulanan di Dashboard</span>
            @endif
        </form>
    </div>

    <div class="pegawai-report-card" id="verifikasi-rekap">
        <div class="pegawai-report-head">
            <div>
                <h3 class="pegawai-report-title">Tabel Log Harian - {{ $periodLabel }}</h3>
                <p class="pegawai-report-subtitle">Ringkasan jam masuk, jam pulang, status harian, dan catatan pada periode aktif.</p>
            </div>
            @if($monthlyRecap)
                <span class="pegawai-report-chip {{ $monthlyBadgeClass }}">{{ $monthlyRecap->status_label }}</span>
            @endif
        </div>

        <div class="pegawai-report-table-wrap">
            <table class="app-table pegawai-report-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Jam Masuk</th>
                        <th>Jam Pulang</th>
                        <th>Status</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $index => $item)
                        @php
                            $statusPillClass = 'bg-slate-100 text-slate-700';
                            $masukClass = 'bg-slate-100 text-slate-600';
                            $keluarClass = 'bg-slate-100 text-slate-600';

                            if ($item['status'] === 'hadir') {
                                $statusPillClass = 'bg-emerald-100 text-emerald-700';
                                $masukClass = 'bg-emerald-50 text-emerald-700';
                                $keluarClass = 'bg-emerald-50 text-emerald-700';
                            }

                            if ($item['status'] === 'izin') {
                                $statusPillClass = 'bg-blue-100 text-blue-700';
                                $masukClass = 'bg-blue-50 text-blue-700';
                                $keluarClass = 'bg-blue-50 text-blue-700';
                            }

                            if ($item['status'] === 'menunggu') {
                                $statusPillClass = 'bg-amber-100 text-amber-700';
                                $masukClass = 'bg-amber-50 text-amber-700';
                                $keluarClass = 'bg-amber-50 text-amber-700';
                            }

                            if ($item['status'] === 'ditolak' || $item['status'] === 'alpa') {
                                $statusPillClass = 'bg-rose-100 text-rose-700';
                                $masukClass = 'bg-rose-50 text-rose-700';
                                $keluarClass = 'bg-rose-50 text-rose-700';
                            }
                        @endphp
                        <tr>
                            <td>{{ $rows->firstItem() + $index }}</td>
                            <td class="font-semibold text-slate-900">{{ \Carbon\Carbon::parse($item['tanggal'])->translatedFormat('j M Y') }}</td>
                            <td>
                                @if(($item['jam_masuk'] ?? null) && $item['jam_masuk'] !== '-')
                                    <span class="pegawai-time-badge {{ $masukClass }}">{{ $item['jam_masuk'] }}</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td>
                                @if(($item['jam_keluar'] ?? null) && $item['jam_keluar'] !== '-')
                                    <span class="pegawai-time-badge {{ $keluarClass }}">{{ $item['jam_keluar'] }}</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td>
                                <span class="pegawai-status-pill {{ $statusPillClass }}">
                                    <span class="pegawai-status-dot"></span>
                                    {{ $item['status_label'] }}
                                </span>
                            </td>
                            <td class="text-sm leading-6 text-slate-600">
                                <span class="font-semibold text-slate-700">{{ $item['shift_nama'] ?? '-' }}</span>
                                @if(($item['keterangan'] ?? '-') !== '-')
                                    <span class="block mt-1">{{ $item['keterangan'] }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-500">Tidak ada data rekap pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <x-table-pagination :paginator="$rows" />
        </div>

    </div>
</div>

@endsection
