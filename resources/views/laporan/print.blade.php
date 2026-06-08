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
        @page {
            size: A4 landscape;
            margin: 10mm;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            margin: 24px;
            color: #1f2937;
            font-size: 12px;
            line-height: 1.45;
            background: #ffffff;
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
        .report-table,
        .calendar-table {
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
            width: 130px;
            color: #475569;
            font-weight: 700;
        }
        .section-title {
            margin: 18px 0 8px;
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
        }
        .table-shell {
            border: 1px solid #d7e2f0;
            border-radius: 22px;
            overflow-x: auto;
            overflow-y: visible;
            margin-bottom: 16px;
            background: #ffffff;
            box-shadow: inset 0 0 0 1px #edf4ff;
        }
        .summary-table th,
        .summary-table td,
        .status-total-table th,
        .status-total-table td,
        .report-table th,
        .report-table td,
        .calendar-table th,
        .calendar-table td {
            border: 1px solid #cfd8e3;
            padding: 9px 10px;
            text-align: left;
            vertical-align: top;
        }
        .summary-table th,
        .status-total-table th,
        .report-table th,
        .calendar-table th {
            background: linear-gradient(180deg, #edf4ff 0%, #dce9fb 100%);
            color: #17345f;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .06em;
            font-size: 10px;
        }
        .summary-table td {
            font-weight: 700;
            color: #17345f;
            text-align: center;
            background: #ffffff;
        }
        .status-total-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 11px;
        }
        .status-total-table td {
            background: #ffffff;
            color: #1f3b68;
        }
        .status-total-table tbody tr:nth-child(even) td {
            background: #fcfdff;
        }
        .status-total-table .text-center {
            text-align: center;
        }
        .status-total-table .name-cell strong {
            display: block;
            color: #17345f;
            font-size: 12px;
        }
        .status-total-table .name-cell span {
            display: block;
            margin-top: 4px;
            color: #7386a5;
            font-size: 10px;
            font-weight: 500;
        }
        .status-total-table .row-total td {
            background: #f6f9ff;
            font-weight: 800;
            color: #17345f;
        }
        .status-total-table .achievement-cell {
            font-weight: 800;
            color: #0f766e;
        }
        .report-table {
            table-layout: fixed;
        }
        .report-table tbody tr:nth-child(even) {
            background: #f8fbff;
        }
        .report-table .text-center {
            text-align: center;
        }
        .report-table .text-strong {
            font-weight: 700;
            color: #0f172a;
        }
        .cell-date { width: 100px; }
        .cell-name { width: 140px; }
        .cell-unit { width: 120px; }
        .cell-shift { width: 110px; }
        .cell-time { width: 82px; text-align: center; }
        .cell-status { width: 110px; }
        .cell-note {
            width: auto;
            white-space: normal;
            word-break: break-word;
        }
        .status-pill {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            border: 1px solid #bfdbfe;
            background: #eff6ff;
            color: #1d4ed8;
        }
        .status-pill.is-hadir {
            border-color: #bbf7d0;
            background: #ecfdf5;
            color: #15803d;
        }
        .status-pill.is-izin {
            border-color: #bfdbfe;
            background: #eff6ff;
            color: #1d4ed8;
        }
        .status-pill.is-menunggu {
            border-color: #fde68a;
            background: #fffbeb;
            color: #b45309;
        }
        .status-pill.is-ditolak {
            border-color: #fecaca;
            background: #fef2f2;
            color: #b91c1c;
        }
        .footer-note {
            margin-top: 14px;
            font-size: 11px;
            color: #64748b;
        }
        @media screen {
            body {
                margin: 16px;
            }
            .table-shell {
                max-width: 100%;
            }
        }
        @media print {
            .print-actions { display: none; }
            body {
                margin: 0;
                font-size: 10px;
            }
            .document-title {
                font-size: 18px;
            }
            .document-office {
                font-size: 14px;
            }
            .document-unit {
                font-size: 22px;
            }
            .document-subtitle,
            .document-address,
            .meta-table,
            .footer-note {
                font-size: 10px;
            }
            .section-title {
                margin: 12px 0 6px;
                font-size: 12px;
            }
            .table-shell {
                overflow: visible;
                border-radius: 0;
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body onload="window.print()">
@php
    $statusMap = [
        'semua' => 'Semua Status',
        'hadir' => 'Hadir',
        'menunggu' => 'Menunggu',
        'ditolak' => 'Ditolak',
        'alpa' => 'Tidak Absen',
        'izin' => 'Izin',
    ];
    $totalByStatus = [
        'hadir_lengkap' => collect($rekapByPegawai)->sum('hadir_lengkap'),
        'hadir_masuk_saja' => collect($rekapByPegawai)->sum('hadir_masuk_saja'),
        'hadir_keluar_saja' => collect($rekapByPegawai)->sum('hadir_keluar_saja'),
        'hadir' => collect($rekapByPegawai)->sum('hadir_disetujui'),
        'tidak_absen' => collect($rekapByPegawai)->sum(function ($item) {
            return ($item['ditolak'] ?? 0) + ($item['alpa'] ?? 0);
        }),
        'izin' => collect($rekapByPegawai)->sum('izin'),
        'total' => collect($rekapByPegawai)->sum('total_presensi'),
        'total_target_absen' => collect($rekapByPegawai)->sum('total_target_absen'),
        'total_absen_tercapai' => collect($rekapByPegawai)->sum('total_absen_tercapai'),
    ];
    $overallAchievement = $totalByStatus['total_target_absen'] > 0
        ? round(($totalByStatus['total_absen_tercapai'] / $totalByStatus['total_target_absen']) * 100, 1)
        : 0;
    $effectiveUnit = $selectedUnit ?? $selectedPegawai?->unitKerja ?? null;
    $effectiveUnitName = trim((string) ($effectiveUnit?->nama_unit ?? ''));
    $normalizedUnitName = \Illuminate\Support\Str::lower($effectiveUnitName);
    $isKominfoHeader = $effectiveUnitName !== ''
        && \Illuminate\Support\Str::contains($normalizedUnitName, 'komunikasi')
        && \Illuminate\Support\Str::contains($normalizedUnitName, 'informatika');
    $headerOfficeName = 'Pemerintah Kota Bengkulu';
    $headerUnitName = $isKominfoHeader
        ? $effectiveUnitName
        : ($effectiveUnitName !== '' ? $effectiveUnitName : null);
    $showKominfoLogo = $isKominfoHeader;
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
        @if($showKominfoLogo)
            <img src="{{ asset('images/logo-kominfo (1).png') }}" alt="Logo Kominfo" class="document-logo document-logo--kominfo">
        @endif
    </div>
</div>

<div class="document-heading">
    <h1 class="document-title">Laporan Presensi Pegawai</h1>
    <p class="document-subtitle">Rekap presensi {{ $roleLabel ?? 'Admin' }} berdasarkan periode dan status yang dipilih.</p>
</div>

<table class="meta-table">
    <tbody>
        <tr>
            <td class="meta-label">Nama Laporan</td>
            <td>: Rekap Presensi Pegawai</td>
        </tr>
        <tr>
            <td class="meta-label">Periode</td>
            <td>: {{ \Carbon\Carbon::parse($start)->translatedFormat('F Y') }}</td>
        </tr>
        <tr>
            <td class="meta-label">Tanggal Cetak</td>
            <td>: {{ now()->format('d-m-Y H:i') }}</td>
        </tr>
    </tbody>
</table>

<p class="section-title">Total Rekap Presensi Pegawai</p>
<div class="table-shell">
    <table class="status-total-table">
        <thead>
            <tr>
                <th style="width: 48px;">No</th>
                <th>Nama Pegawai</th>
                <th style="width: 78px;">Hadir</th>
                <th style="width: 78px;">Ditolak</th>
                <th style="width: 108px;">Tidak Absen</th>
                <th style="width: 72px;">Izin</th>
                <th style="width: 72px;">Total</th>
                <th style="width: 92px;">Capaian Absen</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rekapByPegawai as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="name-cell">
                        <strong>{{ $item['nama'] ?? '-' }}</strong>
                    </td>
                    <td class="text-center">{{ $item['hadir_disetujui'] ?? 0 }}</td>
                    <td class="text-center">{{ $item['ditolak'] ?? 0 }}</td>
                    <td class="text-center">{{ $item['alpa'] ?? 0 }}</td>
                    <td class="text-center">{{ $item['izin'] ?? 0 }}</td>
                    <td class="text-center">{{ $item['total_presensi'] ?? 0 }}</td>
                    <td class="text-center achievement-cell">{{ number_format($item['attendance_percentage'] ?? 0, 1) }}%</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center">Tidak ada data pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<p class="footer-note">Dokumen ini dicetak otomatis dari sistem Presensi Shift.</p>
</body>
</html>
