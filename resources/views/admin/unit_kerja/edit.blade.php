@extends('layouts.app')

@section('title', 'Edit Unit Kerja')
@section('header_note', 'Perbarui data unit kerja yang sudah terdaftar.')
@section('header_actions')
    <a href="{{ route('admin.units.index') }}" class="btn-soft">Kembali</a>
@endsection

@section('content')
<div class="mx-auto max-w-3xl">
    @if($errors->any())
        <div class="app-alert error mb-4">{{ $errors->first() }}</div>
    @endif

    <div class="panel p-6">
        <form method="POST" action="{{ route('admin.units.update', $unit->id) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="app-label">ID Unit</label>
                <input
                    type="text"
                    class="app-input bg-slate-50 text-slate-500"
                    value="{{ $unit->id }}"
                    readonly
                >
            </div>

            <div>
                <label class="app-label">Nama Unit *</label>
                <input
                    type="text"
                    name="nama_unit"
                    class="app-input"
                    value="{{ old('nama_unit', $unit->nama_unit) }}"
                    placeholder="Contoh: Bidang Infrastruktur"
                    required
                >
            </div>

            <button class="btn-main">Update Unit Kerja</button>
        </form>
    </div>
</div>
@endsection
