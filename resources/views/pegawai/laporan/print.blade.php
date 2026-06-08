<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Laporan Presensi Pegawai</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            margin: 24px;
            color: #1f2937;
            font-size: 12px;
            line-height: 1.45;
        }
        .print-actions {
            margin-bottom: 14px;
        }
        .print-actions button {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 8px 12px;
            cursor: pointer;
            border-radius: 6px;
        }
        .document-header {
            display: table;
            width: 100%;
            border-bottom: 1px solid #111827;
            padding-bottom: 10px;
            margin-bottom: 18px;
            position: relative;
        }
        .document-header::after {
            content: '';
            position: absolute;
            left: 0;
            right: 0;
            bottom: -4px;
            border-bottom: 3px solid #111827;
        }
        .document-header__logo,
        .document-header__content {
            display: table-cell;
            vertical-align: middle;
        }
        .document-header__logo {
            width: 112px;
            text-align: center;
        }
        .document-logo {
            width: 76px;
            height: 76px;
            object-fit: contain;
        }
        .document-logo--city {
            width: 92px;
            height: 92px;
        }
        .document-logo--kominfo {
            width: 62px;
            height: 62px;
        }
        .document-header__content {
            text-align: center;
        }
        .document-office {
            margin: 0;
            font-size: 18px;
            font-weight: 500;
            color: #111827;
            text-transform: uppercase;
        }
        .document-unit {
            margin: 2px 0 0;
            font-size: 31px;
            font-weight: 700;
            color: #111827;
            text-transform: uppercase;
            line-height: 1.05;
        }
        .document-address {
            margin: 6px 0 0;
            color: #111827;
            font-size: 11px;
            line-height: 1.35;
        }
        .document-title {
            margin: 0 0 4px;
            font-size: 22px;
            font-weight: 800;
            color: #0f172a;
        }
        .document-subtitle {
            margin: 0;
            color: #475569;
            font-size: 12px;
        }
        .document-heading {
            margin-bottom: 16px;
            text-align: center;
        }
        .meta-table,
        .summary-table,
        .report-table {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-table {
            margin-bottom: 14px;
        }
        .meta-table td {
            padding: 4px 0;
            vertical-align: top;
        }
        .meta-label {
            width: 120px;
            color: #475569;
            font-weight: 700;
        }
        .section-title {
            margin: 18px 0 8px;
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
        }
        .summary-table {
            margin-bottom: 16px;
        }
        .summary-table th,
        .summary-table td,
        .report-table th,
        .report-table td {
            border: 1px solid #cbd5e1;
            padding: 8px 10px;
            text-align: left;
        }
        .summary-table th,
        .report-table th {
            background: #eff6ff;
            color: #1e3a8a;
            font-weight: 700;
        }
        .summary-table td {
            font-weight: 700;
            color: #0f172a;
        }
        .report-table tbody tr:nth-child(even) {
            background: #f8fafc;
        }
        .report-table .text-center {
            text-align: center;
        }
        .report-table .text-strong {
            font-weight: 700;
            color: #0f172a;
        }
        .footer-note {
            margin-top: 14px;
            font-size: 11px;
            color: #64748b;
        }
        @media print {
            .print-actions { display: none; }
            body { margin: 0; }
            .document-office {
                font-size: 14px;
            }
            .document-unit {
                font-size: 22px;
            }
            .document-address,
            .document-subtitle,
            .meta-table,
            .footer-note {
                font-size: 10px;
            }
        }
    </style>
</head>
<body onload="window.print()">
@php
    $statusMap = [
        'semua' => 'Semua Status',
        'hadir' => 'Hadir',
        'izin' => 'Izin',
        'alpa' => 'Tidak Absen',
        'alfa' => 'Tidak Absen',
        'menunggu' => 'Menunggu',
        'ditolak' => 'Ditolak',
    ];

    $summaryAlpaGabungan = ($summary['alpa'] ?? $summary['alfa'] ?? 0) + ($summary['ditolak'] ?? 0);
    $hadirLengkap = collect($rekapItems ?? [])->filter(function ($item) {
        return ($item['status'] ?? null) === 'hadir'
            && !empty($item['jam_masuk'])
            && !empty($item['jam_keluar']);
    })->count();
    $hadirMasukSaja = collect($rekapItems ?? [])->filter(function ($item) {
        return ($item['status'] ?? null) === 'hadir'
            && !empty($item['jam_masuk'])
            && empty($item['jam_keluar']);
    })->count();
    $hadirKeluarSaja = collect($rekapItems ?? [])->filter(function ($item) {
        return ($item['status'] ?? null) === 'hadir'
            && empty($item['jam_masuk'])
            && !empty($item['jam_keluar']);
    })->count();
    $effectiveUnitName = trim((string) (auth()->user()?->unitKerja?->nama_unit ?? ''));
    $normalizedUnitName = \Illuminate\Support\Str::lower($effectiveUnitName);
    $isKominfoHeader = $effectiveUnitName !== ''
        && \Illuminate\Support\Str::contains($normalizedUnitName, 'komunikasi')
        && \Illuminate\Support\Str::contains($normalizedUnitName, 'informatika');
    $headerOfficeName = 'Pemerintah Kota Bengkulu';
    $headerUnitName = $isKominfoHeader
        ? $effectiveUnitName
        : ($effectiveUnitName !== '' ? $effectiveUnitName : null);
@endphp

<div class="print-actions">
    <button onclick="window.print()">Cetak</button>
</div>

<div class="document-header">
    <div class="document-header__logo">
        <img src="{{ asset('images/Kota-Bengkulu-Logo-1.png') }}" alt="Logo Kota Bengkulu" class="document-logo document-logo--city">
    </div>
    <div class="document-header__content">
        <h2 class="document-office">{{ $headerOfficeName }}</h2>
        @if($headerUnitName)
            <p class="document-unit">{{ $headerUnitName }}</p>
        @endif
        @if($isKominfoHeader)
            <p class="document-address">Jl. Jati No.01, Sawah Lebar, Kec. Ratu Agung, Kota Bengkulu, Bengkulu 38222</p>
            <p class="document-address">Email : kominfo.bengkulukota.go.id/</p>
        @endif
    </div>
    <div class="document-header__logo">
        @if($isKominfoHeader)
            <img src="{{ asset('images/logo-kominfo (1).png') }}" alt="Logo Kominfo" class="document-logo document-logo--kominfo">
        @endif
    </div>
</div>

<div class="document-heading">
    <h1 class="document-title">Laporan Presensi Pegawai</h1>
    <p class="document-subtitle">Rekap kehadiran pribadi berdasarkan periode yang dipilih.</p>
</div>

<table class="meta-table">
    <tbody>
        <tr>
            <td class="meta-label">Nama Pegawai</td>
            <td>: {{ auth()->user()?->nama ?? '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">NIP</td>
            <td>: {{ auth()->user()?->nip ?? '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Periode</td>
            <td>: {{ \Carbon\Carbon::parse($start)->translatedFormat('F Y') }}</td>
        </tr>
        <tr>
            <td class="meta-label">Capaian Presensi</td>
            <td>: {{ number_format($attendanceRate ?? 0, 2) }}%</td>
        </tr>
        <tr>
            <td class="meta-label">Tanggal Cetak</td>
            <td>: {{ now()->format('d-m-Y H:i') }}</td>
        </tr>
    </tbody>
</table>

<p class="section-title">Detail Rekap Presensi</p>
<table class="report-table">
    <thead>
        <tr>
            <th>Tanggal</th>
            <th>Status</th>
            <th>Shift</th>
            <th>Masuk</th>
            <th>Keluar</th>
            <th>Keterangan</th>
        </tr>
    </thead>
    <tbody>
        @forelse($rekapItems as $item)
            <tr>
                <td class="text-strong">{{ \Carbon\Carbon::parse($item['tanggal'])->format('d-m-Y') }}</td>
                <td>{{ $item['status_label'] }}</td>
                <td>{{ $item['shift_nama'] ?? '-' }}</td>
                <td class="text-strong">{{ $item['jam_masuk'] ?? '-' }}</td>
                <td class="text-strong">{{ $item['jam_keluar'] ?? '-' }}</td>
                <td>{{ $item['keterangan'] ?? '-' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="text-center">Tidak ada data pada periode ini.</td>
            </tr>
        @endforelse
    </tbody>
</table>

<p class="section-title">Ringkasan</p>
<table class="summary-table">
    <thead>
        <tr>
            <th>Hadir</th>
            <th>Izin</th>
            <th>Tidak Absen</th>
            <th>Capaian</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>{{ $summary['hadir'] }}</td>
            <td>{{ $summary['izin'] }}</td>
            <td>{{ $summaryAlpaGabungan }}</td>
            <td>{{ number_format($attendanceRate ?? 0, 2) }}%</td>
        </tr>
    </tbody>
</table>

<p class="footer-note">Dokumen ini dicetak otomatis dari sistem Presensi Shift.</p>
</body>
</html>
