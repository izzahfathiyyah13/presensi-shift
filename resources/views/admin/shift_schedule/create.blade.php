@extends('layouts.app')

@section('title', 'Tambah Jadwal Shift')
@section('header_note', 'Tambahkan jadwal shift pegawai berdasarkan tanggal.')
@section('header_actions')
    <a href="{{ route('admin.shift.schedule.index') }}" class="btn-soft">Kembali</a>
@endsection

@section('content')
<div class="mx-auto max-w-xl">
    @if($errors->any())
        <div class="app-alert error mb-4">{{ $errors->first() }}</div>
    @endif

    <div class="panel p-6">
        <form action="{{ route('admin.shift.schedule.store') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label class="app-label">Pegawai</label>
                <select name="user_id" class="app-select" required>
                    <option value="">Pilih pegawai</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" {{ (string) old('user_id') === (string) $user->id ? 'selected' : '' }}>
                            {{ $user->nama }} - {{ $user->unitKerja?->nama_unit ?? 'Tanpa Unit' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="app-label">Tanggal Shift</label>
                <input type="date" name="tanggal_khusus" value="{{ old('tanggal_khusus', now()->toDateString()) }}" class="app-input" required>
            </div>

            <div>
                <label class="app-label">Shift</label>
                <select name="shift_id" class="app-select" required>
                    <option value="">Pilih shift</option>
                    @foreach($shifts as $shift)
                        <option value="{{ $shift->id }}" {{ (string) old('shift_id') === (string) $shift->id ? 'selected' : '' }}>
                            {{ $shift->nama_shift }} ({{ \Illuminate\Support\Str::of($shift->jam_masuk)->substr(0,5) }} - {{ \Illuminate\Support\Str::of($shift->jam_keluar)->substr(0,5) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex justify-end gap-2">
                <button type="submit" class="btn-main">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection
