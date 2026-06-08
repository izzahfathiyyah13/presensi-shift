@extends('layouts.app')

@section('title', 'Setelan')
@section('header_note', 'Kelola preferensi tampilan, keamanan akun, dan pengaturan Telegram sesuai role Anda.')

@section('content')
@php
    $roleLabel = ucfirst($user->role);
    $initial = strtoupper(substr($user->nama, 0, 1));

    $settingHighlights = match ($user->role) {
        'admin' => [
            ['label' => 'Kontrol Telegram', 'value' => 'Kelola bot token dan chat ID admin'],
            ['label' => 'Cakupan Akses', 'value' => 'Pengaturan global sistem dan notifikasi'],
            ['label' => 'Fokus Halaman', 'value' => 'Preferensi sistem dan keamanan akses'],
        ],
        'atasan' => [
            ['label' => 'Kontrol Telegram', 'value' => 'Kelola chat ID penerima notifikasi'],
            ['label' => 'Cakupan Akses', 'value' => 'Notifikasi approval dan validasi'],
            ['label' => 'Fokus Halaman', 'value' => 'Preferensi akun dan keamanan kerja'],
        ],
        'kepegawaian' => [
            ['label' => 'Kontrol Telegram', 'value' => 'Tidak dapat diubah di role ini'],
            ['label' => 'Cakupan Akses', 'value' => 'Preferensi unit dan akses operasional'],
            ['label' => 'Fokus Halaman', 'value' => 'Tampilan akun dan keamanan penggunaan'],
        ],
        default => [
            ['label' => 'Kontrol Telegram', 'value' => 'Tidak dapat diubah di role ini'],
            ['label' => 'Cakupan Akses', 'value' => 'Preferensi akun dan perangkat pribadi'],
            ['label' => 'Fokus Halaman', 'value' => 'Tampilan, keamanan, dan notifikasi'],
        ],
    };

    $securityItems = [
        ['label' => 'Password', 'value' => 'Pergantian password dipusatkan di halaman profil.'],
        ['label' => 'Akses Role', 'value' => 'Hak akses sistem mengikuti role akun dan tidak dapat diubah dari sini.'],
        ['label' => 'Telegram', 'value' => in_array($user->role, ['admin', 'atasan'], true) ? 'Pastikan chat ID Telegram benar agar notifikasi tepat sasaran.' : 'Pengaturan Telegram dibatasi sesuai role.'],
    ];
@endphp

<div class="settings-v2 space-y-5">
    @if (session('success'))
        <div class="app-alert success">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="app-alert error">{{ session('error') }}</div>
    @endif

    @if ($errors->any())
        <div class="app-alert error">{{ $errors->first() }}</div>
    @endif

    <section class="settings-shell">
        <div class="settings-grid">
            <div class="settings-col space-y-4">
                <article class="settings-card">
                    <h3 class="settings-card-title">Profil Pengguna</h3>
                    <div class="profile-grid">
                        <div class="profile-avatar-wrap">
                            <div class="profile-avatar">{{ $initial }}</div>
                            <a href="{{ route('profile.edit') }}" class="profile-photo-link">Kelola Profil</a>
                        </div>

                        <div class="profile-fields">
                            <label class="field-label">Nama Lengkap</label>
                            <div class="field-box">{{ $user->nama }}</div>

                            <label class="field-label">NIP</label>
                            <div class="field-box">{{ $user->nip }}</div>

                            <label class="field-label">Peran</label>
                            <div class="field-box">{{ $roleLabel }}</div>
                        </div>
                    </div>
                </article>

                <article class="settings-card">
                    <h3 class="settings-card-title">Ringkasan Akun</h3>
                    <div class="mini-grid">
                        @foreach($summary as $item)
                            <div class="mini-item">
                                <p class="mini-label">{{ $item['label'] }}</p>
                                <p class="mini-value">{{ $item['value'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </article>

                <article class="settings-card">
                    <h3 class="settings-card-title">Keamanan</h3>
                    <div class="space-y-2">
                        @foreach($securityItems as $item)
                            <div class="mini-item">
                                <p class="mini-label">{{ $item['label'] }}</p>
                                <p class="mini-value">{{ $item['value'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </article>
            </div>

            <div class="settings-col space-y-4">
                <article class="settings-card">
                    <div class="card-row">
                        <h3 class="settings-card-title">Preferensi Tampilan</h3>
                        <span id="themeStatusLabel" class="status-pill">Mode aktif: Light Mode</span>
                    </div>

                    <div class="theme-options-grid mt-3">
                        <button type="button" class="theme-setting-card" data-theme-option="light">
                            <span class="theme-setting-name">Terang</span>
                            <span class="theme-setting-desc">Kontras tinggi dan nyaman untuk kerja siang.</span>
                        </button>
                        <button type="button" class="theme-setting-card" data-theme-option="dark">
                            <span class="theme-setting-name">Gelap</span>
                            <span class="theme-setting-desc">Nyaman dipakai di kondisi minim cahaya.</span>
                        </button>
                    </div>
                </article>

                <form action="{{ route('settings.update') }}" method="POST" class="settings-card space-y-4">
                    @csrf
                    @method('PUT')

                    <h3 class="settings-card-title">Pemberitahuan Telegram</h3>

                    @if($canManageTelegramBotToken)
                        <div>
                            <label class="field-label">Bot Token</label>
                            <input
                                type="text"
                                name="telegram_bot_token"
                                value="{{ old('telegram_bot_token', $telegramBotToken) }}"
                                class="field-input"
                                placeholder="Masukkan token bot Telegram"
                            >
                        </div>
                    @endif

                    @if($canManageTelegramChatId)
                        <div>
                            <label class="field-label">Telegram Chat ID</label>
                            <input
                                type="text"
                                name="telegram_chat_id"
                                value="{{ old('telegram_chat_id', $user->telegram_chat_id) }}"
                                class="field-input"
                                placeholder="Masukkan chat ID Telegram"
                            >
                        </div>
                    @endif

                    @if(!$canManageTelegramBotToken && !$canManageTelegramChatId)
                        <p class="text-sm leading-6 text-slate-300">Role akun Anda tidak memiliki pengaturan Telegram yang dapat diubah. Jika butuh perubahan akses, hubungi admin.</p>
                    @endif

                    @if($canManageTelegramBotToken || $canManageTelegramChatId)
                        <div class="flex flex-wrap gap-2">
                            <button class="btn-main">Simpan Perubahan</button>
                            <a href="{{ route('settings.edit') }}" class="btn-soft">Batal</a>
                        </div>
                    @endif
                </form>

                <article class="settings-card">
                    <h3 class="settings-card-title">Info Setelan</h3>
                    <div class="mini-grid">
                        @foreach($settingHighlights as $item)
                            <div class="mini-item">
                                <p class="mini-label">{{ $item['label'] }}</p>
                                <p class="mini-value">{{ $item['value'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </article>
            </div>
        </div>
    </section>
</div>

<style>
    .settings-shell {
        border: 1px solid #d7e5fb;
        border-radius: 22px;
        background:
            radial-gradient(circle at top right, rgba(59, 130, 246, 0.16), transparent 32%),
            linear-gradient(155deg, #eff6ff 0%, #ffffff 52%, #f8fbff 100%);
        padding: 18px;
        box-shadow: 0 18px 38px rgba(37, 99, 235, 0.10);
    }
    .settings-grid {
        display: grid;
        gap: 14px;
        grid-template-columns: 1.05fr 1fr;
    }

    .settings-card {
        border: 1px solid #d7e4f8;
        border-radius: 16px;
        background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
        padding: 16px;
    }

    .settings-card-title {
        color: #0f172a;
        font-size: 22px;
        font-weight: 700;
        margin-bottom: 10px;
    }

    .card-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .status-pill {
        display: inline-flex;
        align-items: center;
        border-radius: 999px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1d4ed8;
        padding: 4px 10px;
        font-size: 11px;
        font-weight: 700;
    }

    .profile-grid {
        display: grid;
        grid-template-columns: 132px minmax(0, 1fr);
        gap: 14px;
        align-items: center;
    }

    .profile-avatar-wrap {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
    }

    .profile-avatar {
        width: 92px;
        height: 92px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 44px;
        font-weight: 800;
        color: #fff;
        background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        border: 3px solid rgba(191, 219, 254, 0.5);
    }

    .profile-photo-link {
        color: #2563eb;
        font-size: 12px;
        font-weight: 700;
    }

    .profile-photo-link:hover {
        color: #1d4ed8;
        text-decoration: underline;
    }

    .profile-fields {
        display: grid;
        gap: 8px;
    }

    .field-label {
        color: #64748b;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
    }

    .field-box,
    .field-input {
        border: 1px solid #d5e2f5;
        border-radius: 10px;
        background: #f8fbff;
        padding: 10px 12px;
        color: #0f172a;
        font-size: 14px;
        line-height: 1.35;
    }

    .field-input {
        width: 100%;
        outline: none;
    }

    .field-input:focus {
        border-color: rgba(96, 165, 250, 0.62);
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.16);
    }

    .theme-options-grid {
        display: grid;
        gap: 10px;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .theme-setting-card {
        border: 1px solid #d6e2f6;
        border-radius: 12px;
        background: #ffffff;
        padding: 12px;
        text-align: left;
        transition: all .18s ease;
    }

    .theme-setting-card:hover {
        border-color: rgba(37, 99, 235, 0.42);
        background: #f3f8ff;
    }

    .theme-setting-card.is-active {
        border-color: #2563eb;
        background: linear-gradient(180deg, #eff6ff 0%, #e6f0ff 100%);
        box-shadow: 0 10px 24px rgba(37, 99, 235, 0.16);
    }

    .theme-setting-name {
        display: block;
        color: #0f172a;
        font-weight: 700;
    }

    .theme-setting-desc {
        margin-top: 4px;
        display: block;
        color: #64748b;
        font-size: 12px;
    }

    .mini-grid {
        display: grid;
        gap: 10px;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .mini-item {
        border: 1px solid #d7e3f6;
        border-radius: 10px;
        background: #f8fbff;
        padding: 10px 12px;
    }

    .mini-label {
        color: #64748b;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .mini-value {
        margin-top: 6px;
        color: #0f172a;
        font-size: 13px;
        font-weight: 600;
        line-height: 1.4;
    }

    body.theme-dark .settings-shell {
        border-color: rgba(71, 85, 105, 0.52);
        background:
            radial-gradient(circle at top right, rgba(59, 130, 246, 0.20), transparent 36%),
            linear-gradient(155deg, #12223f 0%, #0f1b33 55%, #0f203c 100%);
    }
    body.theme-dark .settings-card {
        border-color: rgba(100, 116, 139, 0.46);
        background: linear-gradient(180deg, rgba(15, 23, 42, 0.95) 0%, rgba(19, 31, 55, 0.95) 100%);
    }

    body.theme-dark .settings-title,
    body.theme-dark .settings-card-title,
    body.theme-dark .theme-setting-name,
    body.theme-dark .mini-value,
    body.theme-dark .field-box,
    body.theme-dark .field-input,
    body.theme-dark .settings-subtitle,
    body.theme-dark .field-label,
    body.theme-dark .theme-setting-desc,
    body.theme-dark .mini-label {
        color: #94a3b8;
    }
    body.theme-dark .field-box,
    body.theme-dark .field-input,
    body.theme-dark .mini-item,
    body.theme-dark .theme-setting-card {
        border-color: rgba(100, 116, 139, 0.44);
        background: rgba(15, 23, 42, 0.72);
    }
    body.theme-dark .status-pill {
        background: rgba(37, 99, 235, 0.18);
        border-color: rgba(96, 165, 250, 0.42);
        color: #bfdbfe;
    }
    @media (max-width: 1024px) {
        .settings-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 640px) {
        .settings-title {
            font-size: 22px;
        }

        .profile-grid {
            grid-template-columns: 1fr;
            justify-items: center;
        }

        .profile-fields {
            width: 100%;
        }

        .theme-options-grid,
        .mini-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<script>
    (() => {
        const themeCards = document.querySelectorAll('.theme-setting-card[data-theme-option]');
        const statusLabel = document.getElementById('themeStatusLabel');

        const syncThemeCards = () => {
            const activeTheme = document.body.classList.contains('theme-dark') ? 'dark' : 'light';
            themeCards.forEach((card) => {
                card.classList.toggle('is-active', card.dataset.themeOption === activeTheme);
            });

            if (statusLabel) {
                statusLabel.textContent = `Mode aktif: ${activeTheme === 'dark' ? 'Dark Mode' : 'Light Mode'}`;
            }
        };

        themeCards.forEach((card) => {
            card.addEventListener('click', () => {
                window.setAppTheme(card.dataset.themeOption);
                syncThemeCards();
            });
        });

        syncThemeCards();
    })();
</script>
@endsection









