<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Presensi Shift</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; }
        :root {
            --blue-1: #223d74;
            --blue-2: #344a8f;
            --blue-3: #315fce;
            --blue-4: #78b2c9;
            --blue-5: #8fa9d8;
            --soft-gray: #e9eef8;
            --panel-gray: #f2f5fb;
            --text-muted: #72809a;
        }
        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            background: linear-gradient(180deg, #e3e9f4 0%, #d6e0ef 100%);
            padding: 18px;
            color: #0f254d;
            display: grid;
            place-items: center;
        }
        body::before,
        body::after {
            content: '';
            position: fixed;
            inset: auto;
            pointer-events: none;
            z-index: 0;
            filter: blur(8px);
        }
        body::before {
            width: 280px;
            height: 280px;
            top: -70px;
            right: -50px;
            background: radial-gradient(circle, rgba(120, 178, 201, 0.38) 0%, rgba(120, 178, 201, 0) 72%);
        }
        body::after {
            width: 320px;
            height: 320px;
            left: -90px;
            bottom: -110px;
            background: radial-gradient(circle, rgba(49, 95, 206, 0.16) 0%, rgba(49, 95, 206, 0) 72%);
        }
        .shell {
            width: min(1140px, 100%);
            min-height: 500px;
            margin: 0 auto;
            border-radius: 16px;
            overflow: hidden;
            background: #fff;
            display: grid;
            grid-template-columns: 1fr 1.02fr;
            box-shadow: 0 18px 44px rgba(15, 42, 90, 0.22);
            animation: card-enter .75s cubic-bezier(.2, .8, .2, 1), card-float 6s ease-in-out 1s infinite;
            transform-origin: center;
            position: relative;
            z-index: 1;
        }
        .left {
            background: linear-gradient(140deg, #f2f5fb 0%, #e4ebf6 100%);
            position: relative;
            padding: 44px 44px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            clip-path: polygon(0 0, 92% 0, 78% 100%, 0 100%);
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            color: var(--blue-2);
            font-size: 30px;
            font-weight: 700;
        }
        .brand-badge {
            width: 50px;
            height: 50px;
            border-radius: 999px;
            background: #ffffff;
            display: grid;
            place-items: center;
            flex-shrink: 0;
            box-shadow: 0 8px 20px rgba(33, 95, 204, 0.18);
            overflow: hidden;
        }
        .brand-badge img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .mobile-brand {
            display: none;
        }
        .mobile-hero {
            display: none;
        }
        .welcome {
            margin-top: auto;
            margin-bottom: auto;
        }
        .welcome h1 {
            margin: 0;
            color: var(--blue-3);
            font-size: clamp(50px, 3.6vw, 62px);
            font-weight: 800;
            line-height: 1.1;
            letter-spacing: .01em;
        }
        .welcome p {
            margin: 24px 0 0;
            color: var(--text-muted);
            font-size: clamp(20px, 1.2vw, 26px);
            line-height: 1.45;
            max-width: 540px;
        }
        .right {
            background: linear-gradient(180deg, var(--blue-3) 0%, var(--blue-2) 55%, var(--blue-1) 100%);
            padding: 40px 48px 20px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        .right::before {
            content: '';
            position: absolute;
            inset: 0;
            background:
                radial-gradient(circle at top right, rgba(255,255,255,.22) 0%, rgba(255,255,255,0) 34%),
                linear-gradient(135deg, rgba(255,255,255,.04) 0%, rgba(255,255,255,0) 55%);
            pointer-events: none;
        }
        .right > * {
            position: relative;
            z-index: 1;
        }
        form {
            width: 100%;
            max-width: 100%;
        }
        .form-shell {
            border-radius: 28px;
            border: 1px solid rgba(255, 255, 255, .18);
            background: linear-gradient(180deg, rgba(255,255,255,.12) 0%, rgba(255,255,255,.07) 100%);
            box-shadow: inset 0 1px 0 rgba(255,255,255,.14);
            padding: 18px;
            backdrop-filter: blur(10px);
        }
        .title {
            margin: 0;
            text-align: center;
            color: #fff;
            font-size: clamp(50px, 3.2vw, 62px);
            font-weight: 800;
            letter-spacing: .03em;
        }
        .subtitle {
            margin: 10px 0 0;
            text-align: center;
            color: #d8e6ff;
            font-size: clamp(16px, 1vw, 22px);
            min-height: 30px;
        }
        .step-dots {
            margin: 16px auto 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .step-bar {
            width: 34px;
            height: 10px;
            border-radius: 999px;
            background: #fff;
            opacity: .9;
            transition: opacity .2s ease;
        }
        .dot {
            width: 10px;
            height: 10px;
            border-radius: 999px;
            background: #9bb3dd;
            transition: transform .2s ease, background .2s ease;
        }
        .step-dots.password .step-bar { opacity: .45; }
        .step-dots.password .dot { background: #fff; transform: scale(1.05); }
        .flash {
            border-radius: 12px;
            padding: 10px 12px;
            margin-bottom: 10px;
            font-size: 13px;
            border: 1px solid transparent;
            animation: fade-up .45s ease;
        }
        .flash.error {
            background: #ffecec;
            border-color: #fecaca;
            color: #b91c1c;
        }
        .lockout-timer {
            display: none;
            margin-bottom: 12px;
            border-radius: 16px;
            padding: 12px 14px;
            background: rgba(255, 255, 255, .14);
            border: 1px solid rgba(255, 255, 255, .22);
            color: #fff;
            font-size: 13px;
            line-height: 1.5;
        }
        .lockout-timer.active {
            display: block;
            animation: fade-up .35s ease;
        }
        .lockout-timer strong {
            display: block;
            margin-bottom: 4px;
            font-size: 14px;
        }
        .step { display: none; opacity: 0; transform: translateY(8px); }
        .step.active {
            display: block;
            opacity: 1;
            transform: translateY(0);
            animation: fade-up .35s ease;
        }
        .input-group {
            position: relative;
            margin-bottom: 12px;
        }
        .input-icon {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: #8b94a9;
            width: 20px;
            height: 20px;
        }
        .input {
            width: 100%;
            border-radius: 999px;
            border: 2px solid #cad5e8;
            background: var(--panel-gray);
            padding: 13px 72px 13px 46px;
            font-size: 15px;
            color: #334155;
            outline: none;
        }
        .input:focus {
            border-color: var(--blue-3);
            background: #fff;
        }
        .counter {
            position: absolute;
            right: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: #8a99b1;
            font-size: 13px;
        }
        .tips {
            margin-top: 10px;
            border-radius: 14px;
            background: rgba(120, 178, 201, 0.22);
            color: #e7f0ff;
            padding: 12px 14px;
            font-size: 13px;
            line-height: 1.45;
        }
        .tips strong { color: #fff; }
        .client-error {
            display: none;
            margin-top: 8px;
            color: #fee2e2;
            font-size: 13px;
            font-weight: 600;
            text-align: left;
            padding-left: 10px;
        }
        .client-error.active {
            display: block;
        }
        .actions {
            margin-top: 14px;
            display: grid;
            gap: 10px;
        }
        .account-preview {
            margin-bottom: 14px;
            border-radius: 24px;
            border: 1px solid rgba(255, 255, 255, .24);
            background: rgba(255, 255, 255, .16);
            box-shadow: inset 0 1px 0 rgba(255,255,255,.16);
            padding: 18px;
            color: #fff;
            backdrop-filter: blur(10px);
        }
        .account-head {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .account-avatar {
            width: 54px;
            height: 54px;
            border-radius: 18px;
            background: rgba(255,255,255,.18);
            display: grid;
            place-items: center;
            font-size: 18px;
            font-weight: 800;
            letter-spacing: .04em;
            color: #fff;
            flex-shrink: 0;
        }
        .account-meta h3 {
            margin: 0;
            font-size: 18px;
            font-weight: 800;
            line-height: 1.2;
        }
        .account-meta p {
            margin: 4px 0 0;
            color: #d8e6ff;
            font-size: 13px;
        }
        .account-grid {
            margin-top: 14px;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }
        .account-item {
            border-radius: 16px;
            background: rgba(255,255,255,.12);
            padding: 12px 14px;
        }
        .account-item span {
            display: block;
            font-size: 11px;
            color: #d8e6ff;
            text-transform: uppercase;
            letter-spacing: .08em;
        }
        .account-item strong {
            display: block;
            margin-top: 4px;
            font-size: 14px;
            color: #fff;
            word-break: break-word;
        }
        .password-panel {
            border-radius: 20px;
            background: rgba(255, 255, 255, .12);
            padding: 16px;
            margin-bottom: 12px;
        }
        .password-panel h4 {
            margin: 0 0 6px;
            color: #fff;
            font-size: 15px;
            font-weight: 700;
        }
        .password-panel p {
            margin: 0 0 12px;
            color: #d8e6ff;
            font-size: 13px;
            line-height: 1.5;
        }
        .password-toggle {
            position: absolute;
            right: 18px;
            top: 50%;
            transform: translateY(-50%);
            border: 0;
            background: transparent;
            color: #7b89a3;
            cursor: pointer;
            padding: 0;
            width: 22px;
            height: 22px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .password-toggle svg {
            width: 20px;
            height: 20px;
            stroke: currentColor;
        }
        .btn {
            width: 100%;
            border: 0;
            border-radius: 999px;
            font-size: 15px;
            font-weight: 700;
            color: #fff;
            padding: 13px 15px;
            cursor: pointer;
            transition: transform .15s ease, filter .15s ease, box-shadow .15s ease;
        }
        .btn-next, .btn-login { background: linear-gradient(180deg, var(--blue-4) 0%, var(--blue-2) 100%); }
        .btn:hover {
            transform: translateY(-1px);
            filter: brightness(1.04);
            box-shadow: 0 10px 24px rgba(21, 59, 122, 0.28);
        }
        .btn-back {
            background: rgba(255, 255, 255, .22);
            border: 1px solid rgba(255, 255, 255, .35);
        }
        .copyright {
            margin-top: auto;
            text-align: center;
            color: #dce8ff;
            font-size: 13px;
            padding-top: 10px;
        }
        @keyframes card-enter {
            0% {
                opacity: 0;
                transform: translateY(24px) scale(.985);
                box-shadow: 0 28px 64px rgba(15, 42, 90, 0.12);
            }
            100% {
                opacity: 1;
                transform: translateY(0) scale(1);
                box-shadow: 0 18px 44px rgba(15, 42, 90, 0.22);
            }
        }
        @keyframes card-float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-4px); }
        }
        @keyframes fade-up {
            0% {
                opacity: 0;
                transform: translateY(10px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }
        @media (prefers-reduced-motion: reduce) {
            .shell,
            .flash,
            .step.active {
                animation: none !important;
            }
        }
        @media (max-width: 1100px) {
            body {
                padding: 14px;
                display: block;
            }
            .shell {
                grid-template-columns: 1fr;
                min-height: auto;
                animation: card-enter .75s cubic-bezier(.2, .8, .2, 1);
            }
            .left {
                clip-path: none;
                padding: 28px 24px;
                min-height: 220px;
            }
            .brand { font-size: 24px; }
            .brand-badge { width: 42px; height: 42px; }
            .welcome h1 { font-size: 48px; }
            .welcome p { font-size: 20px; }
            .right { padding: 28px 20px 18px; }
            .form-shell {
                padding: 16px;
                border-radius: 24px;
            }
            .title { font-size: 44px; }
            .subtitle { font-size: 18px; }
            .input { font-size: 18px; padding: 13px 56px 13px 46px; border-width: 2px; }
            .counter { font-size: 13px; }
            .tips { font-size: 13px; }
            .btn { font-size: 18px; padding: 12px 14px; }
            .copyright { font-size: 13px; }
        }
        @media (max-width: 768px) {
            body {
                padding: 10px;
                background: linear-gradient(180deg, #dbe4f2 0%, #d1dced 100%);
            }
            body::before {
                width: 220px;
                height: 220px;
                top: -80px;
                right: -90px;
            }
            body::after {
                width: 220px;
                height: 220px;
                left: -80px;
                bottom: 12%;
            }
            .shell {
                width: 100%;
                grid-template-columns: 1fr !important;
                border-radius: 20px;
                box-shadow: 0 16px 36px rgba(15, 42, 90, 0.18);
                background: transparent;
            }
            .left {
                display: none !important;
            }
            .right {
                padding: 20px 14px 18px;
                background: transparent;
            }
            .mobile-brand {
                display: none;
            }
            .mobile-hero {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                text-align: center;
                color: #fff;
                padding: 18px 10px 26px;
                min-height: 210px;
                border-radius: 28px 28px 0 0;
                background:
                    radial-gradient(circle at top right, rgba(255,255,255,.22) 0%, rgba(255,255,255,0) 34%),
                    linear-gradient(180deg, var(--blue-3) 0%, var(--blue-2) 58%, var(--blue-1) 100%);
                box-shadow: 0 18px 34px rgba(15, 42, 90, 0.18);
            }
            .mobile-hero-badge {
                width: 74px;
                height: 74px;
                border-radius: 999px;
                border: 3px solid rgba(255, 255, 255, 0.92);
                display: grid;
                place-items: center;
                box-shadow: 0 16px 34px rgba(10, 78, 128, 0.18);
                background: rgba(255, 255, 255, 0.08);
                overflow: hidden;
                padding: 10px;
            }
            .mobile-hero-badge img {
                width: 100%;
                height: 100%;
                object-fit: contain;
            }
            .mobile-hero-copy {
                display: flex;
                flex-direction: column;
                gap: 6px;
                margin-top: 18px;
            }
            .mobile-hero-copy strong {
                font-size: clamp(30px, 9vw, 42px);
                line-height: 1;
                letter-spacing: 0.04em;
                font-weight: 800;
                color: #fff;
            }
            .mobile-hero-copy span {
                font-size: 13px;
                color: rgba(232, 240, 255, 0.92);
                line-height: 1.4;
                max-width: 240px;
                text-align: center;
                margin-inline: auto;
            }
            .title {
                font-size: clamp(23px, 6vw, 28px);
                text-align: center;
                color: #1f3a68;
                letter-spacing: 0.02em;
            }
            .subtitle {
                margin-top: 8px;
                font-size: 13px;
                min-height: auto;
                line-height: 1.45;
                text-align: center;
                color: #7f8ca4;
            }
            .form-shell {
                padding: 22px 18px 18px;
                border-radius: 28px;
                background: linear-gradient(180deg, #ffffff 0%, #fdfefe 100%);
                box-shadow:
                    0 18px 34px rgba(22, 64, 118, 0.18),
                    0 2px 0 rgba(255,255,255,.65) inset;
                border: 1px solid rgba(202, 217, 238, 0.82);
                margin-top: -24px;
                position: relative;
                z-index: 1;
            }
            .step-dots {
                margin: 16px 0 12px;
                justify-content: flex-start;
            }
            .step-bar {
                background: linear-gradient(90deg, var(--blue-3) 0%, var(--blue-2) 100%);
                opacity: 1;
            }
            .dot {
                background: #c5d8eb;
            }
            .step-dots.password .step-bar {
                opacity: .36;
            }
            .step-dots.password .dot {
                background: var(--blue-3);
            }
            .flash,
            .lockout-timer,
            .tips,
            .password-panel {
                border-radius: 18px;
            }
            .flash.error {
                background: #ffecec;
                border-color: #fecaca;
                color: #b91c1c;
            }
            .lockout-timer {
                background: #edf6ff;
                border-color: #c8e3ff;
                color: #21507f;
            }
            .lockout-timer strong {
                color: #173d67;
            }
            .flash,
            .lockout-timer,
            .tips,
            .password-panel p,
            .client-error,
            .account-meta p,
            .account-item strong {
                font-size: 12px;
            }
            .tips {
                margin-top: 12px;
                background: #f3f6fb;
                color: #6c7b92;
                padding: 12px 14px;
            }
            .tips strong {
                color: #37517b;
            }
            .input-group {
                margin-bottom: 12px;
            }
            .input {
                padding: 14px 52px 14px 44px;
                font-size: 16px;
                border: 2px solid #cad5e8;
                background: var(--panel-gray);
                color: #334155;
                box-shadow: none;
            }
            .input::placeholder {
                color: #8b94a9;
            }
            .input:focus {
                background: #fff;
                box-shadow: none;
                border-color: var(--blue-3);
            }
            .input-icon {
                left: 14px;
                width: 18px;
                height: 18px;
                color: #8b94a9;
            }
            .counter,
            .password-toggle {
                right: 14px;
            }
            .counter {
                color: #8a99b1;
            }
            .password-toggle {
                color: #7b89a3;
            }
            .actions {
                gap: 10px;
                margin-top: 16px;
            }
            .btn {
                min-height: 48px;
                font-size: 15px;
                padding: 13px 18px;
            }
            .btn-next,
            .btn-login {
                background: linear-gradient(180deg, var(--blue-4) 0%, var(--blue-2) 100%);
                box-shadow: 0 12px 24px rgba(49, 95, 206, 0.22);
            }
            .btn-back {
                background: #eef3f8;
                border-color: #dbe5f0;
                color: #4f627e;
            }
            .account-preview {
                margin-bottom: 12px;
                padding: 14px;
                border-radius: 18px;
                background: #f5f9fd;
                border: 1px solid #dfeaf5;
                color: #27456d;
                box-shadow: none;
            }
            .account-head {
                align-items: flex-start;
                gap: 12px;
            }
            .account-avatar {
                width: 46px;
                height: 46px;
                border-radius: 14px;
                font-size: 16px;
                color: #fff;
                background: linear-gradient(180deg, var(--blue-4) 0%, var(--blue-2) 100%);
            }
            .account-meta h3 {
                font-size: 16px;
                color: #23436d;
            }
            .account-meta p {
                color: #6c7f97;
            }
            .account-grid {
                grid-template-columns: 1fr;
                gap: 8px;
            }
            .account-item {
                border-radius: 14px;
                padding: 10px 12px;
                background: #fff;
            }
            .account-item span {
                color: #8aa0bb;
            }
            .account-item strong {
                color: #35557d;
            }
            .password-panel {
                padding: 14px;
                background: #f5f9fd;
                border: 1px solid #dfeaf5;
            }
            .password-panel h4 {
                font-size: 14px;
                color: #24436c;
            }
            .password-panel p {
                color: #72839c;
            }
            .copyright {
                margin-top: 18px;
                font-size: 12px;
                line-height: 1.5;
                color: #6f839f;
            }
        }
        @media (max-width: 480px) {
            body {
                padding: 0;
            }
            body::before,
            body::after {
                filter: blur(4px);
            }
            .shell {
                min-height: 100dvh;
                border-radius: 0;
                box-shadow: none;
                background: linear-gradient(180deg, #dbe4f2 0%, #d1dced 100%);
            }
            .right {
                padding: max(10px, env(safe-area-inset-top)) 12px max(18px, env(safe-area-inset-bottom));
            }
            .mobile-hero {
                min-height: 220px;
                padding: 22px 10px 30px;
            }
            .mobile-hero-badge {
                width: 70px;
                height: 70px;
            }
            .mobile-hero-copy strong {
                font-size: 34px;
            }
            .mobile-hero-copy span {
                font-size: 12px;
            }
            .title {
                font-size: 22px;
            }
            .subtitle {
                font-size: 12px;
            }
            .form-shell {
                padding: 22px 16px 16px;
                border-radius: 26px;
                margin-top: -26px;
            }
            .flash,
            .lockout-timer {
                padding: 10px 12px;
            }
            .password-panel {
                padding: 12px;
            }
            .input {
                font-size: 16px;
                padding: 14px 48px 14px 40px;
            }
            .btn {
                min-height: 46px;
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    @php
        $errorMessage = session('error') ?: ($errors->any() ? $errors->first() : null);
        $serverStep = session('login_step') === 'password' ? 'password' : 'nip';
        $lockoutUntil = (int) session('lockout_until', 0);
        $lockoutSeconds = max(0, (int) session('lockout_seconds', 0));
        $previewUser = null;
        if (old('nip')) {
            $previewUser = \App\Models\User::query()
                ->select(['nama', 'nip', 'role', 'jabatan'])
                ->where('nip', old('nip'))
                ->first();
        }
        $previewInitials = $previewUser
            ? collect(explode(' ', trim($previewUser->nama)))
                ->filter()
                ->take(2)
                ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
                ->implode('')
            : 'PS';
        $previewUserPayload = $previewUser
            ? [
                'nama' => $previewUser->nama,
                'role' => ucfirst($previewUser->role),
                'jabatan' => $previewUser->jabatan,
            ]
            : null;
    @endphp

    <div class="shell">
        <section class="left">
            <div class="brand">
                <span class="brand-badge">
                    <img src="{{ asset('images/logo-kominfo (1).png') }}" alt="Logo Kominfo" class="logo-kominfo">
                </span>
                <span>Presensi Shift</span>
            </div>

            <div class="welcome">
                <h1>SELAMAT<br>DATANG!</h1>
                <p>Masukkan NIP dan Password untuk masuk ke sistem presensi pegawai.</p>
            </div>
        </section>

        <section class="right">
            <div class="mobile-brand" aria-label="Brand Presensi Shift">
                <span class="mobile-brand-badge">
                    <img src="{{ asset('images/logo-kominfo (1).png') }}" alt="Logo Kominfo">
                </span>
                <div class="mobile-brand-text">
                    <strong>Presensi Shift</strong>
                    <span>Kementerian Komunikasi dan Informatika</span>
                </div>
            </div>

            <div class="mobile-hero" aria-hidden="true">
                <div class="mobile-hero-badge">
                    <img src="{{ asset('images/logo-kominfo (1).png') }}" alt="Logo Kominfo">
                </div>
                <div class="mobile-hero-copy">
                    <strong>SELAMAT DATANG</strong>
                    <span>Masukkan NIP dan Password untuk masuk ke sistem presensi pegawai.</span>
                </div>
            </div>

            <div class="form-shell">
                <h1 class="title">LOGIN</h1>
                <p id="subtitle" class="subtitle">Masukkan NIP Anda (18 digit)</p>

                <div id="stepDots" class="step-dots {{ $serverStep === 'password' ? 'password' : '' }}">
                    <span class="step-bar"></span>
                    <span class="dot"></span>
                </div>

                @if($errorMessage)
                    <div class="flash error">{{ $errorMessage }}</div>
                @endif

                <div
                    id="lockoutTimer"
                    class="lockout-timer {{ $lockoutSeconds > 0 ? 'active' : '' }}"
                    data-lockout-until="{{ $lockoutUntil }}"
                >
                    <strong>Login dikunci sementara</strong>
                    <span id="lockoutTimerText">
                        @if($lockoutSeconds > 0)
                            Silakan coba lagi dalam {{ floor($lockoutSeconds / 60) }} menit {{ $lockoutSeconds % 60 }} detik.
                        @endif
                    </span>
                </div>

                <form method="POST" action="{{ route('login.process') }}" id="loginForm" novalidate>
                    @csrf

                    <div id="stepNip" class="step {{ $serverStep === 'nip' ? 'active' : '' }}">
                        <div class="input-group">
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21a8 8 0 1 0-16 0"/><circle cx="12" cy="7" r="4"/></svg>
                            <input
                                type="text"
                                id="nip"
                                name="nip"
                                class="input"
                                value="{{ old('nip') }}"
                                placeholder="Masukkan NIP (18 digit)"
                                autocomplete="username"
                                inputmode="numeric"
                                maxlength="18"
                                required
                            >
                            <span id="nipCounter" class="counter">0/18</span>
                        </div>
                        <div id="nipClientError" class="client-error">Format NIP harus 18 digit angka.</div>

                        <div class="tips">
                            <strong>Tips:</strong><br>
                            NIP harus terdiri dari 18 digit angka.
                        </div>

                        <div class="actions">
                            <button type="button" id="btnNext" class="btn btn-next">Lanjutkan</button>
                        </div>
                    </div>

                    <div id="stepPassword" class="step {{ $serverStep === 'password' ? 'active' : '' }}">
                        <div id="accountPreview" class="account-preview">
                            <div class="account-head">
                                <div id="accountAvatar" class="account-avatar">{{ $previewInitials }}</div>
                                <div class="account-meta">
                                    <h3 id="accountName">{{ $previewUser?->nama ?? 'Akun Pegawai' }}</h3>
                                    <p id="accountRole">{{ $previewUser ? ucfirst($previewUser->role) . ' | ' . $previewUser->jabatan : 'Data user akan tampil setelah NIP diverifikasi.' }}</p>
                                </div>
                            </div>
                            <div class="account-grid">
                                <div class="account-item">
                                    <span>NIP</span>
                                    <strong id="accountNip">{{ $previewUser?->nip ?? old('nip') ?? '-' }}</strong>
                                </div>
                                <div class="account-item">
                                    <span>Status</span>
                                    <strong>Terverifikasi</strong>
                                </div>
                            </div>
                        </div>

                        <div class="password-panel">
                            <h4>Masukkan Password</h4>
                            <p>Silakan lanjutkan dengan password akun yang sesuai. Pastikan Anda login menggunakan akun yang sudah diverifikasi di atas.</p>
                            <div class="input-group" style="margin-bottom:0;">
                                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 1 1 8 0v3"/></svg>
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    class="input"
                                    placeholder="Masukkan Password"
                                    autocomplete="current-password"
                                    {{ $serverStep === 'password' ? 'required' : '' }}
                                >
                                <button type="button" id="togglePassword" class="password-toggle" aria-label="Tampilkan password">
                                    <svg id="togglePasswordIcon" viewBox="0 0 24 24" fill="none" stroke-width="2">
                                        <path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="actions">
                            <button type="submit" class="btn btn-login">Login</button>
                            <button type="button" id="btnBack" class="btn btn-back">Kembali</button>
                        </div>
                    </div>
                </form>
            </div>

            <p class="copyright">Copyright &copy; {{ date('Y') }} Presensi Shift. All rights reserved.</p>
        </section>
    </div>

    <script id="preview-user-json" type="application/json">@json($previewUserPayload)</script>
    <script>
        const previewUserFromServer = JSON.parse(
            document.getElementById('preview-user-json')?.textContent || 'null'
        );

        (() => {
            const nipInput = document.getElementById('nip');
            const passwordInput = document.getElementById('password');
            const counter = document.getElementById('nipCounter');
            const stepNip = document.getElementById('stepNip');
            const stepPassword = document.getElementById('stepPassword');
            const stepDots = document.getElementById('stepDots');
            const subtitle = document.getElementById('subtitle');
            const btnNext = document.getElementById('btnNext');
            const btnBack = document.getElementById('btnBack');
            const form = document.getElementById('loginForm');
            const nipClientError = document.getElementById('nipClientError');
            const accountName = document.getElementById('accountName');
            const accountRole = document.getElementById('accountRole');
            const accountNip = document.getElementById('accountNip');
            const accountAvatar = document.getElementById('accountAvatar');
            const togglePassword = document.getElementById('togglePassword');
            const togglePasswordIcon = document.getElementById('togglePasswordIcon');
            const lockoutTimer = document.getElementById('lockoutTimer');
            const lockoutTimerText = document.getElementById('lockoutTimerText');
            const checkNipUrl = "{{ route('login.check-nip') }}";
            const csrfToken = form.querySelector('input[name="_token"]')?.value || '';
            let lockoutUntil = Number(lockoutTimer?.dataset.lockoutUntil || 0);
            let lockoutInterval = null;

            function formatDuration(totalSeconds) {
                const minutes = Math.floor(totalSeconds / 60);
                const seconds = totalSeconds % 60;

                if (minutes > 0 && seconds > 0) {
                    return `${minutes} menit ${seconds} detik`;
                }

                if (minutes > 0) {
                    return `${minutes} menit`;
                }

                return `${seconds} detik`;
            }

            function setLockoutState(isLocked) {
                nipInput.disabled = isLocked;
                passwordInput.disabled = isLocked;
                btnNext.disabled = isLocked;
                btnBack.disabled = isLocked;
                if (togglePassword) {
                    togglePassword.disabled = isLocked;
                }

                const loginButton = form.querySelector('.btn-login');
                if (loginButton) {
                    loginButton.disabled = isLocked;
                    loginButton.textContent = isLocked ? 'Terkunci' : 'Login';
                }

                if (!isLocked) {
                    lockoutTimer?.classList.remove('active');
                    if (lockoutTimerText) {
                        lockoutTimerText.textContent = '';
                    }
                }
            }

            function startLockoutCountdown() {
                if (!lockoutUntil || !lockoutTimer || !lockoutTimerText) {
                    return;
                }

                if (lockoutInterval) {
                    clearInterval(lockoutInterval);
                }

                const updateLockoutCountdown = () => {
                    const nowInSeconds = Math.floor(Date.now() / 1000);
                    const remaining = Math.max(0, lockoutUntil - nowInSeconds);

                    if (remaining <= 0) {
                        clearInterval(lockoutInterval);
                        lockoutInterval = null;
                        lockoutUntil = 0;
                        setLockoutState(false);
                        return;
                    }

                    lockoutTimer.classList.add('active');
                    lockoutTimerText.textContent = `Silakan coba lagi dalam ${formatDuration(remaining)}.`;
                    setLockoutState(true);
                };

                updateLockoutCountdown();
                lockoutInterval = setInterval(updateLockoutCountdown, 1000);
            }

            function getInitials(name) {
                return (name || 'PS')
                    .trim()
                    .split(/\s+/)
                    .filter(Boolean)
                    .slice(0, 2)
                    .map(part => part.charAt(0).toUpperCase())
                    .join('') || 'PS';
            }

            function updateAccountPreview(user = null) {
                const nama = user?.nama || 'Akun Pegawai';
                const role = user?.role || 'Role belum tersedia';
                const jabatan = user?.jabatan || 'Jabatan belum tersedia';

                accountName.textContent = nama;
                accountRole.textContent = `${role} | ${jabatan}`;
                accountNip.textContent = nipInput.value || '-';
                accountAvatar.textContent = getInitials(nama);
            }

            function updateCounter() {
                const clean = (nipInput.value || '').replace(/\D/g, '').slice(0, 18);
                if (nipInput.value !== clean) {
                    nipInput.value = clean;
                }
                counter.textContent = clean.length + '/18';
                if (clean.length === 18) {
                    nipClientError?.classList.remove('active');
                }
            }

            function showNipStep() {
                stepNip.classList.add('active');
                stepPassword.classList.remove('active');
                stepDots.classList.remove('password');
                subtitle.textContent = 'Masukkan NIP Anda (18 digit)';
                passwordInput.required = false;
                passwordInput.value = '';
                nipInput.focus();
            }

            function showPasswordStep() {
                stepNip.classList.remove('active');
                stepPassword.classList.add('active');
                stepDots.classList.add('password');
                subtitle.textContent = 'Masukkan Password Anda';
                passwordInput.required = true;
                passwordInput.focus();
            }

            btnNext?.addEventListener('click', async () => {
                updateCounter();
                if (nipInput.value.length !== 18) {
                    nipClientError?.classList.add('active');
                    nipClientError.textContent = 'Format NIP harus 18 digit angka.';
                    nipInput.focus();
                    return;
                }

                btnNext.disabled = true;
                const oldText = btnNext.textContent;
                btnNext.textContent = 'Memeriksa...';

                try {
                    const payload = new FormData();
                    payload.append('_token', csrfToken);
                    payload.append('nip', nipInput.value);

                    const response = await fetch(checkNipUrl, {
                        method: 'POST',
                        body: payload,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });

                    const data = await response.json().catch(() => ({}));
                    if (!response.ok || !data.exists) {
                        nipClientError.textContent = data.message || 'User tidak ditemukan.';
                        nipClientError?.classList.add('active');
                        nipInput.focus();
                        return;
                    }

                    nipClientError?.classList.remove('active');
                    updateAccountPreview(data.user || null);
                    showPasswordStep();
                } catch (error) {
                    nipClientError.textContent = 'Gagal memeriksa NIP. Coba lagi.';
                    nipClientError?.classList.add('active');
                } finally {
                    btnNext.disabled = false;
                    btnNext.textContent = oldText;
                }
            });

            btnBack?.addEventListener('click', showNipStep);

            togglePassword?.addEventListener('click', () => {
                const isHidden = passwordInput.type === 'password';
                passwordInput.type = isHidden ? 'text' : 'password';
                togglePassword.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Tampilkan password');
                if (togglePasswordIcon) {
                    togglePasswordIcon.innerHTML = isHidden
                        ? '<path d="M3 3l18 18"></path><path d="M10.6 10.7a3 3 0 0 0 4.2 4.2"></path><path d="M9.4 5.1A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a17.7 17.7 0 0 1-4.1 4.8"></path><path d="M6.6 6.7C4 8.4 2 12 2 12a17.6 17.6 0 0 0 10 6 9.8 9.8 0 0 0 2.7-.4"></path>'
                        : '<path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"></path><circle cx="12" cy="12" r="3"></circle>';
                }
            });

            nipInput.addEventListener('input', updateCounter);

            form.addEventListener('submit', () => {
                updateCounter();
            });

            updateCounter();

            const startAtPassword = "{{ $serverStep }}" === "password";
            if (startAtPassword) {
                updateAccountPreview(previewUserFromServer);
                showPasswordStep();
            } else {
                showNipStep();
            }

            startLockoutCountdown();
        })();
    </script>
</body>
</html>







