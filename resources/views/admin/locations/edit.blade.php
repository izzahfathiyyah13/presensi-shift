@extends('layouts.app')

@section('title', 'Edit Lokasi')
@section('header_note', $isScopedByUnit ? 'Perbarui koordinat dan radius referensi presensi untuk unit kerja Anda.' : 'Perbarui koordinat dan radius referensi lokasi presensi.')
@section('header_actions')
    <a href="{{ route($routePrefix . '.locations.index') }}" class="btn-soft">Kembali</a>
@endsection

@section('content')
<div class="mx-auto max-w-3xl space-y-4">
    @if($errors->any())
        <div class="app-alert error">{{ $errors->first() }}</div>
    @endif

    <div class="grid gap-4 md:grid-cols-2">
        <div class="panel p-5">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Lokasi Presensi</p>
            <p class="mt-2 text-lg font-bold text-slate-900">{{ $location->nama_lokasi }}</p>
            <p class="mt-1 text-sm text-slate-500">{{ $location->unitKerja?->nama_unit ?? 'Global / Semua Unit' }}</p>
        </div>
        <div class="panel p-5">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Radius Saat Ini</p>
            <p class="mt-2 text-lg font-bold text-slate-900">{{ number_format($location->radius_meter) }} meter</p>
            <p class="mt-1 text-sm text-slate-500">Ubah seperlunya agar area presensi tetap akurat.</p>
        </div>
    </div>

    <form method="POST" action="{{ route($routePrefix . '.locations.update', $location->id) }}" class="panel p-6 space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label class="app-label">Nama Lokasi *</label>
            <input class="app-input" name="nama_lokasi" value="{{ old('nama_lokasi', $location->nama_lokasi) }}" required>
        </div>

        <div>
            <label class="app-label">Unit Kerja</label>
            @if($isScopedByUnit && $managedUnit)
                <input type="hidden" name="unit_id" value="{{ $managedUnit->id }}">
                <div class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm font-semibold text-blue-800">
                    {{ $managedUnit->nama_unit }}
                </div>
            @else
                <select name="unit_id" class="app-select">
                    <option value="">Global / Semua Unit</option>
                    @foreach($unitKerjas as $unit)
                        <option value="{{ $unit->id }}" {{ (string) old('unit_id', $location->unit_id) === (string) $unit->id ? 'selected' : '' }}>{{ $unit->nama_unit }}</option>
                    @endforeach
                </select>
            @endif
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="app-label">Latitude *</label>
                <input id="latitude" class="app-input" name="latitude" value="{{ old('latitude', $location->latitude) }}" required>
            </div>
            <div>
                <label class="app-label">Longitude *</label>
                <input id="longitude" class="app-input" name="longitude" value="{{ old('longitude', $location->longitude) }}" required>
            </div>
        </div>

        <div>
            <label class="app-label">Radius (meter) *</label>
            <input id="radius_meter" type="number" min="10" max="10000" class="app-input" name="radius_meter" value="{{ old('radius_meter', $location->radius_meter) }}" required>
        </div>

        <div>
            <label class="app-label">Alamat</label>
            <textarea id="alamat" class="app-textarea" rows="3" name="alamat">{{ old('alamat', $location->alamat) }}</textarea>
        </div>

        <div class="grid gap-4 md:grid-cols-[1.2fr_0.8fr]">
            <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-5 text-center">
                <p id="previewText" class="text-sm text-slate-500">Masukkan koordinat untuk melihat preview lokasi.</p>
                <p id="previewRadius" class="mt-1 text-xs text-slate-400"></p>
                <p id="previewAddress" class="mt-1 text-xs text-slate-400"></p>
                <a id="previewMapsLink" href="#" target="_blank" class="mt-3 inline-block hidden text-sm font-semibold text-blue-600 hover:underline">Buka di Google Maps</a>
            </div>
            <div class="flex flex-col gap-2">
                <button type="button" id="btnUseCurrentLocation" class="btn-soft">Gunakan Lokasi Saat Ini</button>
                <button class="btn-main">Update Lokasi</button>
            </div>
        </div>
    </form>
</div>

<script>
(() => {
    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const radiusInput = document.getElementById('radius_meter');
    const addressInput = document.getElementById('alamat');
    const previewText = document.getElementById('previewText');
    const previewRadius = document.getElementById('previewRadius');
    const previewAddress = document.getElementById('previewAddress');
    const mapsLink = document.getElementById('previewMapsLink');
    const btnCurrent = document.getElementById('btnUseCurrentLocation');
    function updatePreview() {
        const lat = parseFloat(latInput.value);
        const lng = parseFloat(lngInput.value);
        const radius = parseInt(radiusInput.value || '0', 10);

        if (Number.isFinite(lat) && Number.isFinite(lng)) {
            previewText.textContent = `Titik: ${lat.toFixed(6)}, ${lng.toFixed(6)}`;
            previewRadius.textContent = Number.isFinite(radius) && radius > 0
                ? `Radius validasi: ${radius} meter`
                : '';
            previewAddress.textContent = addressInput?.value?.trim()
                ? `Alamat: ${addressInput.value.trim()}`
                : '';
            mapsLink.href = `https://www.google.com/maps?q=${lat},${lng}`;
            mapsLink.classList.remove('hidden');
            return;
        }

        previewText.textContent = 'Masukkan koordinat untuk melihat preview lokasi.';
        previewRadius.textContent = '';
        previewAddress.textContent = '';
        mapsLink.classList.add('hidden');
    }

    latInput?.addEventListener('input', updatePreview);
    lngInput?.addEventListener('input', updatePreview);
    radiusInput?.addEventListener('input', updatePreview);
    addressInput?.addEventListener('input', updatePreview);

    btnCurrent?.addEventListener('click', () => {
        if (!navigator.geolocation) {
            previewText.textContent = 'Browser tidak mendukung geolocation.';
            return;
        }

        btnCurrent.disabled = true;
        btnCurrent.textContent = 'Mengambil lokasi...';

        navigator.geolocation.getCurrentPosition(
            (position) => {
                latInput.value = position.coords.latitude.toFixed(6);
                lngInput.value = position.coords.longitude.toFixed(6);
                updatePreview();
                btnCurrent.disabled = false;
                btnCurrent.textContent = 'Gunakan Lokasi Saat Ini';
            },
            () => {
                previewText.textContent = 'Gagal mengambil lokasi saat ini.';
                btnCurrent.disabled = false;
                btnCurrent.textContent = 'Gunakan Lokasi Saat Ini';
            }
        );
    });

    updatePreview();
})();
</script>
@endsection

