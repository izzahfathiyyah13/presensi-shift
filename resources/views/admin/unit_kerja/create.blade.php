@extends('layouts.app')

@section('title', 'Tambah Unit Kerja')
@section('header_note', 'Tambahkan unit kerja baru untuk pengelompokan pegawai dan lokasi presensi.')
@section('header_actions')
    <a href="{{ route('admin.units.index') }}" class="btn-soft">Kembali</a>
@endsection

@section('content')
<div class="mx-auto max-w-3xl">
    @if($errors->any())
        <div class="app-alert error mb-4">{{ $errors->first() }}</div>
    @endif

    <div class="panel p-6">
        <form method="POST" action="{{ route('admin.units.store') }}" class="space-y-4">
            @csrf

            <div>
                <label class="app-label">Nama Unit *</label>
                <input
                    type="text"
                    name="nama_unit"
                    class="app-input"
                    value="{{ old('nama_unit') }}"
                    placeholder="Contoh: Bidang Infrastruktur"
                    required
                >
            </div>

            <button class="btn-main">Simpan Unit Kerja</button>
        </form>
    </div>
</div>
@endsection
