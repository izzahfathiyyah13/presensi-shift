@extends('layouts.app')

@section('title', 'Preview Rekap Bulanan')
@section('header_note', 'Preview rekap presensi bulanan sebelum dikonfirmasi oleh pegawai.')

@section('content')
@php
    $monthlyStatus = $monthlyRecap?->status ?? 'pending';
    $periodLabel = \Carbon\Carbon::parse($start)->translatedFormat('F Y');
    $needsReviewTotal = ($summary['menunggu'] ?? 0) + ($summary['ditolak'] ?? 0);

    $statusBannerClass = match ($monthlyStatus) {
        'disetujui' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'ditolak' => 'border-rose-200 bg-rose-50 text-rose-800',
        default => 'border-amber-200 bg-amber-50 text-amber-800',
    };

    $statusBadgeClass = match ($monthlyStatus) {
        'disetujui' => 'bg-emerald-100 text-emerald-700',
        'ditolak' => 'bg-rose-100 text-rose-700',
        default => 'bg-amber-100 text-amber-700',
    };
    
    // Extract month and year from start date
    $previewMonth = (int) \Carbon\Carbon::parse($start)->format('m');
    $previewYear = (int) \Carbon\Carbon::parse($start)->format('Y');
@endphp

<style>
    .preview-page {
        display: grid;
        gap: 20px;
    }
    .preview-card {
        border: 1px solid #dbe4f0;
        border-radius: 24px;
        background: #ffffff;
        box-shadow: 0 14px 34px rgba(15, 23, 42, 0.05);
        overflow: hidden;
    }
    .preview-banner {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 20px;
        padding: 22px 24px;
    }
    .preview-title {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
    }
    .preview-subtitle {
        margin-top: 8px;
        font-size: 14px;
        line-height: 1.7;
    }
    .preview-meta {
        margin-top: 10px;
        font-size: 13px;
        font-weight: 600;
        opacity: 0.9;
    }
    .preview-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 999px;
        padding: 8px 14px;
        font-size: 12px;
        font-weight: 800;
        white-space: nowrap;
    }
    .preview-grid {
        display: grid;
        gap: 14px;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        padding: 0 24px 24px;
    }
    .preview-stat {
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 16px;
        background: #fff;
    }
    .preview-stat-label {
        font-size: 12px;
        font-weight: 700;
        color: #64748b;
    }
    .preview-stat-value {
        margin-top: 8px;
        font-size: 28px;
        line-height: 1;
        font-weight: 800;
        color: #0f172a;
    }
    .preview-section {
        padding: 24px;
        border-top: 1px solid #e2e8f0;
    }
    .preview-section-title {
        font-size: 18px;
        font-weight: 800;
        color: #0f172a;
    }
    .preview-section-note {
        margin-top: 8px;
        font-size: 14px;
        line-height: 1.7;
        color: #475569;
    }
    .preview-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 18px;
    }
    .preview-actions .btn-main,
    .preview-actions .btn-soft {
        min-width: 220px;
        text-align: center;
    }
    .preview-check {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        margin-top: 18px;
        font-size: 14px;
        line-height: 1.7;
        color: #334155;
    }
    .preview-check input {
        margin-top: 3px;
    }
    .preview-info-box {
        margin-top: 16px;
        border-radius: 18px;
        padding: 16px 18px;
        background: #f8fafc;
        color: #475569;
        font-size: 14px;
        line-height: 1.7;
    }
    .preview-table-wrap {
        overflow-x: auto;
    }
    .preview-table {
        width: 100%;
        min-width: 880px;
    }
    .preview-table td,
    .preview-table th {
        white-space: nowrap;
    }
    .preview-table td:nth-child(2),
    .preview-table td:last-child {
        white-space: normal;
    }
    .preview-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border-radius: 999px;
        padding: 7px 12px;
        font-size: 12px;
        font-weight: 700;
    }
    .preview-status-dot {
        width: 8px;
        height: 8px;
        border-radius: 999px;
        background: currentColor;
        flex-shrink: 0;
    }
    .preview-time-badge {
        display: inline-flex;
        align-items: center;
        border-radius: 10px;
        padding: 4px 8px;
        font-size: 13px;
        font-weight: 700;
    }
    body.theme-dark .preview-card {
        border-color: #243550;
        background: var(--app-card);
        box-shadow: 0 16px 34px rgba(0, 0, 0, 0.22);
    }
    body.theme-dark .preview-title,
    body.theme-dark .preview-section-title,
    body.theme-dark .preview-stat-value {
        color: #edf4ff;
    }
    body.theme-dark .preview-subtitle,
    body.theme-dark .preview-meta,
    body.theme-dark .preview-section-note,
    body.theme-dark .preview-check,
    body.theme-dark .preview-info-box,
    body.theme-dark .preview-stat-label {
        color: #a8b8cf;
    }
    body.theme-dark .preview-section,
    body.theme-dark .preview-stat {
        border-color: #243550;
    }
    body.theme-dark .preview-stat,
    body.theme-dark .preview-info-box {
        background: #16243b;
    }
    @media (max-width: 1200px) {
        .preview-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 768px) {
        .preview-banner {
            flex-direction: column;
        }
        .preview-grid {
            grid-template-columns: minmax(0, 1fr);
        }
        .preview-actions .btn-main,
        .preview-actions .btn-soft {
            width: 100%;
            min-width: 0;
        }
    }
</style>

<div class="preview-page">
    @if(session('success'))
        <div class="app-alert success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="app-alert error">{{ session('error') }}</div>
    @endif

    @if($errors->any())
        <div class="app-alert error">{{ $errors->first() }}</div>
    @endif

    <div class="preview-card {{ $statusBannerClass }}">
        <div class="preview-banner">
            <div>
                <p class="preview-title">Preview Rekap Presensi {{ $periodLabel }}</p>
                <p class="preview-subtitle">{{ $monthlyPrintMessage }}</p>
                <p class="preview-meta">
                    @if($confirmationDeadline)
                        Batas konfirmasi: {{ $confirmationDeadline->translatedFormat('d F Y H:i') }}
                    @else
                        Periode rekap: {{ \Carbon\Carbon::parse($start)->translatedFormat('d M Y') }} - {{ \Carbon\Carbon::parse($end)->translatedFormat('d M Y') }}
                    @endif
                </p>
            </div>
            @if($monthlyRecap)
                <span class="preview-badge {{ $statusBadgeClass }}">{{ $monthlyRecap->status_label }}</span>
            @endif
        </div>

        <div class="preview-grid">
            <div class="preview-stat border-emerald-100 bg-emerald-50/80">
                <p class="preview-stat-label">Total Hadir</p>
                <p class="preview-stat-value text-emerald-700">{{ $summary['hadir'] }}</p>
            </div>
            <div class="preview-stat border-blue-100 bg-blue-50/80">
                <p class="preview-stat-label">Izin</p>
                <p class="preview-stat-value text-blue-700">{{ $summary['izin'] }}</p>
            </div>
            <div class="preview-stat border-rose-100 bg-rose-50/80">
                <p class="preview-stat-label">Tidak Absen</p>
                <p class="preview-stat-value text-rose-700">{{ $summary['alpa'] ?? $summary['alfa'] ?? 0 }}</p>
            </div>
            <div class="preview-stat border-amber-100 bg-amber-50/80">
                <p class="preview-stat-label">Perlu Tinjau</p>
                <p class="preview-stat-value text-amber-700">{{ $needsReviewTotal }}</p>
            </div>
            <div class="preview-stat border-slate-200 bg-slate-50">
                <p class="preview-stat-label">Capaian</p>
                <p class="preview-stat-value text-slate-800">{{ number_format($attendanceRate, 2) }}%</p>
            </div>
        </div>
    </div>

    <div class="preview-card">
        <div class="preview-section">
            <h3 class="preview-section-title">Konfirmasi Rekap Bulanan</h3>
            <p class="preview-section-note">
                Silakan periksa seluruh data presensi bulan {{ $monthlyRecapMonthLabel }} pada tabel di bawah. Jika sudah sesuai, pegawai dapat melakukan konfirmasi dan setelah itu laporan rekap bulan ini bisa dicetak.
            </p>

            <div class="preview-info-box">
                Jika terdapat ketidaksesuaian pada hasil rekap, pegawai tidak perlu menolak melalui sistem. Silakan langsung menghubungi bagian kepegawaian secara verbal untuk dilakukan perbaikan, lalu kembali ke halaman ini untuk konfirmasi setelah data diperbarui.
            </div>

            @if($canConfirmMonthlyReport && $monthlyRecap)
                <label class="preview-check">
                    <input type="checkbox" id="monthlyRecapConfirm">
                    <span>Saya menyatakan bahwa rekapitulasi kehadiran bulan {{ $monthlyRecapMonthLabel }} telah sesuai dengan data presensi saya.</span>
                </label>
            @endif

            <div class="preview-actions">
                <a href="{{ route('pegawai.laporan.index', ['month' => $previewMonth, 'year' => $previewYear]) }}" class="btn-soft">Kembali ke Laporan</a>

                @if($canConfirmMonthlyReport && $monthlyRecap)
                    <form method="POST" action="{{ route('pegawai.laporan.rekap.approve', $monthlyRecap) }}">
                        @csrf
                        @method('PUT')
                        <button type="submit" id="approveMonthlyRecapButton" class="btn-main" disabled>Konfirmasi Rekap Bulanan</button>
                    </form>
                @elseif($canPrintMonthlyReport)
                    <a href="{{ route('pegawai.laporan.export.pdf', ['month' => $previewMonth, 'year' => $previewYear, 'status' => 'semua']) }}" target="_blank" class="btn-main">Cetak Laporan Bulanan</a>
                @elseif($windowExpired)
                    <span class="btn-soft cursor-not-allowed opacity-60">Konfirmasi Sudah Ditutup</span>
                @else
                    <span class="btn-soft cursor-not-allowed opacity-60">Menunggu Tindak Lanjut</span>
                @endif
            </div>
        </div>
    </div>

    <div class="preview-card">
        <div class="preview-section">
            <h3 class="preview-section-title">Detail Rekap Harian</h3>
            <p class="preview-section-note">Gunakan daftar ini untuk meninjau status, jam masuk, jam pulang, shift, dan keterangan selama satu bulan penuh.</p>
        </div>

        <div class="preview-table-wrap">
            <table class="app-table preview-table">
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
                                    <span class="preview-time-badge {{ $masukClass }}">{{ $item['jam_masuk'] }}</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td>
                                @if(($item['jam_keluar'] ?? null) && $item['jam_keluar'] !== '-')
                                    <span class="preview-time-badge {{ $keluarClass }}">{{ $item['jam_keluar'] }}</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td>
                                <span class="preview-status-pill {{ $statusPillClass }}">
                                    <span class="preview-status-dot"></span>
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

<script>
    (() => {
        const checkbox = document.getElementById('monthlyRecapConfirm');
        const button = document.getElementById('approveMonthlyRecapButton');

        if (!checkbox || !button) {
            return;
        }

        const syncButtonState = () => {
            button.disabled = !checkbox.checked;
            button.classList.toggle('opacity-60', !checkbox.checked);
            button.classList.toggle('cursor-not-allowed', !checkbox.checked);
        };

        checkbox.addEventListener('change', syncButtonState);
        syncButtonState();
    })();
</script>
@endsection
