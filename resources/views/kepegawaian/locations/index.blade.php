@extends('layouts.app')

@section('title', 'Penetapan Lokasi Absen Pegawai')
@section('header_note', 'Tentukan lokasi absen pegawai dan aktifkan atau nonaktifkan radius validasinya sesuai kebutuhan unit kerja Anda.')

@section('content')
@php
    $pegawaiItems = $pegawai->getCollection();
    $radiusActiveCount = $supportsRadiusToggle
        ? $pegawaiItems->filter(fn ($item) => (bool) ($item->is_presensi_radius_active ?? true))->count()
        : $pegawaiItems->count();
@endphp

<style>
    .location-hero {
        position: relative;
        overflow: hidden;
        padding: 28px;
        border-radius: 28px;
        background:
            radial-gradient(circle at top right, rgba(255,255,255,.34) 0, rgba(255,255,255,0) 24%),
            linear-gradient(135deg, #183b75 0%, #315fce 52%, #7eb7d0 100%);
        color: #fff;
        box-shadow: 0 24px 40px rgba(49, 95, 206, 0.18);
    }

    .location-hero::before,
    .location-hero::after {
        content: '';
        position: absolute;
        border-radius: 999px;
        background: rgba(255,255,255,.12);
        pointer-events: none;
    }

    .location-hero::before {
        width: 220px;
        height: 220px;
        right: -70px;
        top: -90px;
    }

    .location-hero::after {
        width: 160px;
        height: 160px;
        left: -40px;
        bottom: -90px;
    }

    .location-hero-grid {
        position: relative;
        z-index: 1;
        display: grid;
        gap: 18px;
        grid-template-columns: minmax(0, 1.5fr) minmax(280px, 0.9fr);
        align-items: end;
    }

    .location-hero-eyebrow {
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .18em;
        text-transform: uppercase;
        color: rgba(232, 241, 255, 0.84);
    }

    .location-hero-title {
        margin-top: 10px;
        font-size: clamp(1.45rem, 2.8vw, 2.2rem);
        line-height: 1.12;
        font-weight: 800;
        letter-spacing: -0.03em;
    }

    .location-hero-note {
        margin-top: 12px;
        max-width: 760px;
        font-size: 14px;
        line-height: 1.7;
        color: rgba(239, 246, 255, 0.92);
    }

    .location-hero-stats {
        display: grid;
        gap: 12px;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .location-stat-card {
        border-radius: 22px;
        padding: 16px 18px;
        background: rgba(255,255,255,.16);
        border: 1px solid rgba(255,255,255,.22);
        backdrop-filter: blur(10px);
        box-shadow: inset 0 1px 0 rgba(255,255,255,.15);
    }

    .location-stat-label {
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .12em;
        text-transform: uppercase;
        color: rgba(225, 237, 255, 0.86);
    }

    .location-stat-value {
        margin-top: 10px;
        font-size: 1.9rem;
        line-height: 1;
        font-weight: 800;
    }

    .location-stat-note {
        margin-top: 8px;
        font-size: 12px;
        line-height: 1.5;
        color: rgba(235, 244, 255, 0.9);
    }

    .location-table-panel {
        overflow: hidden;
        border-radius: 26px;
        border: 1px solid #d5e1f0;
        background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
        box-shadow: 0 18px 34px rgba(67, 92, 132, 0.09);
    }

    .location-table-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 20px 22px 16px;
        border-bottom: 1px solid #e0e8f4;
        background:
            radial-gradient(circle at top left, rgba(129, 169, 227, .16) 0, rgba(129, 169, 227, 0) 30%),
            linear-gradient(180deg, #fbfdff 0%, #f5f9ff 100%);
    }

    .location-table-title {
        font-size: 1rem;
        font-weight: 800;
        color: #17345f;
    }

    .location-table-note {
        margin-top: 4px;
        font-size: 13px;
        color: #6b7e99;
    }

    .location-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 14px;
        border-radius: 999px;
        background: #eaf2ff;
        color: #275fc6;
        font-size: 12px;
        font-weight: 800;
        white-space: nowrap;
    }

    .location-pill::before {
        content: '';
        width: 8px;
        height: 8px;
        border-radius: 999px;
        background: currentColor;
        box-shadow: 0 0 0 5px rgba(39, 95, 198, .12);
    }

    .location-table-wrap {
        overflow-x: auto;
    }

    .location-table {
        min-width: 1080px;
    }

    .location-employee {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .location-avatar {
        width: 48px;
        height: 48px;
        border-radius: 16px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #edf4ff 0%, #dce8ff 100%);
        border: 1px solid #cdddf8;
        color: #1f4d96;
        font-size: 15px;
        font-weight: 800;
        letter-spacing: .02em;
        flex-shrink: 0;
    }

    .location-name {
        font-size: 15px;
        font-weight: 800;
        color: #17345f;
    }

    .location-subtext {
        margin-top: 3px;
        font-size: 12px;
        color: #7890ac;
    }

    .location-nip {
        font-size: 15px;
        font-weight: 700;
        color: #264370;
        letter-spacing: .01em;
    }

    .location-unit-card {
        border-radius: 16px;
        padding: 12px 14px;
        background: linear-gradient(180deg, #fbfdff 0%, #f1f6fd 100%);
        border: 1px solid #d8e3f1;
    }

    .location-unit-card strong {
        display: block;
        font-size: 13px;
        font-weight: 800;
        color: #183153;
    }

    .location-unit-card span {
        display: block;
        margin-top: 4px;
        font-size: 12px;
        line-height: 1.55;
        color: #6d83a0;
    }

    .location-select-shell {
        border-radius: 18px;
        padding: 12px;
        background: linear-gradient(180deg, #fafdff 0%, #eef4fd 100%);
        border: 1px solid #d7e3f2;
    }

    .location-select-label {
        display: block;
        margin-bottom: 8px;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .12em;
        text-transform: uppercase;
        color: #7086a6;
    }

    .location-select-shell .app-select {
        min-height: 48px;
        border-radius: 14px;
        background: #fff;
        border-color: #c7d6e9;
        font-size: 14px;
        font-weight: 700;
        color: #183153;
    }

    .radius-control {
        display: inline-flex;
        align-items: center;
        gap: 12px;
        border-radius: 18px;
        padding: 10px 12px;
        background: linear-gradient(180deg, #fbfdff 0%, #f2f7ff 100%);
        border: 1px solid #d8e4f3;
        min-width: 180px;
    }

    .radius-control.is-inactive {
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
    }

    .radius-switch {
        position: relative;
        width: 54px;
        height: 32px;
        flex-shrink: 0;
    }

    .radius-switch input {
        position: absolute;
        inset: 0;
        opacity: 0;
        margin: 0;
        cursor: pointer;
        z-index: 2;
    }

    .radius-switch-track {
        position: absolute;
        inset: 0;
        border-radius: 999px;
        background: linear-gradient(180deg, #d5dfec 0%, #c6d2e4 100%);
        box-shadow: inset 0 1px 3px rgba(15, 23, 42, 0.12);
        transition: .2s ease;
    }

    .radius-switch-thumb {
        position: absolute;
        top: 4px;
        left: 4px;
        width: 24px;
        height: 24px;
        border-radius: 999px;
        background: #ffffff;
        box-shadow: 0 6px 14px rgba(15, 23, 42, 0.18);
        transition: .2s ease;
    }

    .radius-switch input:checked + .radius-switch-track {
        background: linear-gradient(180deg, #4e82ef 0%, #315fce 100%);
    }

    .radius-switch input:checked + .radius-switch-track .radius-switch-thumb {
        transform: translateX(22px);
    }

    .radius-switch input:focus-visible + .radius-switch-track {
        outline: 0;
        box-shadow: 0 0 0 4px rgba(59, 130, 246, .16);
    }

    .radius-meta {
        display: grid;
        gap: 4px;
    }

    .radius-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: fit-content;
        min-width: 90px;
        padding: 6px 10px;
        border-radius: 999px;
        background: #e9f7ef;
        color: #15803d;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .04em;
        text-transform: uppercase;
    }

    .radius-badge.is-inactive {
        background: #f1f5f9;
        color: #64748b;
    }

    .radius-caption {
        font-size: 12px;
        line-height: 1.45;
        color: #7a8ea9;
    }

    .location-submit-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 18px 22px 22px;
        border-top: 1px solid #dde6f2;
        background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
    }

    .location-submit-note {
        font-size: 13px;
        color: #6d83a0;
    }

    .location-submit-bar .btn-main {
        min-width: 220px;
        min-height: 48px;
        border-radius: 16px;
        box-shadow: 0 16px 28px rgba(49, 95, 206, .2);
    }

    .location-empty {
        padding: 42px 18px !important;
        text-align: center;
        color: #7a8ea9 !important;
        font-size: 14px;
    }

    @media (max-width: 1024px) {
        .location-hero-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 768px) {
        .location-hero {
            padding: 22px;
            border-radius: 22px;
        }

        .location-hero-stats {
            grid-template-columns: 1fr;
        }

        .location-table-toolbar,
        .location-submit-bar {
            flex-direction: column;
            align-items: stretch;
        }

        .location-submit-bar .btn-main {
            width: 100%;
            min-width: 0;
        }
    }
</style>

<div class="space-y-5">
    @if(session('success'))
        <div class="app-alert success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="app-alert error">{{ $errors->first() }}</div>
    @endif

    <section class="location-hero">
        <div class="location-hero-grid">
            <div>
                <p class="location-hero-eyebrow">Manajemen Radius Presensi</p>
                <h3 class="location-hero-title">Unit Kerja {{ $managedUnit->nama_unit }}</h3>
                <p class="location-hero-note">
                    Pilih lokasi absen untuk tiap pegawai, lalu tentukan apakah radius validasi tetap diberlakukan. Saat radius nonaktif, lokasi absen tetap tercatat sebagai referensi, tetapi pegawai bisa melakukan presensi dari mana saja.
                </p>
            </div>

            <div class="location-hero-stats">
                <div class="location-stat-card">
                    <div class="location-stat-label">Lokasi Tersedia</div>
                    <div class="location-stat-value">{{ $availableLocations->count() }}</div>
                    <div class="location-stat-note">Semua lokasi yang bisa dipilih untuk pegawai unit ini.</div>
                </div>
                <div class="location-stat-card">
                    <div class="location-stat-label">Radius Aktif</div>
                    <div class="location-stat-value">{{ $radiusActiveCount }}</div>
                    <div class="location-stat-note">Jumlah pegawai di halaman ini yang masih memakai pembatasan radius.</div>
                </div>
            </div>
        </div>
    </section>

    <form action="{{ route('kepegawaian.locations.assign') }}" method="POST" class="location-table-panel">
        @csrf
        @method('PUT')

        <div class="location-table-toolbar">
            <div>
                <h4 class="location-table-title">Penetapan Lokasi dan Radius Pegawai</h4>
                <p class="location-table-note">Atur lokasi absen dan status radius dalam satu halaman agar lebih cepat diperbarui.</p>
            </div>
            <span class="location-pill">{{ $pegawai->total() }} pegawai terdata</span>
            @if($supportsRadiusToggle)
                <div style="display:flex; align-items:center; gap:10px;">
                    <span class="location-pill">Semua Radius</span>

                    <label class="radius-switch">
                        <input type="checkbox" id="toggle-all-radius">
                        <span class="radius-switch-track">
                            <span class="radius-switch-thumb"></span>
                        </span>
                    </label>
                </div>
            @endif
        </div>

        <div class="table-wrap location-table-wrap border-0">
            <table class="app-table location-table">
                <thead>
                    <tr>
                        <th>PEGAWAI</th>
                        <th>NIP</th>
                        <th>UNIT KERJA</th>
                        <th>LOKASI ABSEN</th>
                        <th>STATUS RADIUS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pegawai as $item)
                        @php
                            $pegawaiName = trim((string) $item->nama);
                            $initials = collect(preg_split('/\s+/', $pegawaiName, -1, PREG_SPLIT_NO_EMPTY))
                                ->take(2)
                                ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
                                ->implode('');
                            $radiusEnabled = (bool) ($item->is_presensi_radius_active ?? true);
                        @endphp
                        <tr>
                            <td>
                                <div class="location-employee">
                                    <span class="location-avatar">{{ $initials !== '' ? $initials : 'PG' }}</span>
                                    <div>
                                        <div class="location-name">{{ $item->nama }}</div>
                                        <div class="location-subtext">Pengaturan presensi pegawai</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="location-nip">{{ $item->nip }}</div>
                                <div class="location-subtext">Nomor induk pegawai</div>
                            </td>
                            <td>
                                <div class="location-unit-card">
                                    <strong>{{ $item->unitKerja?->nama_unit ?? '-' }}</strong>
                                    <span>Lokasi unit ini akan tetap menjadi referensi walau radius dimatikan.</span>
                                </div>
                            </td>
                            <td>
                                <div class="location-select-shell">
                                    <label class="location-select-label" for="assignment_{{ $item->id }}">Lokasi Pilihan</label>
                                    <select id="assignment_{{ $item->id }}" name="assignments[{{ $item->id }}]" class="app-select">
                                        <option value="">Belum ditetapkan</option>
                                        @foreach($availableLocations as $location)
                                            <option value="{{ $location->id }}" {{ (string) $item->presensi_location_id === (string) $location->id ? 'selected' : '' }}>
                                                {{ $location->nama_lokasi }}{{ $location->unitKerja ? ' - ' . $location->unitKerja->nama_unit : ' - Global' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </td>
                            <td>
                                @if($supportsRadiusToggle)
                                    <label class="radius-control {{ $radiusEnabled ? '' : 'is-inactive' }}" data-radius-control>
                                        <span class="radius-switch">
                                            <input
                                                type="checkbox"
                                                name="radius_statuses[{{ $item->id }}]"
                                                value="1"
                                                {{ $radiusEnabled ? 'checked' : '' }}
                                                data-radius-toggle
                                            >
                                            <span class="radius-switch-track">
                                                <span class="radius-switch-thumb"></span>
                                            </span>
                                        </span>
                                        <span class="radius-meta">
                                            <span class="radius-badge {{ $radiusEnabled ? '' : 'is-inactive' }}" data-radius-badge>
                                                {{ $radiusEnabled ? 'Aktif' : 'Nonaktif' }}
                                            </span>
                                            <span class="radius-caption" data-radius-caption>
                                                {{ $radiusEnabled ? 'Pegawai wajib berada dalam radius lokasi.' : 'Pegawai boleh absen dari lokasi mana saja.' }}
                                            </span>
                                        </span>
                                    </label>
                                @else
                                    <span class="radius-badge">Aktif</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="location-empty">Belum ada pegawai pada unit kerja ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <x-table-pagination :paginator="$pegawai" :show-info="false" />
        </div>

        <div class="location-submit-bar">
            <p class="location-submit-note">Perubahan lokasi dan status radius akan langsung diterapkan ke pegawai setelah disimpan.</p>
            <button type="submit" class="btn-main">Simpan Lokasi dan Radius</button>
        </div>
    </form>
</div>

<script>
    (() => {
        document.querySelectorAll('[data-radius-control]').forEach((control) => {
            const checkbox = control.querySelector('[data-radius-toggle]');
            const badge = control.querySelector('[data-radius-badge]');
            const caption = control.querySelector('[data-radius-caption]');

            if (!checkbox || !badge || !caption) {
                return;
            }

            const sync = () => {
                const isActive = checkbox.checked;
                control.classList.toggle('is-inactive', !isActive);
                badge.classList.toggle('is-inactive', !isActive);
                badge.textContent = isActive ? 'Aktif' : 'Nonaktif';
                caption.textContent = isActive
                    ? 'Pegawai wajib berada dalam radius lokasi.'
                    : 'Pegawai boleh absen dari lokasi mana saja.';
            };

            checkbox.addEventListener('change', sync);
            sync();
        });
    })();
</script>

<script>
    // TOGGLE SEMUA RADIUS
    const toggleAll = document.getElementById('toggle-all-radius');

    if (toggleAll) {
        toggleAll.addEventListener('change', () => {
            const isChecked = toggleAll.checked;

            document.querySelectorAll('[data-radius-toggle]').forEach((checkbox) => {
                checkbox.checked = isChecked;

                // trigger UI update yang sudah ada
                checkbox.dispatchEvent(new Event('change'));
            });
        });
    }

    // AUTO SYNC (biar toggle global ikut update)
    const syncToggleAll = () => {
        const all = document.querySelectorAll('[data-radius-toggle]');
        const active = document.querySelectorAll('[data-radius-toggle]:checked');

        if (toggleAll) {
            toggleAll.checked = all.length > 0 && all.length === active.length;
     }
    };

    document.querySelectorAll('[data-radius-toggle]').forEach(cb => {
        cb.addEventListener('change', syncToggleAll);
    });

    syncToggleAll();
</script>
@endsection
