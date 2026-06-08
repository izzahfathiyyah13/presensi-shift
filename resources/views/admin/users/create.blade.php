@extends('layouts.app')

@section('title','Tambah Pegawai')
@section('header_note', 'Tambahkan akun pengguna baru sesuai role yang dipilih.')

@section('content')
<div class="mx-auto max-w-3xl">
    @if($errors->any())
        <div class="app-alert error mb-4">{{ $errors->first() }}</div>
    @endif

    <form action="{{ route('admin.users.store') }}" method="POST" class="panel p-6 space-y-4" id="userForm">
        @csrf
        <input type="hidden" name="redirect_role" value="{{ old('redirect_role', $redirectRole ?? request('role')) }}">

        <div>
            <label class="app-label">Nama</label>
            <input type="text" name="nama" value="{{ old('nama') }}" class="app-input" placeholder="Nama lengkap" required>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="app-label">NIP</label>
                <input type="text" name="nip" value="{{ old('nip') }}" class="app-input" placeholder="Nomor Induk Pegawai" required>
            </div>
            <div>
                <label class="app-label">Jabatan</label>
                <input type="text" name="jabatan" value="{{ old('jabatan') }}" class="app-input" placeholder="Jabatan" required>
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="app-label">Tanggal Lahir</label>
                <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}" class="app-input" required>
            </div>
            <div>
                <label class="app-label">Role</label>
                <select name="role" id="roleSelect" class="app-select" required>
                    <option value="pegawai" {{ old('role') === 'pegawai' ? 'selected' : '' }}>Pegawai</option>
                    <option value="kepegawaian" {{ old('role') === 'kepegawaian' ? 'selected' : '' }}>Kepegawaian</option>
                    <option value="atasan" {{ old('role') === 'atasan' ? 'selected' : '' }}>Atasan</option>
                </select>
            </div>
        </div>

        <div id="unitField">
            <label class="app-label">Unit Kerja</label>
            <select name="unit_id" class="app-select">
                <option value="">Pilih unit kerja</option>
                @foreach($unitKerjas as $unit)
                    <option value="{{ $unit->id }}" {{ (string) old('unit_id') === (string) $unit->id ? 'selected' : '' }}>{{ $unit->nama_unit }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-slate-500">Wajib diisi untuk user dengan role pegawai, atasan, dan kepegawaian.</p>
        </div>

        <div id="atasanField">
            <label class="app-label">Atasan Penanggung Jawab</label>
            <select name="atasan_id" class="app-select">
                <option value="">Pilih atasan</option>
                @foreach($atasans as $atasan)
                    <option value="{{ $atasan->id }}" {{ (string) old('atasan_id') === (string) $atasan->id ? 'selected' : '' }}>{{ $atasan->nama }} - {{ $atasan->nip }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-slate-500">Hanya berlaku untuk user dengan role pegawai.</p>
        </div>

        <button class="btn-main">Simpan</button>
    </form>
</div>

<script>
(() => {
    const roleSelect = document.getElementById('roleSelect');
    const atasanField = document.getElementById('atasanField');
    const unitField = document.getElementById('unitField');
    const atasanSelect = atasanField?.querySelector('select[name="atasan_id"]');
    const unitSelect = unitField?.querySelector('select[name="unit_id"]');

    function syncRoleFields() {
        const currentRole = roleSelect?.value ?? '';
        const needsUnit = ['pegawai', 'atasan', 'kepegawaian'].includes(currentRole);
        const isPegawai = currentRole === 'pegawai';
        atasanField.style.display = isPegawai ? '' : 'none';
        unitField.style.display = needsUnit ? '' : 'none';
        if (!isPegawai && atasanSelect) {
            atasanSelect.value = '';
        }
        if (!needsUnit && unitSelect) {
            unitSelect.value = '';
        }
    }

    roleSelect?.addEventListener('change', syncRoleFields);
    syncRoleFields();
})();
</script>
@endsection
