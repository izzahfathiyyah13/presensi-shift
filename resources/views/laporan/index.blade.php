@extends('layouts.app')

@section('title', 'Laporan Presensi')
@section('header_note', 'Monitoring rekap presensi pegawai berdasarkan status presensi.')

@section('content')
@php
    $statusOptions = [
        'semua' => 'Semua Status',
        'hadir' => 'Hadir',
        'ditolak' => 'Ditolak',
        'alpa' => 'Tidak Absen',
        'izin' => 'Izin',
    ];

    $rekapRows = $rekapPaginator->items();
    $previewMenunggu = collect($menungguPaginator->items());
    $isKepegawaianView = ($routePrefix ?? '') === 'kepegawaian';
    $pendingCount = $menungguPaginator->total();

    $totalPegawai = collect($rekapByPegawai)->count();
    $totalStatusItems = max(1, ($summary['hadir_disetujui'] ?? 0) + ($summary['ditolak'] ?? 0) + ($summary['alpa'] ?? 0) + ($summary['izin'] ?? 0));
    $approvalRate = (int) round((($summary['hadir_disetujui'] ?? 0) / $totalStatusItems) * 100);
    $sidebarPendingItems = $previewMenunggu->take(4);
    $statusShortLabels = [
        'hadir' => 'H',
        'ditolak' => 'D',
        'alpa' => 'A',
        'izin' => 'I',
    ];
    $summaryStickyClass = 'report-sticky-right';
    $approvalRateWidth = max(6, $approvalRate);
    $heroStats = [
        [
            'label' => 'Total Pegawai',
            'value' => $totalPegawai,
            'note' => 'Pegawai yang masuk dalam cakupan laporan aktif.',
            'card_class' => 'report-hero-stat-primary',
            'icon' => 'users',
        ],
        [
            'label' => 'Kehadiran Valid',
            'value' => $approvalRate . '%',
            'note' => 'Persentase kehadiran sah dari total status periode ini.',
            'card_class' => 'report-hero-stat-success',
            'icon' => 'chart',
        ],
        [
            'label' => 'Perlu Validasi',
            'value' => $pendingCount,
            'note' => 'Entri pending yang dipantau terpisah dari rekap utama.',
            'card_class' => 'report-hero-stat-warning',
            'icon' => 'clock',
        ],
        [
            'label' => 'Tidak Absen',
            'value' => $summary['alpa'],
            'note' => 'Jumlah ketidakhadiran tanpa catatan izin.',
            'card_class' => 'report-hero-stat-danger',
            'icon' => 'alert',
        ],
    ];
@endphp

<style>
    .report-shell {
        display: grid;
        gap: 20px;
        width: 100%;
        max-width: 100%;
    }
    .report-board {
        display: grid;
        gap: 20px;
        grid-template-columns: minmax(0, 1fr) minmax(280px, 320px);
        align-items: start;
        width: 100%;
        max-width: 100%;
    }
    .report-main,
    .report-sidebar {
        display: grid;
        gap: 20px;
        min-width: 0;
        width: 100%;
        max-width: 100%;
    }
    .report-sidebar {
        grid-template-columns: minmax(0, 1fr);
        align-content: start;
    }
    .report-card {
        border: 1px solid #dbe4f0;
        border-radius: 26px;
        background: linear-gradient(180deg, #ffffff 0%, #fdfefe 100%);
        box-shadow: 0 18px 42px rgba(15, 23, 42, 0.06);
    }
    .report-card-muted {
        border: 1px solid #e2e8f0;
        border-radius: 22px;
        background: linear-gradient(180deg, #f8fbff 0%, #f2f7ff 100%);
    }
    .report-hero {
        position: relative;
        overflow: hidden;
        border-radius: 30px;
        border: 1px solid #d7e4f4;
        background:
            radial-gradient(circle at top right, rgba(96, 165, 250, 0.18), transparent 34%),
            radial-gradient(circle at left bottom, rgba(45, 212, 191, 0.14), transparent 28%),
            linear-gradient(135deg, #ffffff 0%, #eff6ff 52%, #f8fafc 100%);
        box-shadow: 0 24px 54px rgba(15, 23, 42, 0.08);
    }
    .report-hero::before,
    .report-hero::after {
        content: "";
        position: absolute;
        border-radius: 999px;
        pointer-events: none;
    }
    .report-hero::before {
        top: -72px;
        right: -48px;
        width: 220px;
        height: 220px;
        background: rgba(59, 130, 246, 0.08);
    }
    .report-hero::after {
        bottom: -56px;
        left: 28px;
        width: 180px;
        height: 180px;
        background: rgba(20, 184, 166, 0.08);
    }
    .report-hero-grid {
        position: relative;
        z-index: 1;
        display: grid;
        gap: 18px;
        grid-template-columns: minmax(0, 1fr);
        align-items: start;
    }
    .report-hero-stats {
        display: grid;
        gap: 14px;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        margin-top: 24px;
    }
    .report-hero-stat {
        position: relative;
        overflow: hidden;
        border-radius: 22px;
        border: 1px solid rgba(148, 163, 184, 0.18);
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.94) 0%, rgba(248, 251, 255, 0.92) 100%);
        padding: 18px 18px 20px;
        backdrop-filter: blur(10px);
        box-shadow: 0 18px 34px rgba(15, 23, 42, 0.08);
    }
    .report-hero-stat::after {
        content: "";
        position: absolute;
        inset: auto -34px -42px auto;
        width: 112px;
        height: 112px;
        border-radius: 999px;
        opacity: 0.16;
        pointer-events: none;
    }
    .report-hero-stat-primary {
        border-color: rgba(49, 95, 206, 0.16);
        background: linear-gradient(180deg, rgba(246, 248, 253, 0.98) 0%, rgba(238, 244, 255, 0.96) 100%);
    }
    .report-hero-stat-primary::after {
        background: radial-gradient(circle, rgba(49, 95, 206, 0.34) 0%, rgba(49, 95, 206, 0) 72%);
    }
    .report-hero-stat-success {
        border-color: rgba(22, 163, 74, 0.16);
        background: linear-gradient(180deg, rgba(240, 253, 244, 0.98) 0%, rgba(236, 253, 245, 0.94) 100%);
    }
    .report-hero-stat-success::after {
        background: radial-gradient(circle, rgba(22, 163, 74, 0.28) 0%, rgba(22, 163, 74, 0) 72%);
    }
    .report-hero-stat-warning {
        border-color: rgba(217, 119, 6, 0.16);
        background: linear-gradient(180deg, rgba(255, 251, 235, 0.98) 0%, rgba(255, 247, 237, 0.94) 100%);
    }
    .report-hero-stat-warning::after {
        background: radial-gradient(circle, rgba(217, 119, 6, 0.26) 0%, rgba(217, 119, 6, 0) 72%);
    }
    .report-hero-stat-danger {
        border-color: rgba(225, 29, 72, 0.16);
        background: linear-gradient(180deg, rgba(255, 241, 242, 0.98) 0%, rgba(255, 245, 245, 0.94) 100%);
    }
    .report-hero-stat-danger::after {
        background: radial-gradient(circle, rgba(225, 29, 72, 0.24) 0%, rgba(225, 29, 72, 0) 72%);
    }
    .report-hero-stat-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .report-hero-stat-icon {
        width: 46px;
        height: 46px;
        border-radius: 16px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid rgba(255, 255, 255, 0.72);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.5);
        backdrop-filter: blur(8px);
    }
    .report-hero-stat-icon svg {
        width: 20px;
        height: 20px;
        stroke-width: 2;
    }
    .report-hero-stat-primary .report-hero-stat-icon {
        background: linear-gradient(135deg, #eff4ff 0%, #dbe8ff 100%);
        color: #315fce;
    }
    .report-hero-stat-success .report-hero-stat-icon {
        background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
        color: #15803d;
    }
    .report-hero-stat-warning .report-hero-stat-icon {
        background: linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%);
        color: #c2410c;
    }
    .report-hero-stat-danger .report-hero-stat-icon {
        background: linear-gradient(135deg, #fff1f2 0%, #ffe4e6 100%);
        color: #be123c;
    }
    .report-hero-stat-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.14em;
        color: #64748b;
    }
    .report-hero-stat-value {
        margin-top: 10px;
        font-size: 32px;
        line-height: 1;
        font-weight: 900;
        color: #0f172a;
        letter-spacing: -0.03em;
    }
    .report-hero-stat-note {
        margin-top: 8px;
        font-size: 13px;
        line-height: 1.5;
        color: #64748b;
        max-width: 26ch;
    }
    .report-highlight-stack {
        display: grid;
        gap: 14px;
    }
    .report-highlight-card {
        border-radius: 24px;
        border: 1px solid rgba(148, 163, 184, 0.18);
        background: rgba(255, 255, 255, 0.85);
        padding: 18px 18px;
        backdrop-filter: blur(10px);
    }
    .report-highlight-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.14em;
        color: #64748b;
    }
    .report-highlight-value {
        margin-top: 8px;
        font-size: 22px;
        font-weight: 800;
        line-height: 1.2;
        color: #0f172a;
    }
    .report-highlight-note {
        margin-top: 10px;
        font-size: 13px;
        line-height: 1.6;
        color: #64748b;
    }
    .report-highlight-progress {
        margin-top: 14px;
        height: 10px;
        overflow: hidden;
        border-radius: 999px;
        background: #dbeafe;
    }
    .report-highlight-progress > span {
        display: block;
        height: 100%;
        border-radius: inherit;
        background: linear-gradient(90deg, #2563eb 0%, #14b8a6 100%);
    }
    .report-page-title {
        font-size: 30px;
        line-height: 1.05;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.03em;
    }
    .report-page-note {
        color: #64748b;
        font-size: 14px;
        line-height: 1.7;
    }
    .report-toolbar {
        display: grid;
        gap: 12px;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        align-items: end;
        min-width: 0;
    }
    .report-toolbar.with-pegawai {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }
    .report-toolbar.with-unit {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }
    .report-toolbar.with-unit.with-pegawai {
        grid-template-columns: repeat(5, minmax(0, 1fr));
    }
    .report-toolbar-actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: 12px;
        grid-column: 1 / -1;
        min-width: 0;
    }
    .report-top-grid {
        display: grid;
        gap: 20px;
    }
    .report-bottom-grid {
        display: grid;
        gap: 20px;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        align-items: start;
    }
    .report-card-head {
        padding: 22px 24px 16px;
        border-bottom: 1px solid #e2e8f0;
    }
    .report-card-title {
        font-size: 22px;
        line-height: 1.1;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.02em;
    }
    .report-card-subtitle {
        margin-top: 8px;
        font-size: 14px;
        line-height: 1.6;
        color: #64748b;
    }
    .report-table-wrap {
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
        overflow-y: hidden;
        min-width: 0;
        -webkit-overflow-scrolling: touch;
    }
    .report-table-card {
        overflow: hidden;
    }
    .report-table-card .report-card-head {
        background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
    }
    .report-rekap-table .report-col-name {
        min-width: 180px;
        width: 180px;
        left: 0;
    }
    .report-rekap-table .report-col-unit {
        min-width: 160px;
        width: 160px;
        left: 180px;
    }
    .report-rekap-table .report-date-col {
        min-width: 74px;
        width: 74px;
        text-align: center;
        white-space: nowrap;
    }
    .report-rekap-table .report-summary-col {
        min-width: 78px;
        width: 78px;
        text-align: center;
    }
    .report-rekap-table .report-sticky-left,
    .report-rekap-table .report-sticky-right {
        position: sticky;
    }
    .report-rekap-table thead .report-sticky-left,
    .report-rekap-table thead .report-sticky-right {
        z-index: 7;
    }
    .report-rekap-table tbody .report-sticky-left,
    .report-rekap-table tbody .report-sticky-right {
        z-index: 3;
    }
    .report-rekap-table .report-sticky-left {
        box-shadow: inset -1px 0 0 #dbe6f4;
    }
    .report-rekap-table .report-sticky-right {
        box-shadow: inset 1px 0 0 #dbe6f4;
    }
    .report-rekap-table thead .report-col-name,
    .report-rekap-table thead .report-col-unit {
        background: linear-gradient(180deg, #5e86d9 0%, #3255a7 100%);
    }
    .report-rekap-table thead th {
        padding-top: 14px;
        padding-bottom: 14px;
        font-size: 11px;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }
    .report-rekap-table tbody td {
        padding-top: 12px;
        padding-bottom: 12px;
        vertical-align: middle;
    }
    .report-rekap-table tbody .report-col-name,
    .report-rekap-table tbody .report-col-unit,
    .report-rekap-table tbody .report-summary-col {
        background: #ffffff;
    }
    .report-rekap-table tbody tr:nth-child(even) .report-col-name,
    .report-rekap-table tbody tr:nth-child(even) .report-col-unit,
    .report-rekap-table tbody tr:nth-child(even) .report-summary-col {
        background: #ffffff;
    }
    .report-rekap-table tbody tr:hover .report-col-name,
    .report-rekap-table tbody tr:hover .report-col-unit,
    .report-rekap-table tbody tr:hover .report-summary-col {
        background: #f6f9ff;
    }
    .report-rekap-table .report-col-hadir { right: 312px; }
    .report-rekap-table .report-col-ditolak { right: 234px; }
    .report-rekap-table .report-col-alpa { right: 156px; }
    .report-rekap-table .report-col-izin { right: 78px; }
    .report-rekap-table .report-col-total { right: 0; }
    .report-status-chip {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 34px;
        padding: 6px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.04em;
        border: 1px solid transparent;
    }
    .report-calendar-table {
        border-collapse: separate;
        border-spacing: 0;
        min-width: max-content;
        background: #ffffff;
        border-radius: 22px;
        overflow: hidden;
        box-shadow: inset 0 0 0 1px #d7e2f0;
    }
    .report-calendar-table th,
    .report-calendar-table td {
        border: 1px solid #cfd8e3;
        padding: 0;
        text-align: center;
        vertical-align: middle;
    }
    .report-calendar-table thead th {
        background: linear-gradient(180deg, #edf4ff 0%, #dce9fb 100%);
        color: #17345f;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-transform: uppercase;
    }
    .report-calendar-table .report-no-col {
        min-width: 58px;
        width: 58px;
    }
    .report-calendar-table .report-name-col {
        min-width: 220px;
        width: 220px;
        text-align: left;
        padding: 14px 16px;
        background: #ffffff;
    }
    .report-calendar-table .report-day-head {
        min-width: 84px;
        width: 84px;
        padding: 10px 6px;
    }
    .report-calendar-table .report-date-subhead {
        min-width: 84px;
        width: 84px;
        padding: 9px 6px;
        font-size: 11px;
        font-weight: 700;
        background: #f6f9ff;
        color: #587195;
        text-transform: none;
    }
    .report-calendar-table .report-index-cell {
        font-weight: 700;
        color: #17345f;
        background: #ffffff;
    }
    .report-calendar-table .report-name-cell {
        text-align: left;
        background: #ffffff;
    }
    .report-calendar-table .report-name-cell strong {
        display: block;
        font-size: 13px;
        color: #0f172a;
    }
    .report-calendar-table .report-name-cell span {
        display: block;
        margin-top: 4px;
        font-size: 11px;
        color: #64748b;
    }
    .report-calendar-table .report-status-cell {
        min-width: 84px;
        width: 84px;
        padding: 8px 6px;
        font-size: 11px;
        font-weight: 700;
        line-height: 1.35;
        color: #1f3b68;
        background: #ffffff;
    }
    .report-calendar-table tbody tr:nth-child(even) .report-status-cell {
        background: #fcfdff;
    }
    .report-calendar-table tbody tr:hover .report-status-cell,
    .report-calendar-table tbody tr:hover .report-index-cell,
    .report-calendar-table tbody tr:hover .report-name-cell {
        background: #f6f9ff;
    }
    .report-calendar-table .report-status-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 34px;
        width: calc(100% - 4px);
        padding: 7px 8px;
        border-radius: 14px;
        border: 1px solid #dbe6f4;
        background: #f8fbff;
        color: #36527f;
        font-size: 11px;
        font-weight: 700;
        line-height: 1.3;
        text-align: center;
    }
    .report-calendar-table .report-status-empty {
        color: #94a3b8;
    }
    .report-calendar-table .report-status-hadir-lengkap {
        border-color: #d1f4dc;
        background: linear-gradient(180deg, #f7fefc 30%, #ecfdf5 100%);
        color: #059669;
    }
    .report-calendar-table .report-status-hadir-masuk {
        border-color: #dbe0ff;
        background: linear-gradient(180deg, #f8fcff 30%, #f0f7ff 100%);
        color: #3b82f6;
    }
    .report-calendar-table .report-status-hadir-keluar {
        border-color: #f6ccfd;
        background: linear-gradient(180deg, #fdf8ff 30%, #fef9ff 100%);
        color: #a610eb;
    }
    .report-calendar-table .report-status-izin {
        border-color: #fce8ac;
        background: #fffbf0;
        color: #ca8a04;
    }
    .report-calendar-table .report-status-menunggu {
        border-color: #fed7aa;
        background: #fffbf0;
        color: #d97706;
    }
    .report-calendar-table .report-status-ditolak {
        border-color: #fdba74;
        background: linear-gradient(180deg, #fffaf5 30%, #fff7ed 100%);
        color: #c2410c;
    }
    .report-calendar-table .report-status-alpa {
        border-color: #fecdd3;
        background: #fff7f8;
        color: #e11d48;
    }
    .report-calendar-table .report-sticky-left {
        position: sticky;
        left: 0;
        z-index: 3;
    }
    .report-calendar-table .report-sticky-left + .report-sticky-left {
        left: 58px;
        z-index: 3;
    }
    .report-calendar-table thead .report-sticky-left {
        z-index: 6;
    }
    .report-sidebar-list {
        display: grid;
        gap: 12px;
    }
    .report-list-item {
        display: flex;
        align-items: start;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        padding: 14px 16px;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        background: #fff;
    }
    .report-action-link,
    .report-action-button,
    .report-action-label {
        flex: 1 1 160px;
    }
    .report-action-label {
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .report-avatar {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        border-radius: 999px;
        background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
        color: #1d4ed8;
        font-size: 12px;
        font-weight: 800;
        flex-shrink: 0;
    }
    .report-unit-grid {
        display: grid;
        gap: 14px;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .report-unit-card {
        display: grid;
        gap: 14px;
        align-items: center;
        grid-template-columns: auto minmax(0, 1fr);
        padding: 16px;
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
    }
    .report-unit-donut {
        --size: 82px;
        --thickness: 10px;
        --value: 0;
        width: var(--size);
        height: var(--size);
        border-radius: 999px;
        display: grid;
        place-items: center;
        position: relative;
        background: conic-gradient(#2563eb calc(var(--value) * 1%), #93c5fd 0, #e2e8f0 0);
        flex-shrink: 0;
    }
    .report-unit-donut::before {
        content: "";
        position: absolute;
        inset: var(--thickness);
        border-radius: inherit;
        background: #ffffff;
        box-shadow: inset 0 0 0 1px rgba(219, 228, 240, 0.95);
    }
    .report-unit-donut span {
        position: relative;
        z-index: 1;
        font-size: 15px;
        font-weight: 800;
        color: #1e3a8a;
    }
    .report-unit-name {
        font-size: 14px;
        line-height: 1.6;
        font-weight: 700;
        color: #0f172a;
    }
    .report-unit-note {
        margin-top: 4px;
        font-size: 12px;
        line-height: 1.5;
        color: #64748b;
    }
    .report-unit-more {
        margin-top: 16px;
        border-top: 1px dashed #dbe4f0;
        padding-top: 16px;
    }
    .report-unit-more summary {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        list-style: none;
        border-radius: 999px;
        border: 1px solid #dbe4f0;
        background: #f8fbff;
        padding: 10px 14px;
        font-size: 13px;
        font-weight: 700;
        color: #315fce;
    }
    .report-unit-more summary::-webkit-details-marker {
        display: none;
    }
    .report-unit-more summary::after {
        content: "+";
        font-size: 16px;
        line-height: 1;
    }
    .report-unit-more[open] summary::after {
        content: "-";
    }
    .report-unit-more-grid {
        margin-top: 14px;
        display: grid;
        gap: 14px;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .report-bar-list {
        display: grid;
        gap: 12px;
    }
    .report-bar-row {
        display: grid;
        gap: 6px;
    }
    .report-bar-track {
        width: 100%;
        height: 10px;
        border-radius: 999px;
        background: #e2e8f0;
        overflow: hidden;
    }
    .report-bar-fill {
        height: 100%;
        border-radius: 999px;
        background: linear-gradient(90deg, #315fce 0%, #78b2c9 100%);
    }
    .report-summary-pill {
        display: inline-flex;
        align-items: center;
        border-radius: 999px;
        padding: 7px 12px;
        font-size: 12px;
        font-weight: 700;
    }
    @media (max-width: 1400px) {
        .report-hero-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .report-toolbar.with-pegawai {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .report-toolbar.with-unit {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .report-toolbar.with-unit.with-pegawai {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }
    @media (max-width: 1280px) {
        .report-hero-grid,
        .report-top-grid,
        .report-bottom-grid,
        .report-board {
            grid-template-columns: minmax(0, 1fr);
        }
        .report-unit-grid {
            grid-template-columns: minmax(0, 1fr);
        }
        .report-unit-more-grid {
            grid-template-columns: minmax(0, 1fr);
        }
        .report-highlight-stack {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .report-toolbar {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .report-toolbar-actions {
            justify-content: stretch;
        }
    }
    @media (max-width: 768px) {
        .report-hero-stats,
        .report-highlight-stack,
        .report-bottom-grid,
        .report-toolbar {
            grid-template-columns: minmax(0, 1fr);
        }
        .report-unit-grid {
            grid-template-columns: minmax(0, 1fr);
        }
        .report-unit-more-grid {
            grid-template-columns: minmax(0, 1fr);
        }
        .report-unit-card {
            grid-template-columns: minmax(0, 1fr);
            justify-items: center;
            text-align: center;
        }
        .report-toolbar.with-unit {
            grid-template-columns: minmax(0, 1fr);
        }
        .report-toolbar-actions {
            flex-direction: column;
        }
        .report-action-link,
        .report-action-button,
        .report-action-label {
            width: 100%;
            flex-basis: auto;
        }
        .report-page-title {
            font-size: 24px;
        }
        .report-rekap-table .report-col-name {
            min-width: 150px;
            width: 150px;
        }
        .report-rekap-table .report-col-unit {
            min-width: 140px;
            width: 140px;
            left: 150px;
        }
    }
</style>

<div class="report-shell">
    @if(session('success'))
        <div class="app-alert success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="app-alert error">{{ session('error') }}</div>
    @endif

    @if($errors->any())
        <div class="app-alert error">{{ $errors->first() }}</div>
    @endif

    <div class="report-hero px-6 py-6 md:px-7 md:py-7">
        <div class="report-hero-grid">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">{{ $roleLabel ?? 'Laporan Presensi' }}</p>
                <h2 class="report-page-title mt-3">Laporan Presensi</h2>
                <p class="report-page-note mt-3 max-w-3xl">
                    Rekap absensi dibuat lebih padat dan mudah dibaca, dengan fokus pada periode aktif, statistik inti, serta tabel singkatan agar informasi harian tetap rapi walau kolom tanggal banyak.
                </p>

                <div class="report-hero-stats">
                    @foreach($heroStats as $stat)
                        <div class="report-hero-stat {{ $stat['card_class'] }}">
                            <div class="report-hero-stat-top">
                                <p class="report-hero-stat-label">{{ $stat['label'] }}</p>
                                <span class="report-hero-stat-icon" aria-hidden="true">
                                    @if($stat['icon'] === 'users')
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                            <path d="M16 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"/>
                                            <circle cx="9.5" cy="7" r="4"/>
                                            <path d="M20 21v-2a4 4 0 0 0-3-3.87"/>
                                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                        </svg>
                                    @elseif($stat['icon'] === 'chart')
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                            <path d="M3 3v18h18"/>
                                            <path d="M7 14l4-4 3 3 5-7"/>
                                        </svg>
                                    @elseif($stat['icon'] === 'clock')
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                            <circle cx="12" cy="12" r="9"/>
                                            <path d="M12 7v5l3 2"/>
                                        </svg>
                                    @else
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                            <path d="M12 9v4"/>
                                            <path d="M12 17h.01"/>
                                            <path d="M10.3 3.8 2.6 17a2 2 0 0 0 1.7 3h15.4a2 2 0 0 0 1.7-3L13.7 3.8a2 2 0 0 0-3.4 0Z"/>
                                        </svg>
                                    @endif
                                </span>
                            </div>
                            <p class="report-hero-stat-value">{{ $stat['value'] }}</p>
                            <p class="report-hero-stat-note">{{ $stat['note'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            
        </div>
    </div>

    <div class="report-card px-5 py-5">
        <div class="mb-5">
            <h3 class="report-card-title text-[24px]">Rekap Presensi</h3>
            <p class="report-card-subtitle">Atur filter bulan dan tahun lebih dulu, lalu lihat rekap utama di bawahnya.</p>
        </div>

        <form method="GET" class="report-toolbar with-pegawai {{ !$isKepegawaianView ? 'with-unit' : '' }}">
            <div>
                <label class="app-label">Bulan</label>
                <select name="month" class="app-select" required>
                    @foreach(($monthOptions ?? []) as $value => $label)
                        <option value="{{ $value }}" {{ (int) ($selectedMonth ?? now()->month) === (int) $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="app-label">Tahun</label>
                <select name="year" class="app-select" required>
                    @foreach(($yearOptions ?? []) as $yearOption)
                        <option value="{{ $yearOption }}" {{ (int) ($selectedYear ?? now()->year) === (int) $yearOption ? 'selected' : '' }}>{{ $yearOption }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="app-label">Status</label>
                <select name="status" class="app-select">
                    @foreach($statusOptions as $value => $label)
                        <option value="{{ $value }}" {{ ($status ?? 'semua') === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @if(!$isKepegawaianView)
                <div>
                    <label class="app-label">Unit Kerja</label>
                    <select name="unit_id" class="app-select">
                        <option value="">Semua Unit</option>
                        @foreach($unitOptions as $unit)
                            <option value="{{ $unit->id }}" {{ (string) ($unitId ?? '') === (string) $unit->id ? 'selected' : '' }}>{{ $unit->nama_unit }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label class="app-label">Pegawai</label>
                <select name="user_id" class="app-select">
                    <option value="">Semua Pegawai</option>
                    @foreach($pegawaiOptions as $pegawai)
                        <option value="{{ $pegawai->id }}" {{ (string) ($userId ?? '') === (string) $pegawai->id ? 'selected' : '' }}>{{ $pegawai->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="report-toolbar-actions">
                <button class="btn-main report-action-button">Tampilkan</button>
                @if($canPrintMonthlyReport)
                    <a href="{{ route($routePrefix . '.laporan.print', ['month' => ($selectedMonth ?? \Carbon\Carbon::parse($start)->month), 'year' => ($selectedYear ?? \Carbon\Carbon::parse($start)->year), 'status' => ($status ?? 'semua'), 'unit_id' => ($isKepegawaianView ? null : $unitId), 'user_id' => ($userId ?? null)]) }}" target="_blank" class="btn-soft report-action-link text-center">Cetak PDF</a>
                @else
                    <span class="btn-soft report-action-label cursor-not-allowed text-center opacity-60">Cetak Terkunci</span>
                @endif
                <a href="{{ route($routePrefix . '.laporan.index') }}" class="btn-soft report-action-link text-center">Reset</a>
            </div>
        </form>
    </div>

    <div class="report-top-grid">
        <div class="report-main">
            @if($isMonthlyPeriod)
                <div class="report-card">
                    <div class="report-card-head">
                        <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                            <div>
                                <h3 class="report-card-title">Status Rekap Bulanan - {{ $monthlyRecapMonthLabel }}</h3>
                                <p class="report-card-subtitle">{{ $monthlyPrintMessage }}</p>
                            </div>
                            <span class="report-summary-pill {{ $canPrintMonthlyReport ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                {{ $canPrintMonthlyReport ? 'Siap dicetak' : 'Belum bisa dicetak' }}
                            </span>
                        </div>
                    </div>
                    <div class="px-5 py-5">
                        @if(($monthlyRecaps ?? collect())->isNotEmpty())
                            <div class="report-table-wrap">
                                <table class="app-table min-w-full">
                                    <thead>
                                        <tr>
                                            <th>Pegawai</th>
                                            <th>Status</th>
                                            <th>Hadir</th>
                                            <th>Izin</th>
                                            <th>Alpa</th>
                                            <th>% Kehadiran</th>
                                            <th>Catatan</th>
                                            @if(in_array($routePrefix, ['admin', 'kepegawaian'], true))
                                                <th>Aksi</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($monthlyRecaps as $recap)
                                            @php
                                                $statusBadgeClass = 'bg-amber-50 text-amber-600';
                                                if (($recap?->status ?? null) === 'disetujui') $statusBadgeClass = 'bg-emerald-50 text-emerald-600';
                                                if (($recap?->status ?? null) === 'ditolak') $statusBadgeClass = 'bg-rose-50 text-rose-600';
                                            @endphp
                                            <tr>
                                                <td>{{ $recap?->user?->nama ?? 'Pegawai tidak ditemukan' }}</td>
                                                <td>
                                                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusBadgeClass }}">
                                                        {{ $recap?->status_label ?? 'Belum dibuat' }}
                                                    </span>
                                                </td>
                                                <td>{{ $recap?->total_hadir ?? 0 }}</td>
                                                <td>{{ $recap?->total_izin ?? 0 }}</td>
                                                <td>{{ $recap?->total_tidak_absen ?? 0 }}</td>
                                                <td>{{ $recap ? number_format($recap->attendance_percentage, 2) . '%' : '-' }}</td>
                                                <td>{{ $recap?->rejection_reason ?: ($recap?->review_notes ?: '-') }}</td>
                                                @if(in_array($routePrefix, ['admin', 'kepegawaian'], true))
                                                    <td>
                                                        @if($recap && $recap->status === 'ditolak')
                                                            <form method="POST" action="{{ route($routePrefix . '.laporan.rekap.return-pending', $recap) }}" class="flex flex-col gap-2">
                                                                @csrf
                                                                @method('PUT')
                                                                <input type="text" name="review_notes" class="app-input !py-2" placeholder="Catatan review (opsional)">
                                                                <button type="submit" class="btn-soft">Kembalikan</button>
                                                            </form>
                                                        @else
                                                            <span class="text-slate-400">-</span>
                                                        @endif
                                                    </td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            @else
                <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-4 text-sm leading-6 text-amber-800">
                    Cetak laporan bulanan hanya tersedia jika filter menggunakan satu bulan penuh, dari tanggal 1 sampai akhir bulan.
                </div>
            @endif
        </div>
    </div>

    <div class="report-card report-table-card p-0">
        <div class="report-card-head">
            <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                <div>
                    <h3 class="report-card-title">Presensi Menunggu Validasi</h3>
                    <p class="report-card-subtitle">Tabel monitoring khusus untuk admin dan kepegawaian. Data pending tidak masuk ke rekapitulasi utama maupun halaman cetak laporan.</p>
                </div>
                <span class="report-summary-pill bg-amber-50 text-amber-700">{{ $pendingCount }} entri</span>
            </div>
        </div>
        <div class="report-table-wrap">
            <table class="app-table min-w-full">
                <thead>
                    <tr>
                        <th style="width: 64px;">No</th>
                        <th>Tanggal</th>
                        <th>Pegawai</th>
                        <th>Unit Kerja</th>
                        <th>Shift</th>
                        <th>Jam Masuk</th>
                        <th>Jam Keluar</th>
                        <th>Status</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($previewMenunggu as $index => $row)
                        <tr>
                            <td>{{ (($menungguPaginator->currentPage() - 1) * $menungguPaginator->perPage()) + $index + 1 }}</td>
                            <td>{{ \Carbon\Carbon::parse($row->tanggal)->translatedFormat('d M Y') }}</td>
                            <td>{{ $row->user?->nama ?? '-' }}</td>
                            <td>{{ $row->user?->unitKerja?->nama_unit ?? '-' }}</td>
                            <td>{{ $row->shift_nama ?? '-' }}</td>
                            <td>{{ $row->jam_masuk ? \Illuminate\Support\Carbon::parse($row->jam_masuk)->format('H:i') : '-' }}</td>
                            <td>{{ $row->jam_keluar ? \Illuminate\Support\Carbon::parse($row->jam_keluar)->format('H:i') : '-' }}</td>
                            <td>
                                <span class="inline-flex rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">
                                    {{ $row->status_label ?? 'Menunggu' }}
                                </span>
                            </td>
                            <td>{{ $row->keterangan ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-10 text-center text-slate-500">Tidak ada presensi yang masih menunggu validasi pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-4 md:px-5">
            <x-table-pagination :paginator="$menungguPaginator" />
        </div>
    </div>

    <div class="report-card report-table-card p-0">
        <div class="report-card-head">
            <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                <div>
                    <h3 class="report-card-title">Tabel Rekapitulasi</h3>
                    <p class="report-card-subtitle">
                        Bentuk tabel dibuat seperti matriks kalender agar mirip format rekap manual, tetapi isi status hanya memakai data final yang sudah tidak berstatus menunggu.
                        {{ $isKepegawaianView ? 'Data otomatis dibatasi ke unit kerja Anda.' : 'Gunakan filter unit untuk mempersempit hasil.' }}
                    </p>
                </div>
                <span class="report-summary-pill bg-slate-100 text-slate-700">{{ count($rekapRows) }} pegawai</span>
            </div>
        </div>
        <div class="report-table-wrap">
            <table class="report-calendar-table min-w-full">
                <thead>
                    <tr>
                        <th rowspan="2" class="report-no-col report-sticky-left">No</th>
                        <th rowspan="2" class="report-name-col report-sticky-left">Nama</th>
                        @foreach($rekapDates as $rekapDate)
                            @php
                                $dateObject = \Carbon\Carbon::parse($rekapDate);
                                $dayLabel = [
                                    'Sunday' => 'Minggu',
                                    'Monday' => 'Senin',
                                    'Tuesday' => 'Selasa',
                                    'Wednesday' => 'Rabu',
                                    'Thursday' => 'Kamis',
                                    'Friday' => 'Jumat',
                                    'Saturday' => 'Sabtu',
                                ][$dateObject->englishDayOfWeek] ?? $dateObject->englishDayOfWeek;
                            @endphp
                            <th class="report-day-head">
                                {{ $dayLabel }}
                            </th>
                        @endforeach
                    </tr>
                    <tr>
                        @foreach($rekapDates as $rekapDate)
                            @php
                                $dateObject = \Carbon\Carbon::parse($rekapDate);
                            @endphp
                            <th class="report-date-subhead">
                                {{ $dateObject->format('d') }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rekapRows as $index => $item)
                        <tr>
                            <td class="report-index-cell report-sticky-left">{{ (($rekapPaginator->currentPage() - 1) * $rekapPaginator->perPage()) + $index + 1 }}</td>
                            <td class="report-name-cell report-sticky-left">
                                <strong>{{ $item['nama'] }}</strong>
                                <span>{{ $item['unit_kerja'] }}</span>
                            </td>
                            @foreach($rekapDates as $rekapDate)
                                @php
                                    $rekapStatus = $item['status_by_date'][$rekapDate] ?? null;
                                    $statusKey = $rekapStatus['status'] ?? null;
                                    $statusCode = $rekapStatus['status_code'] ?? null;
                                    $statusCellClass = match (true) {
                                        $statusKey === 'ditolak' => 'report-status-ditolak',
                                        $statusKey === 'alpa' => 'report-status-alpa',
                                        $statusKey === 'izin' => 'report-status-izin',
                                        $statusCode === \App\Services\AttendanceService::STATUS_HADIR_LENGKAP => 'report-status-hadir-lengkap',
                                        $statusCode === \App\Services\AttendanceService::STATUS_HADIR_MASUK_SAJA => 'report-status-hadir-masuk',
                                        $statusCode === \App\Services\AttendanceService::STATUS_HADIR_KELUAR_SAJA => 'report-status-hadir-keluar',
                                        $statusKey === 'hadir' => 'report-status-hadir',
                                        default => 'report-status-empty',
                                    };
                                    $cellLabel = $rekapStatus['status_label'] ?? '-';
                                    $statusInlineStyle = $statusKey === 'ditolak'
                                        ? 'border-color:#fdba74;background:linear-gradient(180deg,#fffaf5 30%,#fff7ed 100%);color:#c2410c;'
                                        : null;
                                @endphp
                                <td class="report-status-cell" title="{{ $rekapStatus['status_label'] ?? 'Belum ada data' }}">
                                    <span class="report-status-pill {{ $statusCellClass }}" @if($statusInlineStyle) style="{{ $statusInlineStyle }}" @endif>{{ $cellLabel }}</span>
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 2 + $rekapDates->count() }}" class="py-10 text-center text-slate-500">Belum ada data rekap.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-4 md:px-5">
            <x-table-pagination :paginator="$rekapPaginator" />
        </div>
    </div>

</div>

<script>
    (() => {
        document.querySelectorAll('.report-highlight-progress-bar[data-width]').forEach((element) => {
            const width = Number(element.dataset.width || 0);
            element.style.width = `${width}%`;
        });
    })();
</script>
@endsection
