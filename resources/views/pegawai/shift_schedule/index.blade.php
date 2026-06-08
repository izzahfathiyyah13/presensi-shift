@extends('layouts.app')

@section('title', 'Jadwal Shift')
@section('header_note', 'Lihat jadwal shift pribadi berdasarkan rentang tanggal yang dipilih.')

@section('content')
@php
    $hariMap = [
        'Sunday' => 'Minggu',
        'Monday' => 'Senin',
        'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday' => 'Kamis',
        'Friday' => 'Jumat',
        'Saturday' => 'Sabtu',
    ];
    $todayShiftName = $todaySchedule?->shift?->nama_shift ?? '-';
    $todayShiftHours = $todaySchedule?->shift
        ? \Illuminate\Support\Str::of($todaySchedule->shift->jam_masuk)->substr(0, 5) . ' - ' . \Illuminate\Support\Str::of($todaySchedule->shift->jam_keluar)->substr(0, 5)
        : 'Belum ada jadwal hari ini';
    $nextShiftDate = $upcomingSchedule?->tanggal_khusus
        ? $upcomingSchedule->tanggal_khusus->translatedFormat('l, d M Y')
        : 'Belum ada jadwal berikutnya';
    $nextShiftHours = $upcomingSchedule?->shift
        ? \Illuminate\Support\Str::of($upcomingSchedule->shift->jam_masuk)->substr(0, 5) . ' - ' . \Illuminate\Support\Str::of($upcomingSchedule->shift->jam_keluar)->substr(0, 5)
        : '-';
@endphp

<div class="space-y-6">
    <div class="panel overflow-hidden bg-gradient-to-r from-[#223d74] via-[#315fce] to-[#78b2c9] text-white">
        <div class="grid gap-5 p-6 lg:grid-cols-[1.2fr_0.8fr]">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-blue-100">Shift Planner</p>
                <h2 class="mt-2 text-3xl font-extrabold">Jadwal Shift Saya</h2>
                <p class="mt-2 text-sm text-blue-100">Cek jadwal kerja pribadi dengan filter tanggal supaya lebih mudah merencanakan kehadiran dan memantau shift mendatang.</p>
                <div class="mt-5 flex flex-wrap gap-2">
                    <a href="{{ route('pegawai.presensi.index') }}" class="rounded-xl bg-white px-4 py-2 text-sm font-semibold text-[#284f99]">Halaman Presensi</a>
                    <a href="{{ route('pegawai.laporan.index') }}" class="rounded-xl bg-white/15 px-4 py-2 text-sm font-semibold text-white backdrop-blur">Laporan Pribadi</a>
                </div>
            </div>
            <div class="rounded-3xl bg-white/15 p-5 backdrop-blur">
                <p class="text-xs uppercase tracking-[0.14em] text-blue-100">Periode Aktif</p>
                <p class="mt-2 text-3xl font-black">{{ $periodLabel }}</p>
                <p class="mt-2 text-sm text-blue-100">Total {{ $totalSchedules }} jadwal ditemukan pada rentang tanggal yang dipilih.</p>
            </div>
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="panel border border-[#d9e3f3] bg-[#f6f8fd] p-5">
            <p class="text-sm text-[#315fce]">Shift Hari Ini</p>
            <p class="mt-2 text-xl font-bold text-[#223d74]">{{ $todayShiftName }}</p>
            <p class="mt-1 text-xs text-[#5d74b0]">{{ $todayShiftHours }}</p>
        </div>
        <div class="panel border border-[#d5e7ed] bg-[#f1f8fa] p-5">
            <p class="text-sm text-[#4d8fa8]">Jadwal Pekan Ini</p>
            <p class="mt-2 text-3xl font-bold text-[#2f6078]">{{ $weekSchedules }}</p>
            <p class="mt-1 text-xs text-[#6895a8]">Total shift yang jatuh pada minggu berjalan.</p>
        </div>
        <div class="panel border border-[#d5def3] bg-[#f1f4fd] p-5">
            <p class="text-sm text-[#5367c9]">Shift Berikutnya</p>
            <p class="mt-2 text-xl font-bold text-[#344a8f]">{{ $upcomingSchedule?->shift?->nama_shift ?? '-' }}</p>
            <p class="mt-1 text-xs text-[#6679b4]">{{ $nextShiftDate }}{{ $upcomingSchedule ? ' • ' . $nextShiftHours : '' }}</p>
        </div>
        <div class="panel border border-[#eadfcf] bg-[#fbf7ef] p-5">
            <p class="text-sm text-[#b27b2e]">Shift Overnight</p>
            <p class="mt-2 text-3xl font-bold text-[#7b5a27]">{{ $overnightSchedules }}</p>
            <p class="mt-1 text-xs text-[#9b7a48]">Shift yang melewati tengah malam pada periode ini.</p>
        </div>
    </div>

    <div class="panel p-6">
        <div class="mb-5">
            <h3 class="text-xl font-semibold text-slate-900">Filter Jadwal</h3>
            <p class="mt-1 text-sm text-slate-500">Pilih rentang tanggal untuk melihat jadwal shift Anda secara lebih fokus.</p>
        </div>

        <form method="GET" class="grid gap-4 md:grid-cols-[1fr_1fr_auto_auto]">
            <div>
                <label class="app-label">Tanggal Awal</label>
                <input type="date" name="start_date" value="{{ $start }}" class="app-input" required>
            </div>
            <div>
                <label class="app-label">Tanggal Akhir</label>
                <input type="date" name="end_date" value="{{ $end }}" class="app-input" required>
            </div>
            <button class="btn-main w-full self-end md:w-auto">Tampilkan</button>
            <a href="{{ route('pegawai.shift.schedule.index') }}" class="btn-soft w-full self-end text-center md:w-auto">Reset</a>
        </form>
    </div>

    <div class="panel p-6">
        <div class="mb-4 flex items-center justify-between">
            <div>
                <h3 class="text-xl font-semibold text-slate-900">Daftar Jadwal Shift</h3>
                <p class="mt-1 text-sm text-slate-500">Semua jadwal yang sudah diatur untuk Anda pada periode terpilih.</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">{{ $schedules->total() }} jadwal</span>
        </div>

        <div class="table-wrap overflow-x-auto">
            <table class="app-table min-w-full">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Hari</th>
                        <th>Shift</th>
                        <th>Jam Kerja</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($schedules as $item)
                        @php
                            $shift = $item->shift;
                            $isToday = optional($item->tanggal_khusus)?->isToday();
                            $isOvernight = (bool) ($shift?->is_overnight ?? false);
                        @endphp
                        <tr>
                            <td>
                                <div class="font-semibold text-slate-900">{{ optional($item->tanggal_khusus)?->translatedFormat('d M Y') ?? '-' }}</div>
                                @if($isToday)
                                    <div class="mt-1 inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700">Hari ini</div>
                                @endif
                            </td>
                            <td>{{ $hariMap[optional($item->tanggal_khusus)?->format('l')] ?? ($item->hari ?? '-') }}</td>
                            <td>
                                <div class="font-semibold text-slate-900">{{ $shift?->nama_shift ?? '-' }}</div>
                                @if($isOvernight)
                                    <div class="mt-1 text-xs font-medium text-amber-700">Overnight</div>
                                @endif
                            </td>
                            <td>
                                @if($shift)
                                    {{ \Illuminate\Support\Str::of($shift->jam_masuk)->substr(0, 5) }} - {{ \Illuminate\Support\Str::of($shift->jam_keluar)->substr(0, 5) }}
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-10 text-center text-slate-500">Belum ada jadwal shift pada rentang tanggal ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <x-table-pagination :paginator="$schedules" />
        </div>
    </div>
</div>
@endsection
