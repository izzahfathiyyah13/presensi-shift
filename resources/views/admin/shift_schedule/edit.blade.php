@extends('layouts.app')

@section('title', 'Edit Jadwal Shift')
@section('header_note', 'Perbarui shift pegawai pada tanggal terpilih.')
@section('header_actions')
    <a href="{{ route('admin.shift.schedule.index') }}" class="btn-soft">Kembali</a>
@endsection

@section('content')
<div class="mx-auto max-w-lg">
    @if($errors->any())
        <div class="app-alert error mb-4">{{ $errors->first() }}</div>
    @endif

    <div class="panel p-6">
        <form action="{{ route('admin.shift.schedule.update', $schedule->id) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="app-label">Nama Pegawai</label>
                <select name="user_id" class="app-select" required>
                    <option value="{{ $schedule->user_id }}">{{ $schedule->user?->nama }} - {{ $schedule->user?->unitKerja?->nama_unit ?? 'Tanpa Unit' }}</option>
                </select>
            </div>

            <div>
                <label class="app-label">Tanggal Shift</label>
                <input type="date" name="tanggal_khusus" value="{{ old('tanggal_khusus', optional($schedule->tanggal_khusus)->toDateString()) }}" class="app-input" required>
            </div>

            <div>
                <label class="app-label">Pilih Shift</label>
                <select name="shift_id" class="app-select" required>
                    @foreach($shifts as $shift)
                        <option value="{{ $shift->id }}" {{ (string) old('shift_id', $schedule->shift_id) === (string) $shift->id ? 'selected' : '' }}>
                            {{ $shift->nama_shift }} ({{ \Illuminate\Support\Str::of($shift->jam_masuk)->substr(0,5) }} - {{ \Illuminate\Support\Str::of($shift->jam_keluar)->substr(0,5) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex justify-end gap-2">
                <button class="btn-main">Update</button>
            </div>
        </form>
    </div>
</div>
@endsection
