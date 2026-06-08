@extends('layouts.app')

@section('title', 'Jadwal Shift Pegawai')
@section('header_note', 'Pilih bulan, lalu atur shift langsung per tanggal di dalam tabel.')

@section('content')
@php
    $monthLabel = \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->translatedFormat('F Y');
    $monthOptions = collect(range(-6, 6))->map(function ($offset) use ($selectedMonth) {
        $date = \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->startOfMonth()->addMonths($offset);

        return [
            'value' => $date->format('Y-m'),
            'label' => ucfirst($date->translatedFormat('F Y')),
        ];
    });
@endphp

<style>
    .schedule-grid-card {
        border: 1px solid #d9e7fb;
        border-radius: 18px;
        background: linear-gradient(180deg, #ffffff 0%, #f9fbff 100%);
        box-shadow: 0 14px 34px rgba(37, 99, 235, 0.08);
    }
    .schedule-grid-wrap {
        position: relative;
        overflow: auto;
        max-width: 100%;
        background:
            linear-gradient(90deg, rgba(255,255,255,0.98) 0, rgba(255,255,255,0.98) 220px, rgba(255,255,255,0) 280px),
            #fff;
    }
    .schedule-grid {
        min-width: 1600px;
    }
    .schedule-grid thead th {
        padding-top: 14px;
        padding-bottom: 14px;
    }
    .schedule-grid .user-cell {
        position: sticky;
        left: 0;
        z-index: 3;
        min-width: 240px;
        background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
        box-shadow: 10px 0 18px rgba(148, 163, 184, 0.08);
    }
    .schedule-grid thead .user-cell {
        z-index: 5;
        background: linear-gradient(180deg, #507bd6 0%, #31509b 100%);
        box-shadow: 10px 0 20px rgba(33, 95, 204, 0.18);
    }
    .schedule-grid .date-head {
        min-width: 108px;
        text-align: center;
    }
    .schedule-grid .date-head.is-weekend {
        background: linear-gradient(180deg, #6a86d6 0%, #4f68b7 100%);
    }
    .schedule-grid .date-badge {
        display: inline-flex;
        min-width: 34px;
        height: 34px;
        align-items: center;
        justify-content: center;
        border-radius: 999px;
        background: rgba(255,255,255,0.18);
        color: #fff;
        font-size: 13px;
        font-weight: 800;
        margin-bottom: 4px;
    }
    .schedule-grid .date-subtitle {
        color: rgba(248, 250, 252, 0.86);
        font-size: 11px;
        font-weight: 600;
        letter-spacing: .04em;
    }
    .schedule-grid tbody td {
        vertical-align: top;
    }
    .schedule-grid .shift-cell {
        padding: 10px;
        background: #fff;
    }
    .schedule-grid .shift-field {
        min-width: 90px;
        border-radius: 12px;
        border-color: #d7e3f5;
        background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
        box-shadow: inset 0 1px 0 rgba(255,255,255,.8);
    }
    .schedule-grid .identity-chip {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        border-radius: 12px;
        background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
        color: #1d4ed8;
        font-weight: 800;
        font-size: 13px;
        flex-shrink: 0;
    }
    .schedule-legend {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }
    .schedule-legend-item {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border: 1px solid #d8e3f6;
        border-radius: 999px;
        background: #fff;
        padding: 8px 12px;
        font-size: 12px;
        font-weight: 700;
        color: #334155;
    }
    .schedule-legend-swatch {
        width: 10px;
        height: 10px;
        border-radius: 999px;
    }
    @media (max-width: 768px) {
        .schedule-grid .user-cell {
            min-width: 210px;
        }
    }
</style>

<div class="space-y-6">
    @if(session('success'))
        <div class="app-alert success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="app-alert error">{{ session('error') }}</div>
    @endif

    @if($errors->any())
        <div class="app-alert error">{{ $errors->first() }}</div>
    @endif

    <div class="panel p-4 sm:p-5">
        <div class="mb-4">
            <h3 class="text-lg font-semibold text-slate-900">Filter Tampilan</h3>
            <p class="mt-1 text-sm text-slate-500">Pilih periode, unit kerja, lalu cari nama atau NIP sebelum mulai mengatur tabel jadwal bulanan.</p>
        </div>

        <form method="GET" action="{{ route('admin.shift.schedule.index') }}" class="grid gap-3 md:grid-cols-[220px_220px_minmax(240px,1fr)_auto] md:items-end">
            <div>
                <label class="mb-2 block text-sm font-semibold text-slate-700">Bulan</label>
                <select name="bulan" class="app-select">
                    @foreach($monthOptions as $option)
                        <option value="{{ $option['value'] }}" {{ $selectedMonth === $option['value'] ? 'selected' : '' }}>{{ $option['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-2 block text-sm font-semibold text-slate-700">Unit Kerja</label>
                <select name="unit_id" class="app-select">
                    <option value="">Semua Unit</option>
                    @foreach($unitKerjas as $unit)
                        <option value="{{ $unit->id }}" {{ (string) $selectedUnitId === (string) $unit->id ? 'selected' : '' }}>{{ $unit->nama_unit }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-2 block text-sm font-semibold text-slate-700">Pencarian Pegawai</label>
                <input type="text" name="search" value="{{ $search }}" class="app-input" placeholder="Cari nama atau NIP">
            </div>
            <div class="flex gap-2">
                <button class="btn-soft" type="submit">Tampilkan</button>
                <a href="{{ route('admin.shift.schedule.index') }}" class="btn-soft text-center">Reset</a>
            </div>
        </form>
    </div>

    <form action="{{ route('admin.shift.schedule.weekly.bulk.update') }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')
        <input type="hidden" name="bulan" value="{{ $selectedMonth }}">
        <input type="hidden" name="unit_id" value="{{ $selectedUnitId }}">
        <input type="hidden" name="search" value="{{ $search }}">

        <div id="jadwal-grid" class="schedule-grid-card overflow-hidden">
            <div class="border-b border-slate-200 px-5 py-4">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900">Tabel Jadwal {{ $monthLabel }}</h3>
                        <p class="text-sm text-slate-500">Baris mewakili pegawai, kolom mewakili tanggal. Pilihan disimpan sekaligus dalam satu aksi.</p>
                    </div>
                    <div class="inline-flex items-center gap-2 rounded-full border border-blue-100 bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700">
                        <span>Scroll ke samping untuk melihat seluruh tanggal</span>
                    </div>
                </div>
            </div>

            <div class="schedule-grid-wrap">
                <table class="app-table schedule-grid">
                    <thead>
                        <tr>
                            <th class="user-cell">PEGAWAI</th>
                            @foreach($monthDates as $date)
                                @php
                                    $isWeekend = in_array($date->dayOfWeekIso, [6, 7], true);
                                    $dayLabels = [
                                        1 => 'SEN',
                                        2 => 'SEL',
                                        3 => 'RAB',
                                        4 => 'KAM',
                                        5 => 'JUM',
                                        6 => 'SAB',
                                        7 => 'MIN',
                                    ];
                                @endphp
                                <th class="date-head {{ $isWeekend ? 'is-weekend' : '' }}">
                                    <div class="date-badge">{{ $date->format('d') }}</div>
                                    <div class="date-subtitle">{{ $dayLabels[$date->dayOfWeekIso] ?? strtoupper($date->translatedFormat('D')) }}</div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $user)
                            @php
                                $userSchedules = $scheduleMap->get($user->id, collect());
                                $initial = strtoupper(substr($user->nama, 0, 1));
                            @endphp
                            <tr>
                                <td class="user-cell">
                                    <div class="flex items-start gap-3">
                                        <span class="identity-chip">{{ $initial }}</span>
                                        <div>
                                            <div class="font-semibold text-slate-900">{{ $user->nama }}</div>
                                            <div class="text-xs text-slate-500">NIP: {{ $user->nip }}</div>
                                            <div class="text-xs text-slate-500">Unit: {{ $user->unitKerja?->nama_unit ?? '-' }}</div>
                                        </div>
                                    </div>
                                </td>
                                @foreach($monthDates as $date)
                                    @php
                                        $dateKey = $date->toDateString();
                                        $selectedSchedule = $userSchedules->get($dateKey);
                                    @endphp
                                    <td class="shift-cell">
                                        <select name="jadwal[{{ $user->id }}][{{ $dateKey }}]" class="app-select shift-field !py-2 !text-xs">
                                            <option value="">Libur</option>
                                            @foreach($shifts as $shift)
                                                <option value="{{ $shift->id }}" {{ (string) optional($selectedSchedule)->shift_id === (string) $shift->id ? 'selected' : '' }}>
                                                    {{ $shift->nama_shift }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $monthDates->count() + 1 }}" class="py-10 text-center text-slate-500">
                                    Tidak ada data pegawai pada filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-table-pagination :paginator="$users" />
        </div>

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm text-slate-500">
                Perubahan hanya berlaku untuk bulan <span class="font-semibold text-slate-700">{{ $monthLabel }}</span>.
            </p>
            <button type="submit" class="btn-main">Simpan Jadwal Bulan Ini</button>
        </div>
    </form>

    <div id="jadwal-legend" class="panel p-5">
        <div class="mb-4">
            <h3 class="text-lg font-semibold text-slate-900">Keterangan Shift</h3>
            <p class="mt-1 text-sm text-slate-500">Warna dan label berikut membantu membaca jenis shift dengan lebih cepat.</p>
        </div>

        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
            @foreach($shifts as $shift)
                @php
                    $start = \Illuminate\Support\Str::of($shift->jam_masuk)->substr(0,5);
                    $end = \Illuminate\Support\Str::of($shift->jam_keluar)->substr(0,5);
                    $palette = match(strtolower($shift->nama_shift)) {
                        'pagi' => 'border-blue-200 bg-blue-50 text-blue-700',
                        'sore' => 'border-amber-200 bg-amber-50 text-amber-700',
                        'malam' => 'border-purple-200 bg-purple-50 text-purple-700',
                        default => 'border-slate-200 bg-slate-50 text-slate-700',
                    };
                @endphp
                <div class="rounded-xl border px-4 py-3 {{ $palette }}">
                    <p class="font-semibold">{{ $shift->nama_shift }}</p>
                    <p class="text-xs">{{ $start }} - {{ $end }}</p>
                </div>
            @endforeach

            <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-700">
                <p class="font-semibold">Libur</p>
                <p class="text-xs">Kosongkan pilihan jika tidak ada shift</p>
            </div>
        </div>
    </div>
</div>
@endsection
