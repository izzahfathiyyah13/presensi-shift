<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - Presensi Shift</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        (() => {
            try {
                const savedTheme = localStorage.getItem('presensi-theme') || 'light';
                if (savedTheme === 'dark') {
                    document.documentElement.style.colorScheme = 'dark';
                    document.addEventListener('DOMContentLoaded', () => {
                        document.body.classList.add('theme-dark');
                    }, { once: true });
                } else {
                    document.documentElement.style.colorScheme = 'light';
                }
            } catch (error) {
                document.documentElement.style.colorScheme = 'light';
            }
        })();
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --app-font: 'Plus Jakarta Sans', sans-serif;
            --app-bg: #edf2fb;
            --app-surface: #f8fbff;
            --app-surface-soft: #eef4fb;
            --app-surface-muted: #f4f8fd;
            --app-card: #ffffff;
            --app-text: #15263f;
            --app-muted: #62748f;
            --app-border: #d9e2f0;
            --app-primary: #315fce;
            --app-primary-dark: #1e3d72;
            --app-danger: #dc2626;
            --app-warning: #c58a2d;
            --dash-a: #b5d7f0;
            --dash-b: #78b2c9;
            --dash-c: #5d87cf;
            --dash-d: #5367c9;
            --dash-e: #264370;
        }

        * {
            font-family: var(--app-font);
        }

        html, body, button, input, select, textarea, table, th, td {
            font-family: var(--app-font);
        }

        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            background:
                radial-gradient(circle at top left, rgba(120, 178, 201, 0.18) 0%, rgba(120, 178, 201, 0) 24%),
                linear-gradient(180deg, #edf2fb 0%, #e8eef8 100%);
            color: var(--app-text);
            overflow-x: hidden;
        }

        body.sidebar-open {
            overflow: hidden;
        }

        body.theme-dark {
            --app-bg: #0c1424;
            --app-surface: #111b2f;
            --app-surface-soft: #16243b;
            --app-surface-muted: #19283f;
            --app-card: #101a2d;
            --app-text: #e6edf8;
            --app-muted: #9baac2;
            --app-border: #22314a;
            --app-primary: #6f93ff;
            --app-primary-dark: #9fb6ff;
            --app-danger: #f87171;
            --app-warning: #f2c46d;
            background: radial-gradient(circle at top left, #152238 0%, #0c1424 45%, #09111d 100%);
            color: var(--app-text);
        }

        .app-shell {
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            gap: 0;
            padding: 14px;
            align-items: stretch;
        }

        .sidebar-backdrop,
        .app-mobile-toggle,
        .app-sidebar-close {
            display: none;
        }

        .app-sidebar {
            width: 244px;
            flex-shrink: 0;
            align-self: stretch;
            border: 1px solid #d8e3f2;
            background: linear-gradient(180deg, #ffffff 0%, #f6f9fd 100%);
            border-radius: 28px 0 0 28px;
            padding: 10px 10px 14px;
            display: flex;
            flex-direction: column;
            position: sticky;
            top: 14px;
            min-height: calc(100vh - 28px);
            height: calc(100vh - 28px);
            overflow-x: hidden;
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: rgba(134, 160, 200, 0.38) transparent;
            box-shadow: 0 18px 36px rgba(40, 69, 118, 0.10);
        }

        .app-sidebar::before {
            content: '';
            display: block;
            height: 64px;
            margin: -10px -10px 10px;
            background: linear-gradient(135deg, #4d7ee0 0%, #315fce 58%, #244893 100%);
            border-radius: 28px 0 18px 0;
        }

        .app-sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .app-sidebar::-webkit-scrollbar-track {
            background: transparent;
        }

        .app-sidebar::-webkit-scrollbar-thumb {
            background: rgba(134, 160, 200, 0.28);
            border-radius: 999px;
        }

        .app-sidebar:hover::-webkit-scrollbar-thumb {
            background: rgba(134, 160, 200, 0.45);
        }

        .app-sidebar-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 10px;
            position: relative;
            z-index: 1;
            margin-top: -58px;
        }

        .app-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            width: 100%;
            padding: 10px 12px;
            border-radius: 18px;
            background: rgba(255, 255, 255, 0.98);
            border: 1px solid rgba(214, 225, 241, 0.95);
            box-shadow: 0 12px 22px rgba(34, 72, 145, 0.12);
        }

        .app-brand-logo {
            width: 40px;
            height: 40px;
            border-radius: 0;
            border: none;
            background: transparent;
            object-fit: contain;
            padding: 0;
        }

        .app-brand-text {
            font-size: 12px;
            font-weight: 800;
            letter-spacing: .02em;
            color: #21458f;
        }

        .app-nav {
            margin-top: 8px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .app-nav-section {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .app-nav-section + .app-nav-section {
            margin-top: 8px;
            padding-top: 12px;
            border-top: 1px solid #e6edf7;
        }

        .app-nav-section-title {
            display: none;
            padding: 0 10px 2px;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .16em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .app-nav-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 11px 12px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 700;
            color: #4a5e80;
            transition: all .2s ease;
            border: 1px solid transparent;
        }

        .app-nav-link:hover {
            background: #f3f7fd;
            color: #21458f;
            border-color: #e0e9f5;
        }

        .app-nav-link.is-active {
            background: linear-gradient(180deg, #4f79d8 0%, #315fce 100%);
            color: #ffffff;
            box-shadow: 0 12px 22px rgba(49, 95, 206, 0.18);
            border-color: rgba(49, 95, 206, 0.65);
        }

        .app-nav-link .nav-icon {
            width: 15px;
            height: 15px;
            flex-shrink: 0;
            opacity: .8;
        }

        .app-nav-link.is-active .nav-icon {
            opacity: 1;
        }

        .app-nav-link.with-arrow {
            justify-content: space-between;
            gap: 8px;
        }

        .app-nav-toggle {
            width: 100%;
            border: 0;
            background: transparent;
            text-align: left;
            cursor: pointer;
        }

        .nav-link-main {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .nav-chevron {
            width: 14px;
            height: 14px;
            opacity: .8;
            transition: transform .2s ease;
        }

        .app-nav-toggle[aria-expanded="true"] .nav-chevron {
            transform: rotate(180deg);
        }

        .app-nav-sub {
            margin: -2px 0 4px;
            padding-left: 12px;
            display: none;
            gap: 4px;
        }

        .app-nav-sub.is-open {
            display: grid;
        }

        .app-nav-sublink {
            display: block;
            border-radius: 10px;
            padding: 8px 10px;
            font-size: 12px;
            font-weight: 700;
            color: #637794;
            transition: all .2s ease;
        }

        .app-nav-sublink:hover {
            background: #f4f8fe;
            color: #254c8e;
        }

        .app-nav-sublink.is-active {
            background: #edf4ff;
            color: #254c8e;
            box-shadow: inset 0 0 0 1px #cfe0ff;
        }

        .app-main {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 12px;
            background: linear-gradient(180deg, #fdfefe 0%, #f7fafe 100%);
            border: 1px solid #d8e3f2;
            border-left: 0;
            border-radius: 0 28px 28px 0;
            box-shadow: 0 18px 36px rgba(40, 69, 118, 0.10);
            overflow: hidden;
        }

        .panel {
            background: var(--app-card);
            border: 1px solid #e4ebf5;
            border-radius: 14px;
            box-shadow: 0 8px 18px rgba(15, 23, 42, 0.05);
            transition: transform .22s ease, box-shadow .22s ease;
            animation: rise-in .24s ease-out;
        }

        .panel:hover {
            transform: translateY(-1px);
            box-shadow: 0 12px 24px rgba(15, 23, 42, 0.08);
        }

        .dashboard-page {
            display: grid;
            gap: 18px;
        }

        .dashboard-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
            padding: 2px 2px 0;
        }

        .dashboard-greeting {
            font-size: 1.35rem;
            font-weight: 800;
            letter-spacing: -0.03em;
            color: #17345f;
        }

        .dashboard-caption {
            display: none;
            margin-top: 4px;
            font-size: 13px;
            color: #5f728f;
        }

        .dashboard-head-meta {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            justify-content: flex-end;
        }

        .dashboard-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            border-radius: 999px;
            background: #ffffff;
            border: 1px solid #d3e1ef;
            color: #4b6483;
            font-size: 12px;
            font-weight: 700;
            box-shadow: 0 8px 18px rgba(67, 102, 146, 0.06);
        }

        .dashboard-kpis {
            display: grid;
            gap: 14px;
            grid-template-columns: repeat(1, minmax(0, 1fr));
        }

        @media (min-width: 640px) {
            .dashboard-kpis {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (min-width: 1024px) {
            .dashboard-kpis {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }

        .dashboard-kpi {
            position: relative;
            overflow: hidden;
            border-radius: 10px;
            padding: 16px 18px;
            color: #17345f;
            background: #ffffff;
            border: 1px solid #e7edf7;
            box-shadow: 0 8px 20px rgba(31, 59, 104, 0.06);
            min-height: 122px;
            transition: all 0.3s ease;
        }

        .dashboard-kpi:hover {
            box-shadow: 0 12px 28px rgba(31, 59, 104, 0.1);
            transform: translateY(-2px);
        }

        .dashboard-kpi::after {
            content: '';
            position: absolute;
            inset: auto 0 0 0;
            height: 3px;
            background: linear-gradient(90deg, #5f87db 0%, #315fce 100%);
            opacity: .15;
        }

        .dashboard-kpi-icon {
            width: 42px;
            height: 42px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(180deg, #5c84de 0%, #315fce 100%);
            color: #fff;
            box-shadow: 0 10px 18px rgba(49, 95, 206, 0.16);
        }

        .dashboard-kpi-icon svg {
            width: 18px;
            height: 18px;
        }

        .dashboard-kpi-value {
            margin-top: 12px;
            font-size: 1.65rem;
            font-weight: 800;
            line-height: 1;
            letter-spacing: -0.03em;
            position: relative;
            z-index: 1;
        }

        .dashboard-kpi-label {
            margin-top: 7px;
            font-size: 11px;
            font-weight: 700;
            color: #71839d;
            position: relative;
            z-index: 1;
        }

        .dashboard-kpi-note {
            display: none;
        }

        .dashboard-kpi .text-\[1\.3rem\] {
            font-size: 1.28rem !important;
            line-height: 1.25;
        }

        .dashboard-grid {
            display: grid;
            gap: 18px;
        }

        .dashboard-panel {
            background: #ffffff;
            border: 1px solid #e1e9f3;
            border-radius: 14px;
            padding: 18px;
            box-shadow: 0 10px 22px rgba(52, 91, 132, 0.06);
        }

        .dashboard-panel-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
        }

        .dashboard-panel-title {
            font-size: 15px;
            font-weight: 800;
            color: #20416d;
        }

        .dashboard-panel-note {
            display: none;
            margin-top: 3px;
            font-size: 12px;
            color: #637794;
        }

        .dashboard-link {
            font-size: 12px;
            font-weight: 700;
            color: var(--app-primary);
        }

        .dashboard-overview {
            display: grid;
            gap: 14px;
        }

        .dashboard-summary-row {
            display: grid;
            gap: 12px;
            grid-template-columns: 200px minmax(0, 1fr);
            align-items: stretch;
        }

        .dashboard-summary-card {
            border-radius: 20px;
            padding: 16px;
            background: linear-gradient(180deg, #fafdff 0%, #edf5fb 100%);
            border: 1px solid #dde8f3;
        }

        .dashboard-summary-amount {
            margin-top: 8px;
            font-size: 2rem;
            line-height: 1;
            font-weight: 800;
            color: #17345f;
        }

        .dashboard-summary-mini {
            margin-top: 18px;
            display: grid;
            gap: 10px;
        }

        .dashboard-mini-stat {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 12px;
            color: #617998;
        }

        .dashboard-chart-card {
            border-radius: 20px;
            padding: 16px;
            background: linear-gradient(180deg, #fbfdff 0%, #eef5fb 100%);
            border: 1px solid #dde8f3;
            overflow: hidden;
        }

        .dashboard-chart-tabs {
            display: flex;
            gap: 14px;
            margin-bottom: 12px;
            font-size: 10px;
            font-weight: 700;
            color: #7b90ab;
            text-transform: uppercase;
        }

        .dashboard-chart-tabs .is-active {
            color: var(--app-primary-dark);
        }

        .dashboard-line-chart {
            position: relative;
            height: 220px;
            border-radius: 18px;
            background:
                linear-gradient(to top, rgba(102, 143, 193, 0.1) 1px, transparent 1px) 0 0/100% 44px,
                linear-gradient(to right, rgba(102, 143, 193, 0.1) 1px, transparent 1px) 0 0/52px 100%;
            overflow: hidden;
        }

        .dashboard-line-chart svg {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
        }

        .dashboard-legend {
            margin-top: 14px;
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
            font-size: 12px;
            color: #68809f;
        }

        .dashboard-legend span::before {
            content: '';
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 999px;
            margin-right: 7px;
            vertical-align: -1px;
        }

        .dashboard-legend .legend-a::before {
            background: var(--dash-d);
        }

        .dashboard-legend .legend-b::before {
            background: var(--dash-c);
        }

        .dashboard-legend .legend-c::before {
            background: var(--dash-b);
        }

        .dashboard-analytics {
            min-height: 100%;
            display: flex;
            flex-direction: column;
        }

        .dashboard-donut {
            width: 220px;
            height: 220px;
            margin: 8px auto 0;
            position: relative;
            border-radius: 50%;
            background: conic-gradient(
                var(--donut-a, var(--dash-d)) 0 calc(var(--donut-a-value, 40) * 1%),
                var(--donut-b, var(--dash-c)) calc(var(--donut-a-value, 40) * 1%) calc((var(--donut-a-value, 40) + var(--donut-b-value, 30)) * 1%),
                var(--donut-c, var(--dash-b)) calc((var(--donut-a-value, 40) + var(--donut-b-value, 30)) * 1%) 100%
            );
        }

        .dashboard-donut::after {
            content: '';
            position: absolute;
            inset: 28px;
            border-radius: 50%;
            background: #ffffff;
            box-shadow: inset 0 0 0 1px #e3edf6;
        }

        .dashboard-donut-center {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            z-index: 1;
            text-align: center;
        }

        .dashboard-donut-center strong {
            font-size: 2rem;
            line-height: 1;
            font-weight: 800;
            color: #17345f;
        }

        .dashboard-donut-center span {
            margin-top: 6px;
            font-size: 12px;
            color: #7088a6;
        }

        .dashboard-feed {
            display: grid;
            gap: 12px;
        }

        .dashboard-feed-item {
            display: flex;
            gap: 12px;
            align-items: flex-start;
            padding: 14px;
            border-radius: 10px;
            background: #ffffff;
            border: 1px solid #edf2f8;
            box-shadow: 0 6px 16px rgba(31, 59, 104, 0.04);
            transition: all 0.2s ease;
        }

        .dashboard-feed-item:hover {
            box-shadow: 0 8px 20px rgba(31, 59, 104, 0.08);
            border-color: #dde6f0;
        }

        .dashboard-feed-icon {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            flex-shrink: 0;
        }

        .dashboard-feed-icon svg {
            width: 14px;
            height: 14px;
        }

        .dashboard-feed-icon--login {
            background: linear-gradient(135deg, #215fcc 0%, #0f2a5a 100%);
        }

        .dashboard-feed-icon--validation,
        .dashboard-feed-icon--presensi,
        .dashboard-feed-icon--auto {
            background: linear-gradient(135deg, #2f75e8 0%, #153b7a 100%);
        }

        .dashboard-feed-icon--general,
        .dashboard-feed-icon--rejected {
            background: linear-gradient(135deg, #5a94ef 0%, #215fcc 100%);
        }

        .dashboard-feed-icon--approved {
            background: linear-gradient(135deg, #215fcc 0%, #0f2a5a 100%);
        }

        .dashboard-feed-icon--system {
            background: linear-gradient(135deg, #78b2c9 0%, #2f6078 100%);
        }

        .dashboard-feed-icon--kepeg-validation {
            background: linear-gradient(135deg, #315fce 0%, #223d74 100%);
        }

        .dashboard-feed-icon--kepeg-login {
            background: linear-gradient(135deg, #c58a2d 0%, #7b5a27 100%);
        }

        .dashboard-feed-icon--kepeg-system {
            background: linear-gradient(135deg, #78b2c9 0%, #2f6078 100%);
        }

        .dashboard-bars {
            display: grid;
            grid-template-columns: repeat(7, minmax(0, 1fr));
            gap: 10px;
            align-items: end;
            min-height: 206px;
            padding-top: 8px;
        }

        .dashboard-bar-col {
            text-align: center;
        }

        .dashboard-bar-track {
            height: 170px;
            border-radius: 999px;
            background: #deebf7;
            position: relative;
            overflow: hidden;
        }

        .dashboard-bar-fill {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            border-radius: 999px;
            background: linear-gradient(180deg, var(--dash-c) 0%, var(--dash-d) 100%);
        }

        .dashboard-chip {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: 5px 10px;
            font-size: 10px;
            font-weight: 700;
            background: #e7f0fa;
            color: var(--app-primary-dark);
        }

        .dashboard-dual {
            display: grid;
            gap: 18px;
        }

        .dashboard-hero {
            overflow: hidden;
            border: 0;
            border-radius: 28px;
            background: linear-gradient(135deg, #224893 0%, #315fce 52%, #5d87cf 100%);
            color: #ffffff;
            box-shadow: 0 18px 34px rgba(34,72,145,0.18);
        }

        .dashboard-hero-grid {
            display: grid;
            gap: 18px;
            padding: 24px;
            grid-template-columns: 1fr;
        }

        @media (min-width: 768px) {
            .dashboard-hero-grid {
                grid-template-columns: minmax(0, 1.35fr) minmax(280px, 0.65fr);
                align-items: stretch;
            }
        }

        .dashboard-hero-copy {
            min-width: 0;
        }

        .dashboard-hero-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 12px;
            border-radius: 999px;
            background: rgba(255,255,255,.14);
            border: 1px solid rgba(255,255,255,.14);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: rgba(255,255,255,.82);
        }

        .dashboard-hero-title {
            margin-top: 14px;
            font-size: clamp(1.5rem, 4vw, 2.35rem);
            line-height: 1.12;
            font-weight: 900;
            color: #ffffff;
        }

        .dashboard-hero-text {
            margin-top: 10px;
            max-width: 680px;
            font-size: clamp(13px, 2vw, 14px);
            line-height: 1.75;
            color: rgba(239, 246, 255, 0.92);
        }

        .dashboard-hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 18px;
        }

        .dashboard-hero-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            min-height: 44px;
            padding: 11px 16px;
            border-radius: 16px;
            font-size: 13px;
            font-weight: 800;
            line-height: 1;
            transition: transform .18s ease, box-shadow .18s ease, background-color .18s ease;
        }

        .dashboard-hero-action svg {
            width: 17px;
            height: 17px;
            flex-shrink: 0;
        }

        .dashboard-hero-action:hover {
            transform: translateY(-1px);
        }

        .dashboard-hero-action--primary {
            background: #ffffff;
            color: #284f99;
            box-shadow: 0 12px 26px rgba(15, 23, 42, 0.16);
        }

        .dashboard-hero-action--secondary {
            background: rgba(255,255,255,.12);
            color: #ffffff;
            border: 1px solid rgba(255,255,255,.16);
            backdrop-filter: blur(10px);
        }

        .dashboard-hero-metric {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 14px;
            padding: 20px;
            border-radius: 22px;
            border: 1px solid rgba(255,255,255,.14);
            background: rgba(255,255,255,.12);
            backdrop-filter: blur(12px);
            min-height: 100%;
        }

        @media (max-width: 768px) {
            .dashboard-hero-metric {
                min-height: auto;
                padding: 16px;
            }
        }

        .dashboard-hero-metric-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .dashboard-hero-metric-label {
            font-size: 12px;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: rgba(219, 234, 254, 0.92);
        }

        .dashboard-hero-metric-icon {
            width: 42px;
            height: 42px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 16px;
            background: rgba(255,255,255,.18);
            color: #ffffff;
        }

        .dashboard-hero-metric-icon svg {
            width: 20px;
            height: 20px;
        }

        .dashboard-hero-metric-value {
            font-size: clamp(2rem, 4vw, 2.6rem);
            line-height: 1;
            font-weight: 900;
            color: #ffffff;
        }

        .dashboard-hero-metric-note {
            font-size: 13px;
            line-height: 1.65;
            color: rgba(219, 234, 254, 0.9);
        }

        .dashboard-section-card {
            padding: 22px;
            border-radius: 24px;
        }

        @media (max-width: 640px) {
            .dashboard-section-card {
                padding: 16px;
                border-radius: 18px;
            }
        }

        .dashboard-card-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
            margin-bottom: 16px;
        }

        .dashboard-card-head h2 {
            font-size: 1.02rem;
            font-weight: 800;
            color: #0f172a;
        }

        .dashboard-card-head p {
            margin-top: 5px;
            font-size: 13px;
            line-height: 1.6;
            color: #64748b;
        }

        .dashboard-card-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 12px;
            border-radius: 12px;
            background: #eef4ff;
            color: #234997;
            font-size: 12px;
            font-weight: 800;
            white-space: nowrap;
        }

        .dashboard-card-link svg {
            width: 15px;
            height: 15px;
        }

        .dashboard-history-container {
            width: 100%;
        }

        @media (max-width: 640px) {
            .dashboard-hero-grid {
                gap: 16px;
            }

            .dashboard-hero-title {
                font-size: clamp(1.3rem, 2.5vw, 1.8rem);
            }

            .dashboard-hero-text {
                font-size: 13px;
            }

            .dashboard-hero-metric {
                order: -1;
            }

            .dashboard-kpi {
                padding: 14px 16px;
                min-height: auto;
            }

            .dashboard-kpi-icon {
                width: 32px;
                height: 32px;
            }

            .dashboard-kpi-icon svg {
                width: 16px;
                height: 16px;
            }

            .dashboard-kpi-value {
                font-size: 1.1rem !important;
                margin-top: 8px;
            }

            .dashboard-kpi-label {
                font-size: 11px;
                margin-top: 4px;
            }

            .dashboard-kpi-note {
                font-size: 10px;
                margin-top: 3px;
                max-width: 100%;
            }

            .dashboard-section-card {
                padding: 16px;
            }

            .dashboard-feed-item {
                padding: 12px;
                gap: 10px;
            }

            .dashboard-feed-icon {
                width: 32px;
                height: 32px;
                border-radius: 6px;
            }

            .dashboard-feed-icon svg {
                width: 13px;
                height: 13px;
            }
        }

        @media (min-width: 900px) {
            .dashboard-kpis {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }

            .dashboard-hero-grid {
                grid-template-columns: minmax(0, 1.35fr) minmax(280px, 0.65fr);
                align-items: stretch;
            }
        }

        @media (min-width: 1280px) {
            .dashboard-grid {
                grid-template-columns: minmax(0, 1.35fr) 320px;
            }

            .dashboard-dual {
                grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.1fr);
            }
        }

        @media (max-width: 900px) {
            .dashboard-summary-row {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .dashboard-head {
                flex-direction: column;
                align-items: flex-start;
            }

            .dashboard-greeting {
                font-size: 1.28rem;
            }

            .dashboard-kpi,
            .dashboard-panel {
                border-radius: 20px;
            }

            .dashboard-donut {
                width: 190px;
                height: 190px;
            }

            .dashboard-bar-track {
                height: 130px;
            }

            .dashboard-hero {
                border-radius: 22px;
            }

            .dashboard-hero-grid,
            .dashboard-section-card {
                padding: 18px;
            }

            .dashboard-hero-actions {
                flex-direction: column;
                gap: 10px;
            }

            .dashboard-hero-action {
                width: 100%;
                justify-content: center;
                min-height: 40px;
                padding: 10px 14px;
                font-size: 12px;
            }

            .dashboard-card-head {
                flex-direction: column;
                align-items: stretch;
                gap: 12px;
            }

            .dashboard-card-link {
                justify-content: center;
                width: 100%;
            }

            .dashboard-feed-item {
                padding: 12px;
                gap: 10px;
                border-radius: 12px;
            }

            .dashboard-feed-icon {
                width: 32px;
                height: 32px;
                min-width: 32px;
                border-radius: 6px;
            }

            .dashboard-feed-icon svg {
                width: 13px;
                height: 13px;
            }

            .dashboard-feed-item .min-w-0.flex-1 > div:first-child {
                flex-direction: column;
                align-items: flex-start;
            }

            .dashboard-feed-item p {
                font-size: 12px;
            }

            .dashboard-kpi {
                min-height: auto;
                padding: 14px 14px;
            }

            .dashboard-kpi-value {
                font-size: 1.1rem !important;
                margin-top: 6px;
            }

            .dashboard-kpi-icon {
                width: 28px;
                height: 28px;
            }

            .dashboard-kpi-icon svg {
                width: 14px;
                height: 14px;
            }

            .dashboard-kpi-label {
                font-size: 10px;
            }

            .dashboard-kpi-note {
                font-size: 9px;
                margin-top: 2px;
            }

            .dashboard-hero-metric-value {
                font-size: clamp(1.8rem, 3.5vw, 2.2rem);
            }

            .table-wrap {
                border-radius: 12px;
            }
        }


        .app-header {
            padding: 14px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            background:
                radial-gradient(circle at top right, rgba(255,255,255,.18), transparent 30%),
                linear-gradient(135deg, #356ddb 0%, #2d5ec3 54%, #224897 100%);
            border: 0;
            border-bottom: 1px solid rgba(90, 132, 220, 0.38);
            position: relative;
            z-index: 100;
            overflow: visible;
            border-radius: 0;
            box-shadow: none;
        }

        .app-header::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: inherit;
            background: linear-gradient(180deg, rgba(255,255,255,.12), rgba(255,255,255,0));
            pointer-events: none;
        }

        .app-header-title {
            margin: 2px 0 0;
            font-size: 1.15rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #ffffff;
            position: relative;
            z-index: 1;
        }

        .app-header-title::before {
            content: '';
            display: inline-block;
            width: 9px;
            height: 9px;
            margin-right: 10px;
            border-radius: 999px;
            background: rgba(255,255,255,.9);
            vertical-align: 1px;
        }

        .app-header-note {
            display: none;
        }

        .app-header-left {
            min-width: 220px;
            flex: 1;
            display: grid;
            gap: 2px;
            position: relative;
            z-index: 1;
        }

        .app-header-meta {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            justify-content: flex-end;
            min-width: 0;
            position: relative;
            z-index: 1;
        }

        .app-header-meta > * {
            max-width: 100%;
        }

        .app-header .btn-soft,
        .app-header .btn-main {
            border-radius: 11px;
            min-height: 42px;
            box-shadow: none;
        }

        .app-header .btn-soft {
            border-color: rgba(255,255,255,.22);
            background: rgba(255,255,255,.14);
            color: #f8fbff;
            backdrop-filter: blur(6px);
        }

        .app-header .btn-soft:hover {
            background: rgba(255,255,255,.22);
            border-color: rgba(255,255,255,.34);
        }

        .app-header .btn-main {
            background: #ffffff;
            color: #21458f;
        }

        .app-header .btn-main:hover {
            background: #eef4ff;
        }

        .top-search {
            flex: 1;
            min-width: 180px;
            max-width: 460px;
            position: relative;
        }

        .top-search svg {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            width: 15px;
            height: 15px;
            color: #4f627e;
        }

        .top-search input {
            width: 100%;
            border: 1px solid rgba(255,255,255,.28);
            border-radius: 999px;
            background: rgba(255,255,255,.96);
            padding: 9px 14px 9px 35px;
            font-size: 13px;
            color: #12233d;
            font-weight: 600;
        }

        .top-search input:focus {
            outline: none;
            border-color: #60a5fa;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, .15);
            background: #ffffff;
        }

        .header-tools {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            position: relative;
            z-index: 110;
            flex-wrap: wrap;
            justify-content: flex-end;
        }

        .tool-icon-btn {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            border: 1px solid rgba(255,255,255,.18);
            background: rgba(255,255,255,.16);
            color: #eef4ff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .tool-icon-btn svg {
            width: 15px;
            height: 15px;
        }

        .notif-menu {
            position: relative;
            display: inline-block;
            flex-shrink: 0;
        }

        .notif-menu > summary {
            list-style: none;
        }

        .notif-menu > summary::-webkit-details-marker {
            display: none;
        }

        .notif-badge {
            position: absolute;
            top: -5px;
            right: -4px;
            min-width: 18px;
            height: 18px;
            border-radius: 999px;
            background: #ef4444;
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #fff;
            line-height: 1;
        }

        .notif-panel {
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            width: 320px;
            max-width: min(92vw, 320px);
            max-height: 360px;
            overflow-y: auto;
            border: 1px solid var(--app-border);
            border-radius: 12px;
            background: #ffffff;
            box-shadow: 0 16px 30px rgba(15, 23, 42, 0.14);
            z-index: 999;
            display: none;
        }
        .notif-menu[open] .notif-panel {
            display: block;
        }


        .notif-panel-header {
            padding: 10px 12px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            position: sticky;
            top: 0;
            background: #ffffff;
            z-index: 1;
        }

        .notif-panel-title {
            font-size: 12px;
            font-weight: 800;
            color: #17345f;
        }

        .notif-readall-btn {
            font-size: 10px;
            font-weight: 700;
            color: #2563eb;
            background: transparent;
            border: 0;
            cursor: pointer;
            padding: 0;
        }

        .notif-item {
            width: 100%;
            text-align: left;
            border: 0;
            background: transparent;
            padding: 10px 12px;
            border-bottom: 1px solid #f1f5f9;
            cursor: pointer;
        }

        .notif-item:hover {
            background: #f8fbff;
        }

        .notif-item.unread {
            background: #eef4ff;
        }

        .notif-item-title {
            font-size: 12px;
            font-weight: 700;
            color: #17345f;
            margin: 0 0 4px;
        }

        .notif-item-msg {
            font-size: 12px;
            color: #455a78;
            margin: 0;
        }

        .notif-item-time {
            font-size: 10px;
            color: #64748b;
            margin-top: 5px;
            display: block;
        }

        .notif-empty {
            padding: 16px 12px;
            font-size: 12px;
            color: #64748b;
            text-align: center;
        }
        @media (max-width: 640px) {
            .notif-panel {
                width: 300px;
                right: -6px;
            }
        }


        .user-chip {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 8px 12px;
            border-radius: 999px;
            border: 1px solid rgba(255,255,255,.20);
            background: rgba(255,255,255,.14);
            max-width: 100%;
            color: #f8fbff;
        }

        .user-chip .leading-tight p:first-child {
            color: #ffffff;
        }

        .user-chip .leading-tight p:last-child {
            color: rgba(232, 241, 255, 0.86);
        }

        .user-menu {
            position: relative;
            flex-shrink: 0;
        }

        .user-menu > summary {
            list-style: none;
        }

        .user-menu > summary::-webkit-details-marker {
            display: none;
        }

        .user-menu-card {
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            width: min(92vw, 250px);
            border-radius: 16px;
            border: 1px solid #d8e4f6;
            background: #ffffff;
            box-shadow: 0 14px 28px rgba(15, 23, 42, 0.16);
            overflow: hidden;
            z-index: 999;
            animation: rise-in .18s ease;
        }

        .user-menu-links {
            display: grid;
            gap: 4px;
            padding: 10px;
        }

        .user-menu-link,
        .user-menu-submit {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 10px;
            border: 0;
            border-radius: 10px;
            background: transparent;
            color: #22345d;
            font-size: 14px;
            font-weight: 700;
            text-align: left;
            transition: background .18s ease, color .18s ease;
        }

        .user-menu-link:hover,
        .user-menu-submit:hover {
            background: #f2f6fd;
            color: #21458f;
        }

        .user-menu-submit.is-logout {
            color: #c03636;
        }

        .user-menu-submit.is-logout:hover {
            background: #fef2f2;
            color: #a61b1b;
        }

        .user-menu-link svg,
        .user-menu-submit svg {
            width: 17px;
            height: 17px;
            flex-shrink: 0;
        }


        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: linear-gradient(145deg, #ffffff, #d9e6ff);
            color: #24488f;
            font-size: 13px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .app-content {
            padding: 16px 18px 18px;
            overflow-y: auto;
            min-width: 0;
            background: linear-gradient(180deg, #f9fbfe 0%, #f4f7fc 100%);
        }

        .app-content > *,
        .app-content .grid,
        .app-content .flex,
        .app-content form,
        .app-content .panel {
            min-width: 0;
        }

        .app-content img,
        .app-content svg,
        .app-content canvas {
            max-width: 100%;
        }

        .app-content .overflow-x-auto {
            max-width: 100%;
            -webkit-overflow-scrolling: touch;
        }

        .theme-menu {
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            min-width: 190px;
            border: 1px solid var(--app-border);
            border-radius: 16px;
            background: #ffffff;
            box-shadow: 0 16px 30px rgba(15, 23, 42, 0.14);
            padding: 8px;
            display: none;
            z-index: 999;
        }

        .theme-menu.is-open {
            display: block;
        }

        .theme-menu-title {
            padding: 6px 8px 8px;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: var(--app-muted);
        }

        .theme-option {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 10px;
            border: 0;
            background: transparent;
            border-radius: 11px;
            padding: 10px 12px;
            font-size: 13px;
            font-weight: 700;
            color: var(--app-text);
            cursor: pointer;
            text-align: left;
        }

        .theme-option:hover {
            background: #f3f7ff;
        }

        .theme-option.is-active {
            background: #e8f0ff;
            color: var(--app-primary-dark);
        }

        .theme-option svg {
            width: 14px;
            height: 14px;
            flex-shrink: 0;
        }

        .theme-chip-wrap {
            position: relative;
        }

        .user-chip {
            cursor: pointer;
        }

        .user-chip:focus-visible {
            outline: 3px solid rgba(79, 111, 220, 0.22);
            outline-offset: 2px;
        }

        .table-wrap {
            border: 1px solid #e3eaf4;
            border-radius: 14px;
            overflow-x: auto;
            overflow-y: hidden;
            background: #ffffff;
            box-shadow: 0 10px 24px rgba(47, 96, 120, 0.06);
            -webkit-overflow-scrolling: touch;
        }

        body.theme-dark .app-sidebar,
        body.theme-dark .panel,
        body.theme-dark .theme-menu,
        body.theme-dark .notif-panel,
        body.theme-dark .table-wrap {
            background: var(--app-card);
            border-color: var(--app-border);
            box-shadow: 0 14px 28px rgba(0, 0, 0, 0.28);
        }

        body.theme-dark .app-header {
            background:
                radial-gradient(circle at top right, rgba(255,255,255,.12), transparent 30%),
                linear-gradient(135deg, #2a57b8 0%, #234997 56%, #1a3369 100%);
            border-color: rgba(103, 137, 214, 0.4);
            box-shadow: 0 18px 34px rgba(0, 0, 0, 0.26);
        }

        body.theme-dark .dashboard-card-head h2 {
            color: #edf4ff;
        }

        body.theme-dark .dashboard-card-head p {
            color: #a8b8cf;
        }

        body.theme-dark .dashboard-card-link {
            background: #172742;
            color: #d8e7ff;
        }

        body.theme-dark .app-sidebar {
            background: linear-gradient(180deg, #14213a 0%, #0f1a30 100%);
            border-color: #243552;
            box-shadow: 0 18px 34px rgba(0, 0, 0, 0.34);
        }

        body.theme-dark .app-brand,
        body.theme-dark .dashboard-badge,
        body.theme-dark .tool-icon-btn,
        body.theme-dark .user-chip,
        body.theme-dark .notif-panel-header,
        body.theme-dark .notif-item,
        body.theme-dark .top-search input,
        body.theme-dark .app-input,
        body.theme-dark .app-select,
        body.theme-dark .app-textarea,
        body.theme-dark .btn-soft,
        body.theme-dark .theme-option:hover,
        body.theme-dark .theme-option.is-active {
            background: var(--app-surface-soft);
            border-color: #2a3d59;
            color: #e6edf8;
        }

        body.theme-dark .app-label {
            color: #b8c7df;
        }

        body.theme-dark .user-menu-card {
            background: var(--app-card);
            border-color: var(--app-border);
            box-shadow: 0 14px 28px rgba(0, 0, 0, 0.28);
        }

        body.theme-dark .user-menu-link,
        body.theme-dark .user-menu-submit {
            color: #d7e4f7;
        }


        body.theme-dark .user-menu-link,
        body.theme-dark .user-menu-submit {
            color: #d7e4f7;
        }

        body.theme-dark .app-brand-text,
        body.theme-dark .app-header-title,
        body.theme-dark .dashboard-panel-title,
        body.theme-dark .notif-panel-title,
        body.theme-dark .text-slate-800,
        body.theme-dark .text-slate-700,
        body.theme-dark .font-semibold.text-slate-900,
        body.theme-dark .font-medium.text-slate-900,
        body.theme-dark .text-gray-900,
        body.theme-dark .text-gray-800,
        body.theme-dark .text-gray-700,
        body.theme-dark .text-slate-900 {
            color: #e6edf8 !important;
        }

        body.theme-dark .app-header-note,
        body.theme-dark .dashboard-caption,
        body.theme-dark .dashboard-panel-note,
        body.theme-dark .text-gray-600,
        body.theme-dark .text-gray-500,
        body.theme-dark .text-slate-500,
        body.theme-dark .text-slate-400,
        body.theme-dark .text-slate-300,
        body.theme-dark .text-slate-600,
        body.theme-dark .text-xs.text-slate-500,
        body.theme-dark .text-sm.text-slate-500 {
            color: #9baac2 !important;
        }

        body.theme-dark .app-nav-link,
        body.theme-dark .app-nav-sublink,
        body.theme-dark .tool-icon-btn,
        body.theme-dark .logout-btn,
        body.theme-dark .notif-readall-btn,
        body.theme-dark .text-blue-600,
        body.theme-dark .text-blue-500,
        body.theme-dark .text-indigo-600,
        body.theme-dark .text-blue-700 {
            color: #c9d8ff !important;
        }

        body.theme-dark .app-input::placeholder,
        body.theme-dark input::placeholder,
        body.theme-dark textarea::placeholder {
            color: #8ea2c2 !important;
        }

        body.theme-dark .app-nav-link:hover,
        body.theme-dark .app-nav-sublink:hover,
        body.theme-dark .notif-item:hover {
            background: rgba(255,255,255,.05);
        }

        body.theme-dark .app-nav-link.is-active,
        body.theme-dark .app-nav-sublink.is-active {
            background: linear-gradient(90deg, #23395e, #1c3455);
            color: #9fb6ff !important;
            box-shadow: inset 0 0 0 1px #30486f;
        }

        body.theme-dark .app-nav-section + .app-nav-section {
            border-top-color: rgba(94, 124, 170, 0.28);
        }

        body.theme-dark .app-nav-section-title {
            color: #7f98c5;
        }

        body.theme-dark .user-avatar {
            background: linear-gradient(145deg, #4f6fce, #7fb0e5);
            color: #f8fbff;
        }

        body.theme-dark .dashboard-feed-item,
        body.theme-dark .notif-item.unread {
            background: #16243b;
            border-color: #243550;
        }

        body.theme-dark .app-table thead th {
            background: linear-gradient(180deg, #33518d 0%, #243c6b 100%);
            border-bottom-color: #1b2f55;
        }

        body.theme-dark .app-table tbody td,
        body.theme-dark .app-table tbody tr:nth-child(even) td {
            background: #111b2f;
            border-bottom-color: #20304a;
            color: #dbe6f7;
        }

        body.theme-dark .app-table tbody tr:hover td {
            background: #17263e;
        }

        body.theme-dark .dashboard-panel,
        body.theme-dark .dashboard-summary-card,
        body.theme-dark .dashboard-chart-card,
        body.theme-dark .dashboard-feed-item,
        body.theme-dark .app-table-footer,
        body.theme-dark .table-wrap > .app-table-footer,
        body.theme-dark .app-pagination-btn,
        body.theme-dark .time-picker-popover {
            background: var(--app-surface-soft);
            border-color: #243550;
        }

        body.theme-dark .dashboard-summary-card,
        body.theme-dark .dashboard-chart-card,
        body.theme-dark .dashboard-feed-item {
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.03);
        }

        body.theme-dark .dashboard-summary-amount,
        body.theme-dark .dashboard-donut-center strong,
        body.theme-dark .time-picker-option,
        body.theme-dark .time-picker-trigger,
        body.theme-dark .app-pagination-btn:hover {
            color: #edf4ff;
        }

        body.theme-dark .dashboard-mini-stat,
        body.theme-dark .dashboard-legend,
        body.theme-dark .dashboard-donut-center span,
        body.theme-dark .time-picker-placeholder,
        body.theme-dark .app-pagination-btn {
            color: #9fb1cc;
        }

        body.theme-dark .dashboard-donut::after {
            background: var(--app-card);
            box-shadow: inset 0 0 0 1px #243550;
        }

        body.theme-dark .dashboard-bar-track {
            background: #22344f;
        }

        body.theme-dark .dashboard-chip {
            background: rgba(111, 147, 255, 0.16);
            color: #c9d8ff;
        }

        body.theme-dark .app-pagination-btn.is-disabled {
            background: #142239;
            border-color: #243550;
            color: #6f84a5;
        }

        body.theme-dark .app-alert.success {
            background: rgba(16, 185, 129, 0.16);
            border-color: rgba(52, 211, 153, 0.28);
            color: #86efac;
        }

        body.theme-dark .app-alert.error {
            background: rgba(239, 68, 68, 0.14);
            border-color: rgba(248, 113, 113, 0.28);
            color: #fca5a5;
        }

        body.theme-dark .app-alert.warn {
            background: rgba(245, 158, 11, 0.14);
            border-color: rgba(251, 191, 36, 0.28);
            color: #fcd34d;
        }

        body.theme-dark .time-picker-trigger {
            border-color: #2a3d59;
            background: linear-gradient(180deg, #16243b, #122036);
            box-shadow: inset 0 1px 0 rgba(255,255,255,.03);
        }

        body.theme-dark .time-picker.is-open .time-picker-trigger,
        body.theme-dark .time-picker-trigger:hover {
            border-color: #41608d;
            background: #17263e;
        }

        body.theme-dark .time-picker-list + .time-picker-list {
            border-left-color: #243550;
        }

        body.theme-dark .time-picker-option:hover {
            background: #20314b;
        }

        body.theme-dark .time-picker-done {
            background: rgba(111, 147, 255, 0.14);
            color: #cfe0ff;
        }

        body.theme-dark [class~="bg-white"],
        body.theme-dark [class*=" bg-white"],
        body.theme-dark [class^="bg-white"] {
            background-color: var(--app-card) !important;
        }

        body.theme-dark [class*="bg-slate-50"],
        body.theme-dark [class*="bg-slate-100"],
        body.theme-dark [class*="bg-blue-50"],
        body.theme-dark [class*="bg-emerald-50"],
        body.theme-dark [class*="bg-rose-50"],
        body.theme-dark [class*="bg-amber-50"] {
            background-color: var(--app-surface-soft) !important;
        }

        body.theme-dark [class*="border-slate-100"],
        body.theme-dark [class*="border-slate-200"],
        body.theme-dark [class*="border-blue-100"],
        body.theme-dark [class*="border-blue-200"],
        body.theme-dark [class*="border-emerald-100"],
        body.theme-dark [class*="border-emerald-200"],
        body.theme-dark [class*="border-rose-100"],
        body.theme-dark [class*="border-rose-200"],
        body.theme-dark [class*="border-amber-100"],
        body.theme-dark [class*="border-amber-200"] {
            border-color: #2b3d59 !important;
        }

        body.theme-dark [class*="text-emerald-700"] {
            color: #6ee7b7 !important;
        }

        body.theme-dark [class*="text-blue-700"],
        body.theme-dark [class*="text-indigo-700"] {
            color: #93c5fd !important;
        }

        body.theme-dark [class*="text-rose-700"] {
            color: #fda4af !important;
        }

        body.theme-dark [class*="text-amber-700"],
        body.theme-dark [class*="text-amber-800"] {
            color: #fcd34d !important;
        }

        body.theme-dark [class*="from-slate-50"],
        body.theme-dark [class*="to-white"] {
            --tw-gradient-from: #16243b var(--tw-gradient-from-position) !important;
            --tw-gradient-to: rgb(22 36 59 / 0) var(--tw-gradient-to-position) !important;
            --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to) !important;
        }

        body.theme-dark [class*="from-slate-50"][class*="to-white"] {
            background-image: linear-gradient(to bottom right, #16243b, #101a2d) !important;
        }

        .app-table {
            width: 100%;
            min-width: 720px;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 13px;
            color: var(--app-text);
            overflow: hidden;
        }

        .app-table thead th {
            background: linear-gradient(180deg, #5f87db 0%, #315fce 100%);
            color: #f8fbff;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .06em;
            font-size: 10px;
            padding: 16px 18px;
            border-bottom: 1px solid #294e96;
            white-space: nowrap;
            position: relative;
            box-shadow: inset -1px 0 0 rgba(255,255,255,.14);
        }

        .app-table thead th:last-child {
            box-shadow: none;
        }

        .app-table thead th:first-child {
            border-top-left-radius: 12px;
        }

        .app-table thead th:last-child {
            border-top-right-radius: 12px;
        }

        .app-table tbody td {
            padding: 17px 18px;
            border-bottom: 1px solid #dbe6f4;
            vertical-align: middle;
            color: #183153;
            transition: background-color .18s ease, color .18s ease;
            background: #ffffff;
        }

        .app-table tbody tr:nth-child(even) td {
            background: #ffffff;
        }

        .app-table tbody tr:hover {
            background: #f6f9ff;
        }

        .app-table tbody tr:hover td {
            background: #f6f9ff;
        }

        .app-table tbody tr:last-child td {
            border-bottom: 0;
        }

        .app-table tbody td:first-child,
        .app-table thead th:first-child {
            padding-left: 18px;
        }

        .app-table tbody td:last-child,
        .app-table thead th:last-child {
            padding-right: 18px;
        }

        .app-table tbody td strong,
        .app-table tbody td b {
            color: #17345f;
            font-weight: 800;
        }

        .app-table tbody td .text-slate-500,
        .app-table tbody td .text-slate-600 {
            color: #7386a5 !important;
        }

        .app-table tbody td .font-semibold {
            font-weight: 700;
        }

        .table-actions {
            text-align: center;
            white-space: nowrap;
        }

        .table-actions > * {
            vertical-align: middle;
        }

        .table-actions .inline,
        .table-actions .inline-flex,
        .table-actions a,
        .table-actions button {
            margin-left: 2px;
            margin-right: 2px;
        }

        .app-table tbody td .inline-flex.rounded-full {
            box-shadow: inset 0 0 0 1px rgba(255,255,255,.35);
            border-radius: 999px;
            padding: 7px 14px;
            font-size: 12px;
            font-weight: 700;
        }

        .icon-btn {
            width: 30px;
            height: 30px;
            border-radius: 7px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: .2s ease;
            box-shadow: 0 4px 10px rgba(15, 23, 42, 0.06);
        }

        .icon-btn:hover {
            transform: translateY(-1px);
        }

        .icon-btn.edit {
            background: #e7f0fa;
            color: #2f69d8;
            border: 1px solid #cfe0ff;
        }

        .icon-btn.view {
            background: #edf5fb;
            color: #3b82f6;
            border: 1px solid #d5e5ff;
        }

        .icon-btn.approve {
            background: #eefbf3;
            color: #16a34a;
            border: 1px solid #ccefd9;
        }

        .icon-btn.reject {
            background: #fff1f2;
            color: #e11d48;
            border: 1px solid #ffd5dd;
        }

        .icon-btn.delete {
            background: #fff0f0;
            color: #e16060;
            border: 1px solid #ffd7d7;
        }

        @media (max-width: 768px) {
            .table-wrap {
                border-radius: 11px;
            }

            .app-table {
                font-size: 12px;
            }

            .app-table thead th {
                font-size: 10px;
                letter-spacing: .06em;
                padding: 11px 13px;
            }

            .app-table tbody td {
                padding: 11px 13px;
            }
        }

        .btn-main {
            background: var(--app-primary);
            color: #fff;
            border-radius: 10px;
            padding: 9px 14px;
            font-size: 13px;
            font-weight: 700;
            transition: .2s ease;
            box-shadow: 0 10px 18px rgba(49, 95, 206, 0.16);
        }

        .btn-main:hover {
            background: var(--app-primary-dark);
        }

        .btn-soft {
            border-radius: 10px;
            border: 1px solid #d7e0ec;
            background: #ffffff;
            color: #42526b;
            padding: 9px 14px;
            font-size: 13px;
            font-weight: 700;
        }

        .panel .btn-main,
        .panel .btn-soft {
            min-height: 38px;
        }

        .app-label {
            display: block;
            margin-bottom: 6px;
            font-size: 12px;
            font-weight: 700;
            color: #334a68;
        }

        .app-input,
        .app-select,
        .app-textarea {
            width: 100%;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            background: #f8fbff;
            padding: 10px 12px;
            font-size: 13px;
            color: #12233d;
            transition: .2s ease;
        }

        .app-input::placeholder,
        .app-textarea::placeholder {
            color: #6e809b;
        }

        .app-input:focus,
        .app-select:focus,
        .app-textarea:focus {
            outline: none;
            border-color: #60a5fa;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, .15);
            background: #ffffff;
        }

        .app-time-select {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            min-height: 52px;
            border-radius: 12px;
            border-color: #bfd1ea;
            background-color: #f7fbff;
            background-image:
                linear-gradient(180deg, rgba(255,255,255,.95), rgba(241,247,255,.95)),
                url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='%23315fce' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
            background-repeat: no-repeat, no-repeat;
            background-position: 0 0, right 16px center;
            background-size: auto, 18px;
            padding: 12px 46px 12px 14px;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: .01em;
            color: #183153;
            box-shadow: inset 0 1px 0 rgba(255,255,255,.75);
            cursor: pointer;
        }

        .app-time-select:hover {
            border-color: #9eb8df;
            background-color: #ffffff;
        }

        .app-time-select:focus {
            border-color: #60a5fa;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, .15), 0 8px 18px rgba(49, 95, 206, 0.08);
            background-color: #ffffff;
        }

        .time-picker {
            position: relative;
        }

        .time-picker-trigger {
            width: 100%;
            min-height: 42px;
            border: 1px solid #bfd1ea;
            border-radius: 11px;
            background: linear-gradient(180deg, rgba(255,255,255,.96), rgba(241,247,255,.92));
            padding: 8px 36px 8px 11px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 14px;
            font-weight: 700;
            color: #183153;
            box-shadow: inset 0 1px 0 rgba(255,255,255,.8);
            cursor: pointer;
            transition: .2s ease;
        }

        .time-picker-trigger::after {
            content: '';
            position: absolute;
            right: 11px;
            top: 50%;
            width: 14px;
            height: 14px;
            transform: translateY(-50%);
            background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%23315fce' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E") center/16px no-repeat;
            pointer-events: none;
        }

        .time-picker.is-open .time-picker-trigger,
        .time-picker-trigger:hover {
            border-color: #9eb8df;
            background: #ffffff;
        }

        .time-picker.is-open .time-picker-trigger,
        .time-picker-trigger:focus-visible {
            outline: none;
            border-color: #60a5fa;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, .15), 0 8px 18px rgba(49, 95, 206, 0.08);
        }

        .time-picker-placeholder {
            color: #6c7f99;
            font-weight: 600;
        }

        .time-picker-label {
            display: inline-flex;
            align-items: center;
            min-height: 1.2em;
        }

        .time-picker-popover {
            position: absolute;
            left: 0;
            top: calc(100% + 6px);
            z-index: 30;
            width: min(188px, 100%);
            border-radius: 12px;
            border: 1px solid #c7d7ee;
            background: #ffffff;
            box-shadow: 0 18px 34px rgba(29, 60, 109, 0.16);
            overflow: hidden;
        }

        .time-picker-popover[hidden] {
            display: none;
        }

        .time-picker-head {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 5px;
            padding: 7px 7px 0;
        }

        .time-picker-current {
            border-radius: 9px;
            background: linear-gradient(180deg, #2f73e7, #2460cb);
            color: #ffffff;
            font-size: 0.92rem;
            font-weight: 800;
            text-align: center;
            padding: 6px 5px;
            box-shadow: inset 0 1px 0 rgba(255,255,255,.24);
        }

        .time-picker-columns {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1px;
            padding: 7px 5px 5px;
        }

        .time-picker-list {
            max-height: 180px;
            overflow-y: auto;
            padding: 2px;
            scrollbar-width: thin;
            scrollbar-color: #9db7e3 transparent;
        }

        .time-picker-list::-webkit-scrollbar {
            width: 6px;
        }

        .time-picker-list::-webkit-scrollbar-thumb {
            background: #9db7e3;
            border-radius: 999px;
        }

        .time-picker-option {
            width: 100%;
            border: 0;
            background: transparent;
            border-radius: 7px;
            padding: 6px 5px;
            font-size: 0.98rem;
            font-weight: 700;
            line-height: 1;
            color: #17345f;
            cursor: pointer;
            transition: .18s ease;
        }

        .time-picker-option:hover {
            background: #eef4ff;
        }

        .time-picker-option.is-selected {
            background: linear-gradient(180deg, #2f73e7, #2460cb);
            color: #ffffff;
            box-shadow: inset 0 1px 0 rgba(255,255,255,.22);
        }

        .time-picker-list + .time-picker-list {
            border-left: 1px solid #edf3fb;
            padding-left: 3px;
        }

        .time-picker-footer {
            display: flex;
            justify-content: flex-end;
            padding: 0 7px 7px;
        }

        .time-picker-done {
            border: 0;
            border-radius: 999px;
            background: #e9f1ff;
            color: #275fc6;
            font-size: 10px;
            font-weight: 800;
            padding: 7px 10px;
            cursor: pointer;
        }

        .app-alert {
            border-radius: 11px;
            padding: 11px 14px;
            font-size: 13px;
            font-weight: 600;
            border: 1px solid transparent;
        }

        .app-table-footer {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 18px;
            border-top: 1px solid #dbe6f4;
            background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
            overflow-x: hidden;
            max-width: 100%;
            box-sizing: border-box;
        }

        .table-wrap + .app-table-footer,
        .pegawai-report-table-wrap + .app-table-footer,
        .preview-table-wrap + .app-table-footer {
            border: 1px solid #dbe6f4;
            border-top: 0;
            border-radius: 0 0 14px 14px;
            margin-top: -1px;
        }

        .app-pagination {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            justify-content: flex-end;
            width: 100%;
            max-width: 100%;
        }

        .app-pagination-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 0;
            min-height: 38px;
            padding: 8px 14px;
            border-radius: 12px;
            border: 1px solid #d5dfed;
            background: #ffffff;
            color: #7b8799;
            font-size: 13px;
            font-weight: 700;
            box-shadow: 0 8px 18px rgba(148, 163, 184, 0.08);
            transition: .18s ease;
            white-space: nowrap;
        }

        .app-pagination-btn:hover {
            transform: translateY(-1px);
            border-color: #bfd1ea;
            color: #4b5b75;
            background: #fdfefe;
        }

        .app-pagination-btn.is-disabled {
            opacity: .72;
            cursor: not-allowed;
            pointer-events: none;
            box-shadow: none;
            background: #ffffff;
        }

        .app-pagination-current {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 40px;
            height: 40px;
            padding: 0 12px;
            border-radius: 12px;
            background: linear-gradient(180deg, #4177ef 0%, #2f65e2 100%);
            color: #ffffff;
            font-size: 14px;
            font-weight: 800;
            box-shadow: 0 12px 22px rgba(47, 101, 226, 0.28);
        }

        @media (max-width: 640px) {
            .app-table-footer {
                flex-direction: column;
                align-items: stretch;
                justify-content: center;
                padding: 16px;
            }

            .app-table-footer > p {
                width: 100%;
                text-align: center;
                margin: 0;
            }

            .app-pagination {
                justify-content: center;
                gap: 8px;
            }

            .app-pagination-btn {
                flex: 1 1 140px;
                max-width: 160px;
                min-height: 40px;
                padding: 9px 14px;
                font-size: 13px;
            }

            .app-pagination-current {
                min-width: 44px;
                height: 44px;
                border-radius: 14px;
                font-size: 14px;
            }
        }

        .app-alert.success {
            background: #ecfdf3;
            border-color: #bbf7d0;
            color: #15803d;
        }

        .app-alert.error {
            background: #fef2f2;
            border-color: #fecaca;
            color: #b91c1c;
        }

        .app-alert.warn {
            background: #fffbeb;
            border-color: #fde68a;
            color: #b45309;
        }

        .icon-btn svg {
            width: 14px;
            height: 14px;
        }

        .logout-btn {
            width: 100%;
            border-radius: 12px;
            background: transparent;
            color: #ef4444;
            font-size: 13px;
            font-weight: 700;
            padding: 12px 10px;
            display: inline-flex;
            align-items: center;
            justify-content: flex-start;
            gap: 10px;
            border: 1px solid transparent;
        }

        .logout-btn:hover {
            background: #fef2f2;
            border-color: #fecaca;
            color: #dc2626;
        }

        .logout-btn svg {
            width: 18px;
            height: 18px;
            flex-shrink: 0;
        }

        @keyframes rise-in {
            from {
                opacity: 0;
                transform: translateY(4px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 1024px) {
            .app-shell {
                padding: 10px;
            }

            .app-sidebar {
                width: 86px;
                padding: 10px 8px;
                border-radius: 24px 0 0 24px;
            }

            .app-sidebar::before {
                margin: -10px -8px 10px;
            }

            .app-brand-text,
            .app-nav-link span:last-child,
            .logout-label {
                display: none;
            }

            .app-nav-link {
                justify-content: center;
            }
        }

        @media (max-width: 768px) {
            .app-shell {
                flex-direction: column;
                gap: 12px;
                padding: 12px;
            }

            .sidebar-backdrop {
                display: block;
                position: fixed;
                inset: 0;
                background: rgba(15, 23, 42, 0.45);
                opacity: 0;
                pointer-events: none;
                transition: opacity .2s ease;
                z-index: 140;
                backdrop-filter: blur(2px);
            }

            body.sidebar-open .sidebar-backdrop {
                opacity: 1;
                pointer-events: auto;
            }

            .app-mobile-toggle {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 42px;
                height: 42px;
                border-radius: 14px;
                border: 1px solid rgba(255,255,255,.24);
                background: rgba(255,255,255,.92);
                color: #24488f;
                box-shadow: 0 10px 22px rgba(15, 23, 42, 0.12);
                flex-shrink: 0;
            }

            .app-mobile-toggle svg,
            .app-sidebar-close svg {
                width: 18px;
                height: 18px;
            }

            .app-sidebar {
                width: min(86vw, 320px);
                max-width: 320px;
                border-radius: 0 22px 22px 0;
                position: fixed;
                top: 0;
                left: 0;
                bottom: 0;
                height: 100dvh;
                min-height: 100dvh;
                z-index: 150;
                transform: translateX(-100%);
                transition: transform .24s ease;
                padding: 14px;
                overflow-y: auto;
                overflow-x: hidden;
                box-shadow: 0 24px 40px rgba(15, 23, 42, 0.18);
            }

            .app-sidebar::before {
                margin: -14px -14px 12px;
                border-radius: 0 22px 18px 0;
            }

            .app-brand-text,
            .app-nav-link span:last-child,
            .logout-label {
                display: initial;
            }

            .app-nav-link {
                justify-content: flex-start;
            }

            .app-nav-link.with-arrow {
                justify-content: space-between;
            }

            body.sidebar-open .app-sidebar {
                transform: translateX(0);
            }

            .app-sidebar-close {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 38px;
                height: 38px;
                border-radius: 11px;
                border: 1px solid rgba(140, 173, 230, 0.45);
                background: rgba(255,255,255,.7);
                color: #35507d;
                flex-shrink: 0;
            }

            .app-nav {
                display: flex;
                flex-direction: column;
                gap: 5px;
            }

            .app-nav-section-title {
                display: block;
            }

            .app-header {
                flex-direction: column;
                align-items: stretch;
                gap: 12px;
                padding: 14px 16px;
                border-radius: 20px;
                border: 1px solid rgba(90, 132, 220, 0.36);
                box-shadow: 0 14px 28px rgba(33, 69, 143, 0.14);
            }

            .app-header-left {
                min-width: 0;
                display: grid;
                grid-template-columns: 42px minmax(0, 1fr);
                align-items: center;
                column-gap: 12px;
                row-gap: 2px;
            }

            .app-mobile-toggle {
                grid-column: 1;
                grid-row: 1 / span 2;
                align-self: start;
            }

            .app-header-title {
                margin: 0;
                font-size: 1.04rem;
                line-height: 1.25;
                grid-column: 2;
                grid-row: 1;
            }

            .app-header-title::before {
                display: none;
            }

            .app-header-note {
                display: block;
                margin: 2px 0 0;
                font-size: 12px;
                line-height: 1.45;
                color: rgba(226, 236, 255, 0.84);
                grid-column: 2;
                grid-row: 2;
            }

            .app-header-meta {
                width: 100%;
                justify-content: flex-end;
                gap: 10px;
            }

            .header-tools {
                width: 100%;
                margin-left: 0;
                justify-content: flex-end;
                gap: 10px;
            }

            .user-menu {
                flex: 0 1 auto;
                min-width: 0;
            }

            .user-menu-card {
                width: min(88vw, 250px);
                right: 0;
            }

            .user-chip {
                flex: 0 1 auto;
                min-width: 0;
                max-width: min(72vw, 232px);
                justify-content: flex-start;
                min-height: 44px;
                padding: 7px 10px 7px 8px;
                border-radius: 18px;
                gap: 9px;
            }

            .user-chip .leading-tight {
                min-width: 0;
                overflow: hidden;
            }

            .user-chip .leading-tight p:first-child {
                font-size: 14px;
            }

            .user-chip .leading-tight p:last-child {
                font-size: 11px;
            }

            .user-chip .leading-tight p {
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .user-avatar {
                width: 34px;
                height: 34px;
                font-size: 13px;
            }

            .tool-icon-btn {
                width: 44px;
                height: 44px;
                border-radius: 16px;
            }

            .notif-panel {
                position: fixed;
                top: calc(env(safe-area-inset-top, 0px) + 84px);
                left: 50%;
                right: auto;
                bottom: auto;
                transform: translateX(-50%);
                width: min(92vw, 340px);
                max-width: min(92vw, 340px);
                max-height: min(55vh, 420px);
            }

            .theme-menu {
                position: fixed;
                left: 12px;
                right: 12px;
                top: auto;
                width: auto;
                max-width: none;
                bottom: 16px;
            }

            .top-search {
                width: 100%;
                max-width: none;
            }

            .app-content {
                padding: 4px 0 14px;
                overflow: visible;
                background: transparent;
            }

            .panel {
                border-radius: 18px;
            }

            .table-wrap {
                border-radius: 11px;
            }

            .app-table {
                min-width: 640px;
            }

            .app-main {
                border-left: 1px solid #d8e3f2;
                border-radius: 24px;
            }
        }
        @media (max-width: 640px) {
            .app-shell {
                padding: 10px;
            }

            .app-header {
                padding: 13px 14px;
                gap: 10px;
            }

            .app-header-left {
                column-gap: 10px;
            }

            .app-header-title {
                font-size: 1rem;
                line-height: 1.3;
            }

            .app-header-note {
                font-size: 11px;
            }

            .header-tools {
                gap: 8px;
            }

            .user-chip {
                max-width: min(68vw, 210px);
                padding-right: 9px;
            }

            .user-chip .leading-tight p:last-child {
                display: none;
            }

            .app-content {
                padding-bottom: 12px;
            }

            .app-table {
                min-width: 560px;
                font-size: 12px;
            }

            .app-table thead th {
                padding: 10px 12px;
            }

            .app-table tbody td {
                padding: 10px 12px;
            }
        }
    </style>
</head>
<body>
@php
    $user = auth()->user();
    $role = $user->role ?? null;
    $appNotifications = collect();
    $unreadCount = 0;
    if ($user && \Illuminate\Support\Facades\Schema::hasTable('app_notifications')) {
        $appNotifications = $user->appNotifications()->latest()->limit(8)->get();
        $unreadCount = $user->appNotifications()->where('is_read', false)->count();
    }
@endphp

<div class="sidebar-backdrop" data-sidebar-backdrop></div>

<div class="app-shell">
    <aside class="app-sidebar" id="appSidebar">
        <div class="app-sidebar-head">
            <div class="app-brand">
                <img src="{{ asset('images/logo-kominfo (1).png') }}" 
                alt="Logo" 
                class="app-brand-logo">
                <div class="app-brand-text">Presensi Shift</div>
            </div>
            <button type="button" class="app-sidebar-close" id="appSidebarClose" aria-label="Tutup menu">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
            </button>
        </div>

        <nav class="app-nav">
            @auth
                @if($role == 'admin')
                    @php
                        $isUserMenuOpen = request()->routeIs('admin.users.*');
                    @endphp
                    <div class="app-nav-section">
                        <div class="app-nav-section-title">Utama</div>
                        <a href="{{ route('admin.dashboard') }}" class="app-nav-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}"><svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/></svg><span>Dashboard</span></a>
                    </div>

                    <div class="app-nav-section">
                        <div class="app-nav-section-title">Manajemen</div>
                        <button type="button"
                                class="app-nav-link app-nav-toggle with-arrow {{ $isUserMenuOpen ? 'is-active' : '' }}"
                                data-user-menu-toggle
                                aria-expanded="{{ $isUserMenuOpen ? 'true' : 'false' }}"
                                aria-controls="admin-user-submenu">
                            <span class="nav-link-main">
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                <span>Kelola User</span>
                            </span>
                            <svg class="nav-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 15 6-6 6 6"/></svg>
                        </button>
                        <div id="admin-user-submenu" data-user-menu-sub class="app-nav-sub {{ $isUserMenuOpen ? 'is-open' : '' }}">
                            <a href="{{ route('admin.users.role', 'pegawai') }}" class="app-nav-sublink {{ request()->routeIs('admin.users.role') && request()->route('role') === 'pegawai' ? 'is-active' : '' }}">Pegawai</a>
                            <a href="{{ route('admin.users.role', 'atasan') }}" class="app-nav-sublink {{ request()->routeIs('admin.users.role') && request()->route('role') === 'atasan' ? 'is-active' : '' }}">Atasan</a>
                            <a href="{{ route('admin.users.role', 'kepegawaian') }}" class="app-nav-sublink {{ request()->routeIs('admin.users.role') && request()->route('role') === 'kepegawaian' ? 'is-active' : '' }}">Kepegawaian</a>
                        </div>
                        <a href="{{ route('admin.units.index') }}" class="app-nav-link {{ request()->routeIs('admin.units.*') ? 'is-active' : '' }}"><svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 7h18"/><path d="M6 3h12v18H6z"/><path d="M9 11h6"/><path d="M9 15h4"/></svg><span>Unit Kerja</span></a>
                        <a href="{{ route('admin.locations.index') }}" class="app-nav-link {{ request()->routeIs('admin.locations.*') ? 'is-active' : '' }}"><svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21s-6-4.35-6-10a6 6 0 1 1 12 0c0 5.65-6 10-6 10z"/><circle cx="12" cy="11" r="2"/></svg><span>Lokasi Absen</span></a>
                    </div>

                    <div class="app-nav-section">
                        <div class="app-nav-section-title">Shift</div>
                        <a href="{{ route('admin.shift.index') }}" class="app-nav-link {{ request()->routeIs('admin.shift.*') ? 'is-active' : '' }}"><svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg><span>Master Shift</span></a>
                        <a href="{{ route('admin.shift.schedule.index') }}" class="app-nav-link {{ request()->routeIs('admin.shift.schedule.*') ? 'is-active' : '' }}"><svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg><span>Jadwal Shift</span></a>
                    </div>

                    <div class="app-nav-section">
                        <div class="app-nav-section-title">Laporan</div>
                        <a href="{{ route('admin.laporan.index') }}" class="app-nav-link {{ request()->routeIs('admin.laporan.*') ? 'is-active' : '' }}"><svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg><span>Laporan Presensi</span></a>
                    </div>
                @endif

                @if($role == 'pegawai')
                    <div class="app-nav-section">
                        <div class="app-nav-section-title">Utama</div>
                        <a href="{{ route('pegawai.dashboard') }}" class="app-nav-link {{ request()->routeIs('pegawai.dashboard') ? 'is-active' : '' }}"><svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/></svg><span>Dashboard</span></a>
                    </div>

                    <div class="app-nav-section">
                        <div class="app-nav-section-title">Presensi</div>
                        <a href="{{ route('pegawai.presensi.index') }}" class="app-nav-link {{ request()->routeIs('pegawai.presensi.index') ? 'is-active' : '' }}"><svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20v-6"/><path d="M9 20h6"/><path d="M10 3h4a2 2 0 0 1 2 2v3H8V5a2 2 0 0 1 2-2z"/><path d="M6 8h12v5a6 6 0 0 1-12 0z"/></svg><span>Presensi</span></a>
                        <a href="{{ route('pegawai.presensi.riwayat') }}" class="app-nav-link {{ request()->routeIs('pegawai.presensi.riwayat') ? 'is-active' : '' }}"><svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v5h5"/><path d="M3.05 13A9 9 0 1 0 6 5.3L3 8"/><path d="M12 7v5l3 2"/></svg><span>Riwayat Presensi</span></a>
                        <a href="{{ route('pegawai.shift.schedule.index') }}" class="app-nav-link {{ request()->routeIs('pegawai.shift.schedule.*') ? 'is-active' : '' }}"><svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg><span>Jadwal Shift</span></a>
                    </div>

                    <div class="app-nav-section">
                        <div class="app-nav-section-title">Laporan</div>
                        <a href="{{ route('pegawai.laporan.index') }}" class="app-nav-link {{ request()->routeIs('pegawai.laporan.*') ? 'is-active' : '' }}"><svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg><span>Laporan Presensi</span></a>
                    </div>
                @endif

                @if($role == 'atasan')
                    <div class="app-nav-section">
                        <div class="app-nav-section-title">Utama</div>
                        <a href="{{ route('atasan.dashboard') }}" class="app-nav-link {{ request()->routeIs('atasan.dashboard') ? 'is-active' : '' }}"><svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/></svg><span>Dashboard</span></a>
                    </div>

                    <div class="app-nav-section">
                        <div class="app-nav-section-title">Validasi</div>
                        <a href="{{ route('atasan.presensi.validasi') }}" class="app-nav-link {{ request()->routeIs('atasan.presensi.validasi') ? 'is-active' : '' }}"><svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg><span>Approval Presensi</span></a>
                        <a href="{{ route('atasan.presensi.history') }}" class="app-nav-link {{ request()->routeIs('atasan.presensi.history') ? 'is-active' : '' }}"><svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v5h5"/><path d="M3.05 13A9 9 0 1 0 6 5.3L3 8"/><path d="M12 7v5l3 2"/></svg><span>Riwayat Validasi</span></a>
                    </div>
                @endif

                @if($role == 'kepegawaian')
                    <div class="app-nav-section">
                        <div class="app-nav-section-title">Utama</div>
                        <a href="{{ route('kepegawaian.dashboard') }}" class="app-nav-link {{ request()->routeIs('kepegawaian.dashboard') ? 'is-active' : '' }}"><svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/></svg><span>Dashboard</span></a>
                    </div>

                    <div class="app-nav-section">
                        <div class="app-nav-section-title">Operasional</div>
                        <a href="{{ route('kepegawaian.izin.index') }}" class="app-nav-link {{ request()->routeIs('kepegawaian.izin.*') ? 'is-active' : '' }}"><svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1v22"/><path d="M17 5H9a4 4 0 0 0 0 8h6a4 4 0 0 1 0 8H7"/></svg><span>Input Izin</span></a>
                        <a href="{{ route('kepegawaian.locations.index') }}" class="app-nav-link {{ request()->routeIs('kepegawaian.locations.*') ? 'is-active' : '' }}"><svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21s-6-4.35-6-10a6 6 0 1 1 12 0c0 5.65-6 10-6 10z"/><circle cx="12" cy="11" r="2"/></svg><span>Lokasi Absen</span></a>
                    </div>

                    <div class="app-nav-section">
                        <div class="app-nav-section-title">Laporan</div>
                        <a href="{{ route('kepegawaian.laporan.index') }}" class="app-nav-link {{ request()->routeIs('kepegawaian.laporan.*') ? 'is-active' : '' }}"><svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg><span>Laporan Presensi</span></a>
                    </div>
                @endif

                <div class="app-nav-section">
                    <div class="app-nav-section-title">Akun</div>
                    <a href="{{ route('settings.edit') }}" class="app-nav-link {{ request()->routeIs('settings.*') ? 'is-active' : '' }}"><svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.01a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h.01a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.01a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg><span>Setelan</span></a>
                    <a href="{{ route('profile.edit') }}" class="app-nav-link {{ request()->routeIs('profile.*') ? 'is-active' : '' }}"><svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21a8 8 0 1 0-16 0"/><circle cx="12" cy="7" r="4"/></svg><span>Profil</span></a>
                </div>

            @endauth
        </nav>

    </aside>

    <div class="app-main">
        <header class="app-header panel">
            <div class="app-header-left">
                <button type="button" class="app-mobile-toggle" id="appSidebarToggle" aria-label="Buka menu navigasi">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/></svg>
                </button>
                <p class="app-header-note">@yield('header_note', 'Sistem Presensi Pegawai Berbasis Shift')</p>
                <h1 class="app-header-title">@yield('title')</h1>
            </div>
            @auth
                <div class="app-header-meta">
                    @yield('header_actions')
                    <div class="header-tools">
                    <details class="notif-menu">
                        <summary class="tool-icon-btn cursor-pointer list-none" aria-label="Notifikasi">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                            @if($unreadCount > 0)
                                <span class="notif-badge">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                            @endif
                        </summary>
                        <div class="notif-panel">
                            <div class="notif-panel-header">
                                <span class="notif-panel-title">Notifikasi</span>
                                @if($unreadCount > 0)
                                    <form action="{{ route('notifications.read.all') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="notif-readall-btn">Tandai semua dibaca</button>
                                    </form>
                                @endif
                            </div>
                            @forelse($appNotifications as $notif)
                                <form action="{{ route('notifications.read.one', $notif->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="notif-item {{ $notif->is_read ? '' : 'unread' }}">
                                        <p class="notif-item-title">{{ $notif->title }}</p>
                                        <p class="notif-item-msg">{{ $notif->message }}</p>
                                        <span class="notif-item-time">{{ $notif->created_at->diffForHumans() }}</span>
                                    </button>
                                </form>
                            @empty
                                <div class="notif-empty">Belum ada notifikasi.</div>
                            @endforelse
                        </div>
                    </details>
                    <details class="user-menu">
                        <summary class="user-chip">
                            <span class="user-avatar">{{ strtoupper(substr($user->nama ?? $user->name ?? 'U', 0, 1)) }}</span>
                            <div class="leading-tight">
                                <p class="text-sm font-semibold text-slate-800">{{ $user->nama ?? $user->name }}</p>
                                <p class="text-xs text-slate-500">{{ ucfirst($user->role) }}</p>
                            </div>
                        </summary>
                        <div class="user-menu-card">
                            <div class="user-menu-links">
                                <a href="{{ route('profile.edit') }}" class="user-menu-link">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21a8 8 0 1 0-16 0"/><circle cx="12" cy="7" r="4"/></svg>
                                    <span>Profil</span>
                                </a>
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="user-menu-submit is-logout">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                                        <span>Logout</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </details>
                    </div>
                </div>
            @endauth
        </header>

        <main class="app-content">
            @yield('content')
        </main>
    </div>
</div>

@php
    $flashSuccess = session('success');
    $flashError = session('error') ?? ($errors->any() ? $errors->first() : null);
@endphp

<script>
(() => {
    const successMessage = "{{ $flashSuccess ?? '' }}";
    const errorMessage = "{{ $flashError ?? '' }}";

    const swalConfig = {
        customClass: {
            popup: 'rounded-2xl',
            confirmButton: 'swal2-confirm btn-main',
            cancelButton: 'swal2-cancel btn-soft'
        },
        buttonsStyling: false
    };

    const toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 2600,
        timerProgressBar: true
    });

    window.appToast = function (type, message) {
        if (!message) return;
        toast.fire({ icon: type, title: message });
    };

    window.appConfirm = function (options = {}) {
        return Swal.fire({
            title: options.title || 'Apakah Anda yakin?',
            text: options.text || 'Tindakan ini akan diproses sekarang.',
            icon: options.icon || 'warning',
            showCancelButton: true,
            confirmButtonText: options.confirmText || 'Ya, lanjutkan',
            cancelButtonText: options.cancelText || 'Batal',
            reverseButtons: true,
            ...swalConfig
        });
    };

    if (successMessage) {
        window.appToast('success', successMessage);
    } else if (errorMessage) {
        window.appToast('error', errorMessage);
    }

    const themeStorageKey = 'presensi-theme';
    const applyTheme = (theme) => {
        document.body.classList.toggle('theme-dark', theme === 'dark');
        document.documentElement.style.colorScheme = theme === 'dark' ? 'dark' : 'light';
        document.querySelectorAll('[data-theme-option]').forEach((button) => {
            button.classList.toggle('is-active', button.dataset.themeOption === theme);
        });
    };

    window.setAppTheme = (theme) => {
        const nextTheme = theme === 'dark' ? 'dark' : 'light';
        localStorage.setItem(themeStorageKey, nextTheme);
        applyTheme(nextTheme);
    };

    const savedTheme = localStorage.getItem(themeStorageKey) || 'light';
    applyTheme(savedTheme);

    const sidebarToggle = document.getElementById('appSidebarToggle');
    const sidebarClose = document.getElementById('appSidebarClose');
    const sidebarBackdrop = document.querySelector('[data-sidebar-backdrop]');
    const appSidebar = document.getElementById('appSidebar');
    const setSidebarState = (isOpen) => {
        document.body.classList.toggle('sidebar-open', isOpen);
    };

    sidebarToggle?.addEventListener('click', () => setSidebarState(true));
    sidebarClose?.addEventListener('click', () => setSidebarState(false));
    sidebarBackdrop?.addEventListener('click', () => setSidebarState(false));

    appSidebar?.addEventListener('click', (event) => {
        if (window.innerWidth > 768) return;
        const link = event.target.closest('a, button[data-user-menu-toggle]');
        if (!link) return;
        if (link.hasAttribute('data-user-menu-toggle')) return;
        setSidebarState(false);
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth > 768) {
            setSidebarState(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setSidebarState(false);
        }
    });

    const syncLockedTableFooters = () => {
        document.querySelectorAll('[data-table-footer-lock]').forEach((footer) => {
            const parent = footer.parentElement;
            if (!parent) return;

            const isScrollableTable =
                parent.classList.contains('table-wrap')
                || parent.classList.contains('pegawai-report-table-wrap')
                || parent.classList.contains('preview-table-wrap');

            if (!isScrollableTable) return;

            if (footer.previousElementSibling !== parent) {
                parent.insertAdjacentElement('afterend', footer);
            }
        });
    };

    syncLockedTableFooters();

    window.addEventListener('resize', syncLockedTableFooters);

    const userMenuToggle = document.querySelector('[data-user-menu-toggle]');
    const userMenuSub = document.querySelector('[data-user-menu-sub]');
    if (userMenuToggle && userMenuSub) {
        userMenuToggle.addEventListener('click', () => {
            const isOpen = userMenuSub.classList.toggle('is-open');
            userMenuToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            userMenuToggle.classList.toggle('is-active', isOpen);
        });
    }

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;

        const confirmMessage = form.dataset.confirm;
        if (!confirmMessage || form.dataset.confirmed === '1') return;

        event.preventDefault();
        const result = await window.appConfirm({
            title: form.dataset.confirmTitle || 'Konfirmasi Aksi',
            text: confirmMessage,
            icon: form.dataset.confirmIcon || 'warning',
            confirmText: form.dataset.confirmOk || 'Ya, proses',
            cancelText: form.dataset.confirmCancel || 'Batal'
        });

        if (result.isConfirmed) {
            form.dataset.confirmed = '1';
            form.submit();
        }
    });

    document.addEventListener('click', async (event) => {
        const trigger = event.target.closest('[data-reject-with-reason]');
        if (!trigger) return;

        event.preventDefault();
        const formId = trigger.dataset.formId;
        const inputId = trigger.dataset.inputId;
        const form = document.getElementById(formId);
        const input = document.getElementById(inputId);
        if (!form || !input) return;

        const reasonPrompt = await Swal.fire({
            title: trigger.dataset.title || 'Berikan alasan penolakan',
            input: 'textarea',
            inputPlaceholder: 'Tuliskan alasan penolakan...',
            inputAttributes: { 'aria-label': 'Alasan penolakan' },
            inputValidator: (value) => {
                if (!value || value.trim().length < 5) {
                    return 'Alasan penolakan minimal 5 karakter.';
                }
                return null;
            },
            showCancelButton: true,
            confirmButtonText: 'Lanjut',
            cancelButtonText: 'Batal',
            reverseButtons: true,
            ...swalConfig
        });

        if (!reasonPrompt.isConfirmed) return;

        const confirmReject = await window.appConfirm({
            title: 'Konfirmasi Penolakan',
            text: 'Presensi ini akan ditolak dengan alasan yang Anda isi.',
            icon: 'warning',
            confirmText: 'Ya, tolak',
            cancelText: 'Batal'
        });

        if (!confirmReject.isConfirmed) return;

        input.value = reasonPrompt.value.trim();
        form.submit();
    });
})();
</script>

</body>
</html>






















