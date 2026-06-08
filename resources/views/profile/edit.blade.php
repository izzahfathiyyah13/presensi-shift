@extends('layouts.app')

@section('title', 'Profil Saya')
@section('header_note', 'Kelola informasi akun, foto profil, dan keamanan password.')

@section('content')
<div class="grid gap-6 lg:grid-cols-5">
    <div class="space-y-6 lg:col-span-2">
        <div class="panel p-6 text-center">
            <div class="relative mx-auto h-32 w-32">
                @if($user->profile_photo_url)
                    <img id="profilePreview" src="{{ $user->profile_photo_url }}" alt="Foto Profil" class="h-full w-full rounded-full border-4 border-blue-100 object-cover shadow">
                @else
                    <div id="profilePreview" class="flex h-full w-full items-center justify-center rounded-full border-4 border-blue-100 bg-gradient-to-br from-blue-500 to-blue-700 text-5xl font-extrabold text-white shadow">
                        {{ strtoupper(substr($user->nama, 0, 1)) }}
                    </div>
                @endif

                <label for="foto_profil" class="absolute bottom-1 right-1 inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-full border border-blue-200 bg-blue-600 text-white shadow hover:bg-blue-700" title="Ganti Foto">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                </label>
            </div>

            <h2 class="mt-4 text-3xl font-bold text-slate-900">{{ $user->nama }}</h2>
            <span class="mt-2 inline-flex rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-blue-700">{{ $user->role }}</span>
        </div>

        <div class="panel p-6">
            <h3 class="text-lg font-semibold text-slate-900">Informasi Akun</h3>
            <div class="mt-4 space-y-3 text-sm">
                <div>
                    <p class="text-slate-500">Nama</p>
                    <p class="font-medium text-slate-900">{{ $user->nama }}</p>
                </div>
                <div>
                    <p class="text-slate-500">NIP</p>
                    <p class="font-medium text-slate-900">{{ $user->nip }}</p>
                </div>
                <div>
                    <p class="text-slate-500">Jabatan</p>
                    <p class="font-medium text-slate-900">{{ $user->jabatan }}</p>
                </div>
                <div>
                    <p class="text-slate-500">Role</p>
                    <p class="font-medium uppercase text-slate-900">{{ $user->role }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="panel p-6 lg:col-span-3">
        <h2 class="text-xl font-semibold text-slate-900">Edit Profil</h2>

        @if (session('success'))
            <div class="app-alert success mt-4">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="app-alert error mt-4">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="app-alert error mt-4">{{ $errors->first() }}</div>
        @endif

        <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data" class="mt-5 space-y-5" id="formProfile">
            @csrf
            @method('PUT')

            <input id="foto_profil" type="file" name="foto_profil" class="hidden" accept=".jpg,.jpeg,.png,.webp">

            <div>
                <label class="app-label">Foto Profil</label>
                <div class="flex flex-wrap items-center gap-3">
                    <label for="foto_profil" class="btn-soft cursor-pointer transition hover:scale-105">
                        Pilih Foto
                    </label>
                    <span class="text-xs text-slate-500">JPG/PNG/WEBP, max 2MB</span>
                </div>
            </div>

            <label class="inline-flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" id="removeFoto" name="remove_foto_profil" value="1">
                Hapus foto profil saat ini
            </label>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="app-label">Nama</label>
                    <input type="text" name="nama" value="{{ old('nama', $user->nama) }}" class="app-input focus:ring-2 focus:ring-blue-400" required>
                </div>
                <div>
                    <label class="app-label">NIP</label>
                    <input type="text" value="{{ $user->nip }}" class="app-input bg-slate-100 text-slate-600" readonly>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="app-label">Jabatan</label>
                    <input type="text" name="jabatan" value="{{ old('jabatan', $user->jabatan) }}" class="app-input focus:ring-2 focus:ring-blue-400" required>
                </div>
            </div>

            <div class="border-t pt-5">
                <h3 class="mb-3 text-sm font-semibold text-slate-700">Ubah Password</h3>

                <div class="grid gap-4 md:grid-cols-2">
                    <div class="relative">
                        <label class="app-label">Password Baru</label>
                        <input type="password" id="password" name="password" class="app-input pr-10">
                        <p class="mt-1 text-xs text-slate-500">Minimal 8 karakter, wajib ada huruf besar dan huruf kecil.</p>
                        <button type="button" onclick="togglePassword('password')" class="absolute right-3 top-9 text-slate-400 hover:text-slate-600" aria-label="Tampilkan atau sembunyikan password baru">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>

                    <div class="relative">
                        <label class="app-label">Konfirmasi</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" class="app-input pr-10">
                        <p class="mt-1 text-xs text-slate-500">Ulangi password baru dengan isi yang sama.</p>
                        <button type="button" onclick="togglePassword('password_confirmation')" class="absolute right-3 top-9 text-slate-400 hover:text-slate-600" aria-label="Tampilkan atau sembunyikan konfirmasi password">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <button id="btnSubmit" class="btn-main flex items-center justify-center gap-2">
                Simpan Perubahan
            </button>
        </form>
    </div>
</div>

<script>
(() => {
    const input = document.getElementById('foto_profil');
    const removeCheckbox = document.getElementById('removeFoto');

    if (input) {
        input.addEventListener('change', () => {
            const file = input.files[0];
            const currentPreview = document.getElementById('profilePreview');
            if (!file || !currentPreview) return;

            if (file.size > 2 * 1024 * 1024) {
                alert('Ukuran file maksimal 2MB!');
                input.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = (e) => {
                const img = document.createElement('img');
                img.src = e.target.result;
                img.className = currentPreview.className;
                img.id = 'profilePreview';
                currentPreview.replaceWith(img);
            };
            reader.readAsDataURL(file);

            if (removeCheckbox) {
                removeCheckbox.checked = false;
            }
        });
    }

    if (removeCheckbox) {
        removeCheckbox.addEventListener('change', function() {
            if (!this.checked) return;

            const currentPreview = document.getElementById('profilePreview');
            if (!currentPreview) return;

            const defaultAvatar = document.createElement('div');
            defaultAvatar.className = 'flex h-full w-full items-center justify-center rounded-full border-4 border-blue-100 bg-gradient-to-br from-slate-400 to-slate-500 text-5xl font-extrabold text-white shadow';
            defaultAvatar.innerText = '{{ strtoupper(substr($user->nama, 0, 1)) }}';
            defaultAvatar.id = 'profilePreview';
            currentPreview.replaceWith(defaultAvatar);
        });
    }

    const form = document.getElementById('formProfile');
    const btn = document.getElementById('btnSubmit');

    if (form && btn) {
        form.addEventListener('submit', () => {
            btn.textContent = 'Menyimpan...';
            btn.disabled = true;
        });
    }
})();

function togglePassword(id) {
    const input = document.getElementById(id);
    if (!input) return;
    input.type = input.type === 'password' ? 'text' : 'password';
}
</script>
@endsection
