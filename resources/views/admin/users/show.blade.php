@extends('layouts.app')

@section('title', 'Detail User')
@section('header_note', 'Informasi lengkap data user dan aktivitas terbaru.')
@section('header_actions')
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.users.edit', ['user' => $user->id, 'role' => $redirectRole]) }}" class="btn-main">Edit User</a>
        <a href="{{ $backUrl }}" class="btn-soft inline-flex items-center gap-2" aria-label="Kembali">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg>
            <span>Kembali</span>
        </a>
    </div>
@endsection

@section('content')
@php
    $initials = collect(explode(' ', trim($user->nama)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
        ->implode('');
@endphp
<div class="space-y-4">
    <div class="panel overflow-hidden" style="background:linear-gradient(135deg,#0f172a 0%,#1d4ed8 55%,#38bdf8 100%); border-color:#1d4ed8; color:#fff;">
        <div class="flex flex-col gap-5 p-6 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center gap-4">
                <div class="flex h-20 w-20 items-center justify-center rounded-3xl bg-white/15 text-2xl font-black tracking-wide text-white backdrop-blur">{{ $initials ?: 'U' }}</div>
                <div>
                    <h3 class="text-3xl font-bold">{{ $user->nama }}</h3>
                    <p class="mt-1 text-sm text-blue-100">{{ $roleLabel }} | {{ $user->jabatan }}</p>
                    <p class="mt-1 text-sm text-blue-100">NIP: {{ $user->nip }}</p>
                    <p class="mt-1 text-sm text-blue-100">Unit Kerja: {{ $user->unitKerja?->nama_unit ?? '-' }}</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <span class="inline-flex items-center rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-white">User ID #{{ $user->id }}</span>
                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $isActive ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">{{ $isActive ? 'Aktif 30 Hari Terakhir' : 'Minim Aktivitas 30 Hari' }}</span>
            </div>
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
        <div class="panel p-5 xl:col-span-1">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Login Bulan Ini</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ $stats['login_bulan_ini'] }}</p>
        </div>
        <div class="panel p-5 xl:col-span-1">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Presensi Sukses</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ $stats['presensi_sukses'] }}</p>
        </div>
        <div class="panel p-5 xl:col-span-1">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Aktivitas Hari Ini</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ $stats['aktivitas_hari_ini'] }}</p>
        </div>
        <div class="panel p-5 xl:col-span-1">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Presensi Menunggu</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ $stats['presensi_menunggu'] }}</p>
        </div>
        <div class="panel p-5 xl:col-span-1">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Presensi Ditolak</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ $stats['presensi_ditolak'] }}</p>
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-[1.2fr_0.8fr]">
        <div class="space-y-4">
            <div class="panel p-0 overflow-hidden">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h3 class="font-semibold text-slate-900">Manajemen Data Pengguna</h3>
                    <p class="text-sm text-slate-500">Informasi utama user ditampilkan ringkas, konsisten, dan mudah dicek.</p>
                </div>
                <div class="grid gap-4 p-5 md:grid-cols-2">
                    <div>
                        <p class="mb-1 text-xs font-semibold text-slate-500">NAMA LENGKAP</p>
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900">{{ $user->nama }}</div>
                    </div>
                    <div>
                        <p class="mb-1 text-xs font-semibold text-slate-500">NIP</p>
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900">{{ $user->nip }}</div>
                    </div>
                    <div>
                        <p class="mb-1 text-xs font-semibold text-slate-500">ROLE</p>
                        <div class="rounded-2xl border border-blue-200 bg-blue-50 px-4 py-3 font-semibold text-blue-700">{{ $roleLabel }}</div>
                    </div>
                    <div>
                        <p class="mb-1 text-xs font-semibold text-slate-500">JABATAN</p>
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900">{{ $user->jabatan }}</div>
                    </div>
                    <div>
                        <p class="mb-1 text-xs font-semibold text-slate-500">UNIT KERJA</p>
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900">{{ $user->unitKerja?->nama_unit ?? '-' }}</div>
                    </div>
                    @if($user->role === 'pegawai')
                        <div>
                            <p class="mb-1 text-xs font-semibold text-slate-500">ATASAN</p>
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900">{{ $user->atasan?->nama ?? '-' }}</div>
                        </div>
                        <div>
                            <p class="mb-1 text-xs font-semibold text-slate-500">SHIFT HARI INI</p>
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900">
                                @if($todayShift?->shift)
                                    {{ $todayShift->shift->nama_shift }} ({{ $todayShift->shift->jam_masuk }} - {{ $todayShift->shift->jam_keluar }})
                                @else
                                    -
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="panel p-0 overflow-hidden">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h3 class="font-semibold text-slate-900">Kegiatan Hari Ini</h3>
                    <p class="text-sm text-slate-500">Log aktivitas hari ini ditampilkan lebih ringkas agar mudah dipantau.</p>
                </div>
                <div class="space-y-3 p-5">
                    @forelse($recentActivities as $activity)
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                                <div class="flex items-start gap-3">
                                    <span class="mt-1 inline-flex h-2.5 w-2.5 rounded-full bg-blue-500"></span>
                                    <div>
                                        <p class="font-semibold text-slate-900">{{ $activity->aktivitas }}</p>
                                        <p class="mt-1 text-sm leading-6 text-slate-500">{{ $activity->keterangan ?: 'Tidak ada keterangan tambahan.' }}</p>
                                    </div>
                                </div>
                                <div class="shrink-0 text-sm text-slate-500 md:text-right">
                                    <p class="inline-flex rounded-full bg-white px-3 py-1 font-semibold text-slate-700 shadow-sm">{{ $activity->created_at?->format('H:i') ?? '-' }}</p>
                                    <p class="mt-2">IP: {{ $activity->ip_address ?? '-' }}</p>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-8 text-center text-sm text-slate-500">
                            Belum ada aktivitas user ini hari ini.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <div class="panel p-0 overflow-hidden">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h3 class="font-semibold text-slate-900">Ringkasan Login & Status</h3>
                </div>
                <div class="space-y-3 p-5 text-sm">
                    <div class="rounded-2xl border {{ $isActive ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-amber-200 bg-amber-50 text-amber-700' }} px-4 py-3">
                        <p class="text-xs font-semibold uppercase tracking-[0.2em]">Status Akun</p>
                        <p class="mt-1 text-lg font-bold">{{ $isActive ? 'Aktif' : 'Perlu Dicek' }}</p>
                        <p class="mt-1">{{ $isActive ? 'Masih ada aktivitas dalam 30 hari terakhir.' : 'Tidak ditemukan aktivitas terbaru dalam 30 hari terakhir.' }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Last Login</p>
                        <p class="mt-1 text-lg font-bold text-slate-900">{{ $lastLogin?->created_at?->translatedFormat('d F Y, H:i') ?? '-' }}</p>
                        <p class="mt-1 text-slate-500">{{ $lastLogin?->created_at?->diffForHumans() ?? 'Belum ada riwayat login.' }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Last IP Login</p>
                        <p class="mt-1 text-lg font-bold text-slate-900">{{ $lastLogin?->ip_address ?? '-' }}</p>
                        <p class="mt-1 text-slate-500">IP terakhir yang tercatat saat login berhasil.</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">OS</p>
                        <p class="mt-1 text-lg font-bold text-slate-900">{{ $lastLoginOs ?? '-' }}</p>
                        <p class="mt-1 text-slate-500">Deteksi sederhana dari perangkat saat login terakhir.</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Aktivitas Terakhir</p>
                        <p class="mt-1 text-lg font-bold text-slate-900">{{ $lastActivity?->aktivitas ?? '-' }}</p>
                        <p class="mt-1 text-slate-500">{{ $lastActivity?->created_at?->translatedFormat('d F Y, H:i') ?? 'Belum ada aktivitas tercatat.' }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

