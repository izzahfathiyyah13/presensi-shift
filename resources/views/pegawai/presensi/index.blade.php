@extends('layouts.app')

@section('title', 'Presensi Pegawai')
@section('header_note', 'Lakukan presensi sesuai jadwal dan window waktu aktif.')

@section('content')
<div class="space-y-6">
    @if (!empty($errorMessage))
        <div class="rounded-xl border border-red-200 bg-red-50 p-6 text-red-800 shadow">
            <h3 class="mb-2 font-semibold">Akses Ditolak</h3>
            <p>{{ $errorMessage }}</p>
        </div>
    @else
    <div class="panel p-6">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="text-xl font-semibold text-gray-900">Presensi Hari Ini</h2>
                <p class="text-sm text-gray-500">{{ now()->translatedFormat('l, d F Y') }}</p>
            </div>
            @if ($shiftSchedule)
                <div class="rounded-lg bg-blue-50 px-4 py-2 text-sm text-blue-800">
                    Shift:
                    <span class="font-semibold">{{ $shiftSchedule->shift?->nama_shift ?? '-' }}</span>
                    ({{ $shiftSchedule->shift?->jam_masuk ?? '-' }} - {{ $shiftSchedule->shift?->jam_keluar ?? '-' }})
                </div>
            @endif
        </div>
    </div>

    @if (!empty($windowInfo) && empty($hasIzinToday))
        <div class="rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-700">
            Mode aktif: <span class="font-semibold">{{ strtoupper($presensiMode) }}</span> | Window: {{ $windowInfo }}
        </div>
    @endif

    @if ($activeLocation && empty($hasIzinToday))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            Lokasi absen:
            <span class="font-semibold">{{ $activeLocation->nama_lokasi }}</span>
            | Radius:
            <span class="font-semibold">{{ number_format($activeLocation->radius_meter) }} meter</span>
            | Status Radius:
            <span class="font-semibold">{{ $isRadiusValidationActive ? 'Aktif' : 'Nonaktif' }}</span>
            | Titik:
            {{ number_format($activeLocation->latitude, 6) }}, {{ number_format($activeLocation->longitude, 6) }}
        </div>
    @elseif ($shiftSchedule && !empty($presensiMode) && empty($hasIzinToday))
        <div class="rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
            Lokasi absen belum ditetapkan atau radius sedang nonaktif. Presensi berjalan dalam mode <span class="font-semibold">Free Radius</span> (bisa absen dari lokasi mana saja).
        </div>
    @endif

    @if ($shiftSchedule && !empty($presensiMode) && empty($hasIzinToday))
        <div class="panel p-5">
            <h3 class="mb-2 text-sm font-semibold text-slate-900">Panduan Singkat Presensi</h3>
            <ol class="list-decimal space-y-1 pl-5 text-sm text-slate-600">
                <li>Pastikan wajah terlihat jelas dan pencahayaan cukup.</li>
                <li>Izinkan akses kamera dan lokasi saat diminta browser.</li>
                <li>Pastikan wajah terdeteksi kamera sebelum ambil foto.</li>
                <li>Klik <span class="font-semibold">Ambil Foto</span>, lalu klik <span class="font-semibold">Kirim Presensi</span>.</li>
            </ol>
            <p class="mt-2 text-xs text-slate-500">Catatan: foto hanya bisa diambil dari kamera langsung, bukan dari galeri, dan otomatis dioptimalkan agar tetap ringan di perangkat mobile.</p>
        </div>
    @endif

    @if (session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    @if (!empty($hasIzinToday))
        <div class="rounded-xl border border-blue-200 bg-blue-50 p-6 text-blue-800 shadow">
            Anda sudah tercatat izin pada tanggal <span class="font-semibold">{{ \Carbon\Carbon::parse($presensiDate)->translatedFormat('d F Y') }}</span>. Presensi masuk maupun keluar dinonaktifkan untuk tanggal ini.
        </div>
    @elseif (!empty($presensiBlockedMessage))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-6 text-emerald-800 shadow">
            {{ $presensiBlockedMessage }} Tanggal:
            <span class="font-semibold">{{ \Carbon\Carbon::parse($presensiDate)->translatedFormat('d F Y') }}</span>.
        </div>
    @elseif (!$shiftSchedule)
        <div class="rounded-xl border border-yellow-200 bg-yellow-50 p-6 text-yellow-800 shadow">
            Tidak ada jadwal shift untuk hari ini. Hubungi admin jika ini tidak sesuai.
        </div>
    @elseif (empty($presensiMode))
        <div class="rounded-xl border border-yellow-200 bg-yellow-50 p-6 text-yellow-800 shadow">
            {{ $outsideMessage ?? 'Presensi belum tersedia atau sudah ditutup.' }}
        </div>
    @else
        <form id="presensiForm" method="POST" action="{{ route('pegawai.presensi.store') }}" enctype="multipart/form-data" class="grid gap-6 lg:grid-cols-5">
            @csrf

            <input type="hidden" name="latitude" id="latitude">
            <input type="hidden" name="longitude" id="longitude">
            <input type="hidden" name="gps_accuracy_meter" id="gps_accuracy_meter">
            <input type="hidden" name="gps_captured_at" id="gps_captured_at">
            <input type="hidden" name="client_mobile_check" id="client_mobile_check" value="0">
            <input type="hidden" name="client_security_check" id="client_security_check" value="0">
            <input type="hidden" name="client_platform" id="client_platform" value="">
            <input type="hidden" name="client_ua_platform" id="client_ua_platform" value="">
            <input type="file" name="foto" id="foto_file" accept="image/webp" class="hidden">

            <div class="lg:col-span-3 panel p-6">
                <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <h3 class="font-semibold text-gray-900">Kamera Presensi</h3>
                    <span id="clock" class="rounded bg-gray-100 px-3 py-1 text-sm text-gray-700"></span>
                </div>

                <div class="relative overflow-hidden rounded-xl border border-gray-200 bg-black">
                    <video id="video" autoplay playsinline class="h-[320px] w-full object-cover"></video>
                    <canvas id="overlay" class="absolute left-0 top-0 h-full w-full pointer-events-none"></canvas>
                </div>

                <canvas id="canvas" class="hidden"></canvas>

                <div class="mt-4 flex flex-wrap gap-3">
                    <button
                        type="button"
                        id="btnFoto"
                        onclick="takePhoto()"
                        class="rounded-lg bg-[#6f93c9] px-4 py-2 text-sm font-medium text-white hover:bg-[#5f83bb] disabled:cursor-not-allowed disabled:bg-[#b9c9e3]"
                        disabled
                    >
                        Ambil Foto
                    </button>

                    <button
                        type="submit"
                        id="btnSubmit"
                        class="rounded-lg bg-[#7eae8f] px-4 py-2 text-sm font-medium text-white hover:bg-[#6c9d7e] disabled:cursor-not-allowed disabled:bg-[#bfd6c7]"
                        disabled
                    >
                        Kirim Presensi {{ ucfirst($presensiMode) }}
                    </button>
                </div>
                <p class="mt-2 text-xs text-slate-500">Tombol <span class="font-semibold">Ambil Foto</span> aktif setelah wajah terdeteksi.</p>
            </div>

            <div class="space-y-4 lg:col-span-2">
                <div class="panel p-5">
                    <h3 class="mb-3 font-semibold text-gray-900">Status Verifikasi</h3>
                    <div id="statusBox" class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                        Menunggu deteksi wajah...
                    </div>
                </div>

                <div class="panel p-5">
                    <h3 class="mb-3 font-semibold text-gray-900">Lokasi</h3>
                    <p id="gpsStatus" class="text-sm text-gray-600">Mendeteksi lokasi...</p>
                        <p id="radiusStatus" class="mt-2 text-sm text-slate-600">
                            @if ($activeLocation)
                                Validasi radius terhadap {{ $activeLocation->nama_lokasi }} sedang dipersiapkan.
                            @else
                                Lokasi absen belum tersedia.
                            @endif
                        </p>
                    <p class="mt-2 text-xs text-gray-500">Pastikan GPS/browser location permission diizinkan.</p>
                </div>

                <div class="panel p-5">
                    <h3 class="mb-3 font-semibold text-gray-900">Preview Foto</h3>
                    <div class="overflow-hidden rounded-lg border border-dashed border-gray-300 bg-gray-50">
                        <img id="preview" alt="Preview foto presensi" class="h-40 w-full object-cover opacity-0 transition">
                    </div>
                </div>
            </div>
        </form>
    @endif
    @endif
</div>

@if ($shiftSchedule && !empty($presensiMode) && empty($hasIzinToday))
{{-- Security: Anti-Bypass Script --}}
@include('components.anti-bypass-script')

<script src="{{ asset('js/face-api.min.js') }}"></script>
<script id="active-location-json" type="application/json">@json($activeLocationPayload ?? null)</script>
<script>
const video = document.getElementById('video');
const canvas = document.getElementById('canvas');
const overlay = document.getElementById('overlay');
const btnFoto = document.getElementById('btnFoto');
const btnSubmit = document.getElementById('btnSubmit');
const statusBox = document.getElementById('statusBox');
const gpsStatus = document.getElementById('gpsStatus');
const preview = document.getElementById('preview');
const fotoFile = document.getElementById('foto_file');
const latitude = document.getElementById('latitude');
const longitude = document.getElementById('longitude');
const gpsAccuracyMeter = document.getElementById('gps_accuracy_meter');
const gpsCapturedAt = document.getElementById('gps_captured_at');
const clientMobileCheck = document.getElementById('client_mobile_check');
const clientSecurityCheck = document.getElementById('client_security_check');
const clientPlatform = document.getElementById('client_platform');
const clientUaPlatform = document.getElementById('client_ua_platform');
const clock = document.getElementById('clock');
const radiusStatus = document.getElementById('radiusStatus');
const activeLocationJson = document.getElementById('active-location-json')?.textContent ?? 'null';
const activeLocation = JSON.parse(activeLocationJson);
const isFreeRadiusMode = !activeLocation || activeLocation.is_radius_active === false || Number(activeLocation.radius_meter || 0) <= 0;
const MAX_GPS_ACCURACY_METERS = 200;
const MIN_LOCATION_TOLERANCE_METERS = 35;
const MAX_LOCATION_TOLERANCE_METERS = 80;
const PAS_FOTO_WIDTH = 360;
const PAS_FOTO_HEIGHT = 480;
const WEBP_QUALITY = 0.72;
const FACE_DETECTION_GRACE_MS = 3000;

let detectTimer = null;
let faceDetected = false;
let lastFaceDetectedAt = 0;
let isWithinAllowedRadius = false;
const detectorOptions = new faceapi.TinyFaceDetectorOptions({
    inputSize: 416,
    scoreThreshold: 0.28
});

function setStatus(type, text) {
    statusBox.className = 'rounded-lg px-3 py-2 text-sm';
    if (type === 'ok') {
        statusBox.classList.add('border', 'border-green-200', 'bg-green-50', 'text-green-700');
    } else if (type === 'warn') {
        statusBox.classList.add('border', 'border-yellow-200', 'bg-yellow-50', 'text-yellow-700');
    } else {
        statusBox.classList.add('border', 'border-red-200', 'bg-red-50', 'text-red-700');
    }
    statusBox.textContent = text;
}

function isSecurityBlocked() {
    return window.__presensiMobileAllowed === false || window.__presensiSecurityInspectDetected === true;
}

function setClock() {
    if (!clock) return;
    const now = new Date();
    clock.textContent = now.toLocaleTimeString('id-ID');
}
setClock();
setInterval(setClock, 1000);

function updateActionButtons() {
    if (isSecurityBlocked()) {
        btnFoto.disabled = true;
        btnSubmit.disabled = true;
        return;
    }

    const canTakePhoto = faceDetected || (Date.now() - lastFaceDetectedAt) <= FACE_DETECTION_GRACE_MS;
    btnFoto.disabled = !canTakePhoto;
    btnSubmit.disabled = !fotoFile?.files?.length || !isWithinAllowedRadius || !gpsAccuracyMeter.value || !gpsCapturedAt.value;
}

function resolveAllowedDistanceMeters(radiusMeters, gpsAccuracyMeters) {
    const accuracy = Number.isFinite(gpsAccuracyMeters) ? gpsAccuracyMeters : 0;
    const tolerance = Math.max(
        MIN_LOCATION_TOLERANCE_METERS,
        Math.min(MAX_LOCATION_TOLERANCE_METERS, accuracy)
    );

    return radiusMeters + tolerance;
}

function calculateDistanceMeters(lat1, lng1, lat2, lng2) {
    const earthRadius = 6371000;
    const dLat = ((lat2 - lat1) * Math.PI) / 180;
    const dLng = ((lng2 - lng1) * Math.PI) / 180;
    const a =
        Math.sin(dLat / 2) * Math.sin(dLat / 2) +
        Math.cos((lat1 * Math.PI) / 180) *
        Math.cos((lat2 * Math.PI) / 180) *
        Math.sin(dLng / 2) *
        Math.sin(dLng / 2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));

    return earthRadius * c;
}

function updateRadiusStatus(currentLatitude, currentLongitude) {
    if (!radiusStatus) return;

    if (isFreeRadiusMode) {
        isWithinAllowedRadius = true;
        radiusStatus.textContent = 'Mode Free Radius aktif. Radius lokasi tidak diterapkan.';
        radiusStatus.className = 'mt-2 text-sm text-blue-600';
        updateActionButtons();
        return;
    }

    const distance = calculateDistanceMeters(
        currentLatitude,
        currentLongitude,
        activeLocation.latitude,
        activeLocation.longitude
    );
    const accuracy = Number.parseFloat(gpsAccuracyMeter.value || '0');
    const allowedDistance = resolveAllowedDistanceMeters(activeLocation.radius_meter, accuracy);

    if (distance <= allowedDistance) {
        isWithinAllowedRadius = true;
        radiusStatus.textContent = `Lokasi ${activeLocation.name} terdeteksi valid. Jarak sekitar ${Math.round(distance)} meter, toleransi saat ini ${Math.round(allowedDistance)} meter.`;
        radiusStatus.className = 'mt-2 text-sm text-green-600';
    } else {
        isWithinAllowedRadius = false;
        radiusStatus.textContent = `Anda masih di luar jangkauan ${activeLocation.name}. Jarak sekitar ${Math.round(distance)} meter, toleransi saat ini ${Math.round(allowedDistance)} meter.`;
        radiusStatus.className = 'mt-2 text-sm text-red-600';
    }

    updateActionButtons();
}

if (navigator.geolocation) {
    navigator.geolocation.getCurrentPosition(
        (position) => {
            latitude.value = position.coords.latitude;
            longitude.value = position.coords.longitude;
            gpsAccuracyMeter.value = Number(position.coords.accuracy || 0).toFixed(2);
            gpsCapturedAt.value = new Date().toISOString();
            gpsStatus.textContent = `Lokasi siap: ${position.coords.latitude.toFixed(6)}, ${position.coords.longitude.toFixed(6)} | akurasi ${Math.round(position.coords.accuracy || 0)}m`;
            updateRadiusStatus(position.coords.latitude, position.coords.longitude);
        },
        () => {
            latitude.value = "";
            longitude.value = "";
            gpsAccuracyMeter.value = "";
            gpsCapturedAt.value = "";
            gpsStatus.textContent = "Lokasi gagal didapatkan. Aktifkan GPS agar presensi bisa dilakukan.";
            isWithinAllowedRadius = false;
            if (radiusStatus) {
                radiusStatus.textContent = isFreeRadiusMode
                    ? "Mode Free Radius aktif, tetapi lokasi GPS tetap wajib tersedia."
                    : activeLocation
                    ? "Radius presensi belum bisa divalidasi karena lokasi GPS gagal didapatkan."
                    : "Lokasi absen belum tersedia.";
                radiusStatus.className = 'mt-2 text-sm text-red-600';
            }
            updateActionButtons();
        },
        {
            enableHighAccuracy: true,
            timeout: 10000,
            maximumAge: 0
        }
    );
} else {
    gpsStatus.textContent = "Browser tidak mendukung geolocation. Presensi tidak bisa dilakukan.";
    isWithinAllowedRadius = false;
    if (radiusStatus) {
        radiusStatus.textContent = "Validasi radius tidak tersedia karena browser tidak mendukung geolocation.";
        radiusStatus.className = 'mt-2 text-sm text-red-600';
    }
    updateActionButtons();
}

async function initCamera() {
    if (!video) return;
    if (isSecurityBlocked()) {
        setStatus('error', 'Presensi hanya bisa dari perangkat mobile asli tanpa mode inspect aktif.');
        return;
    }

    try {
        const stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
        video.srcObject = stream;
    } catch (error) {
        setStatus('error', 'Izin kamera ditolak atau kamera tidak tersedia.');
    }
}

async function initFaceDetection() {
    if (isSecurityBlocked()) {
        faceDetected = false;
        updateActionButtons();
        return;
    }

    try {
        if (typeof faceapi === 'undefined') {
            throw new Error('Library face-api.js tidak termuat');
        }

        try {
            await faceapi.nets.tinyFaceDetector.loadFromUri('/models');
        } catch (e) {
            // Fallback jika model lokal belum ada
            await faceapi.nets.tinyFaceDetector.loadFromUri('https://justadudewhohacks.github.io/face-api.js/models');
        }

        detectTimer = setInterval(async () => {
            if (!video || video.readyState < 2) return;
            const result = await faceapi.detectAllFaces(video, detectorOptions);
            drawFaceOverlay(result);
            faceDetected = result.length > 0;
            if (faceDetected) {
                lastFaceDetectedAt = Date.now();
                setStatus('ok', 'Wajah terdeteksi. Kamu bisa ambil foto.');
            } else {
                const withinGracePeriod = (Date.now() - lastFaceDetectedAt) <= FACE_DETECTION_GRACE_MS;
                setStatus(
                    'warn',
                    withinGracePeriod
                        ? 'Wajah sempat terdeteksi. Ambil foto sekarang jika posisi sudah pas.'
                        : 'Wajah belum terdeteksi. Arahkan wajah ke kamera.'
                );
            }
            updateActionButtons();
        }, 450);
    } catch (error) {
        console.error('Face detection init error:', error);
        setStatus('error', 'Model deteksi wajah gagal dimuat. Ambil foto dinonaktifkan.');
        faceDetected = false;
        clearFaceOverlay();
        updateActionButtons();
    }
}

window.takePhoto = async function () {
    if (!video || !canvas) return;
    const tracks = video.srcObject?.getVideoTracks?.() ?? [];
    if (!tracks.length || tracks[0].readyState !== 'live') {
        setStatus('error', 'Kamera tidak aktif. Ambil foto hanya dari kamera langsung.');
        return;
    }
    if (!faceDetected) {
        const withinGracePeriod = (Date.now() - lastFaceDetectedAt) <= FACE_DETECTION_GRACE_MS;
        if (!withinGracePeriod) {
            setStatus('warn', 'Wajah belum terdeteksi. Tidak bisa ambil foto.');
            return;
        }
    }
    const sourceWidth = video.videoWidth || 1280;
    const sourceHeight = video.videoHeight || 720;
    const targetRatio = PAS_FOTO_WIDTH / PAS_FOTO_HEIGHT; // 3:4 (pas foto)
    const sourceRatio = sourceWidth / sourceHeight;

    let cropWidth = sourceWidth;
    let cropHeight = sourceHeight;
    let cropX = 0;
    let cropY = 0;

    if (sourceRatio > targetRatio) {
        cropWidth = Math.round(sourceHeight * targetRatio);
        cropX = Math.round((sourceWidth - cropWidth) / 2);
    } else if (sourceRatio < targetRatio) {
        cropHeight = Math.round(sourceWidth / targetRatio);
        cropY = Math.round((sourceHeight - cropHeight) / 2);
    }

    canvas.width = PAS_FOTO_WIDTH;
    canvas.height = PAS_FOTO_HEIGHT;
    canvas.getContext('2d').drawImage(
        video,
        cropX,
        cropY,
        cropWidth,
        cropHeight,
        0,
        0,
        PAS_FOTO_WIDTH,
        PAS_FOTO_HEIGHT
    );

    // Validasi ulang pada frame saat tombol ditekan.
    const confirmFace = await faceapi.detectAllFaces(canvas, detectorOptions);
    if (!confirmFace.length) {
        faceDetected = false;
        updateActionButtons();
        setStatus('warn', 'Wajah tidak terlihat saat pengambilan foto. Coba lagi.');
        return;
    }

    const data = canvas.toDataURL('image/webp', WEBP_QUALITY);
    const blob = await (await fetch(data)).blob();
    const foto = new File([blob], `presensi-${Date.now()}.webp`, { type: 'image/webp' });
    const dataTransfer = new DataTransfer();
    dataTransfer.items.add(foto);
    fotoFile.files = dataTransfer.files;
    preview.src = URL.createObjectURL(foto);
    preview.classList.remove('opacity-0');
    setStatus('ok', 'Foto berhasil diambil. Silakan kirim presensi.');
    updateActionButtons();
};

function clearFaceOverlay() {
    if (!overlay) return;
    const ctx = overlay.getContext('2d');
    ctx.clearRect(0, 0, overlay.width, overlay.height);
}

function drawFaceOverlay(detections) {
    if (!overlay || !video) return;
    const width = video.videoWidth;
    const height = video.videoHeight;
    if (!width || !height) return;

    if (overlay.width !== width || overlay.height !== height) {
        overlay.width = width;
        overlay.height = height;
    }

    const ctx = overlay.getContext('2d');
    ctx.clearRect(0, 0, width, height);

    detections.forEach((det) => {
        const { x, y, width: w, height: h } = det.box;
        ctx.strokeStyle = '#22c55e';
        ctx.lineWidth = 3;
        ctx.strokeRect(x, y, w, h);

        ctx.fillStyle = 'rgba(34, 197, 94, 0.18)';
        ctx.fillRect(x, y, w, h);
    });
}


const presensiForm = document.getElementById("presensiForm");
if (presensiForm) {
    presensiForm.addEventListener("submit", (event) => {
        if (isSecurityBlocked() || clientMobileCheck?.value !== '1' || clientSecurityCheck?.value !== '1') {
            event.preventDefault();
            setStatus("error", "Presensi hanya bisa dari perangkat mobile tanpa mode inspect aktif.");
            return;
        }

        if (!latitude.value || !longitude.value || !gpsAccuracyMeter.value || !gpsCapturedAt.value) {
            event.preventDefault();
            setStatus("error", "Lokasi GPS belum tersedia. Aktifkan GPS lalu coba lagi.");
            gpsStatus.textContent = "Lokasi wajib aktif dan akurasinya harus valid untuk presensi.";
            return;
        }

        if (Number.parseFloat(gpsAccuracyMeter.value || '0') > MAX_GPS_ACCURACY_METERS) {
            event.preventDefault();
            setStatus("error", "Akurasi GPS masih terlalu lemah. Pindah ke area yang lebih terbuka lalu coba lagi.");
            return;
        }

        if (!isWithinAllowedRadius) {
            event.preventDefault();
            setStatus("error", "Lokasi Anda masih di luar toleransi area presensi.");
        }
    });
}

window.addEventListener('presensi-security-state', updateActionButtons);

initCamera();
initFaceDetection();
</script>

@endif
@endsection
