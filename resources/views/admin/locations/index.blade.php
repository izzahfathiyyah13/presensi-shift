@extends('layouts.app')

@section('title', 'Master Lokasi')
@section('header_note', 'Kelola lokasi presensi.')

@section('content')

<div class="space-y-4">

```
{{-- Alert --}}
@if(session('success'))
    <div class="app-alert success text-sm">{{ session('success') }}</div>
@endif

@if($errors->any())
    <div class="app-alert error text-sm">{{ $errors->first() }}</div>
@endif

{{-- Info --}}
<div class="rounded-lg border border-blue-200 bg-blue-50 px-4 py-2 text-xs text-blue-700">
    Lokasi digunakan sebagai acuan presensi pegawai
</div>

{{-- Summary Cards --}}
<div class="grid gap-4 md:grid-cols-3">

    {{-- Lokasi Terbaru --}}
    <div class="panel p-5 border-t-4 border-blue-500 hover:shadow-md hover:-translate-y-0.5 transition-all duration-200">
        <p class="text-xs text-slate-400">Lokasi Terbaru</p>
        <p class="mt-2 text-lg font-semibold text-slate-900 leading-tight">
            {{ $latestLocation?->nama_lokasi ?? '-' }}
        </p>
        <p class="text-xs text-slate-400 mt-1">
            {{ $latestLocation?->unitKerja?->nama_unit ?? 'Global' }}
        </p>
    </div>

    {{-- Tersedia --}}
    <div class="panel p-5 border-t-4 border-emerald-500 hover:shadow-md hover:-translate-y-0.5 transition-all duration-200">
        <p class="text-xs text-slate-400">Tersedia</p>
        <p class="mt-2 text-2xl font-bold text-slate-900">
            {{ $availableLocations->count() }}
        </p>
        <p class="text-xs text-slate-400 mt-1">Siap digunakan</p>
    </div>

    {{-- Total --}}
    <div class="panel p-5 border-t-4 border-indigo-500 hover:shadow-md hover:-translate-y-0.5 transition-all duration-200">
        <p class="text-xs text-slate-400">Total</p>
        <p class="mt-2 text-2xl font-bold text-slate-900">
            {{ $locations->total() }}
        </p>
        <p class="text-xs text-slate-400 mt-1">Semua data</p>
    </div>

</div>

{{-- Header --}}
<div class="panel p-4">
    <div class="flex items-center justify-between">
        <div>
            <h3 class="text-lg font-semibold text-slate-900">Lokasi Presensi</h3>
            <p class="text-xs text-slate-400">{{ $locations->total() }} data</p>
        </div>

        <a href="{{ route('admin.locations.create') }}" 
           class="btn-main px-3 py-1.5 text-sm">
           + Tambah
        </a>
    </div>
</div>

{{-- Table --}}
<div class="panel p-0 overflow-hidden">
    <div class="table-wrap border-0">

        <table class="app-table text-sm">
            <thead>
                <tr class="text-xs text-slate-400">
                    <th class="py-3">Nama</th>
                    <th>Unit</th>
                    <th>Koordinat</th>
                    <th>Radius</th>
                    <th>Alamat</th>
                    <th></th>
                </tr>
            </thead>

            <tbody>
                @forelse($locations as $location)
                    <tr class="border-t hover:bg-slate-50 transition">

                        <td class="font-medium text-slate-900 py-3">
                            {{ $location->nama_lokasi }}
                        </td>

                        <td class="text-slate-600">
                            {{ $location->unitKerja?->nama_unit ?? 'Global' }}
                        </td>

                        <td class="text-xs text-slate-500">
                            {{ number_format($location->latitude, 4) }},
                            {{ number_format($location->longitude, 4) }}
                        </td>

                        <td>
                            <span class="px-2 py-1 text-xs rounded-md bg-slate-100 text-slate-700">
                                {{ $location->radius_meter }} m
                            </span>
                        </td>

                        <td class="max-w-[200px] truncate text-slate-500">
                            {{ $location->alamat ?: '-' }}
                        </td>

                        <td class="table-actions flex gap-1">

                            {{-- Edit --}}
                            <a href="{{ route('admin.locations.edit', $location->id) }}" 
                               class="icon-btn edit hover:scale-110 transition" 
                               title="Edit">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M12 20h9"/>
                                    <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/>
                                </svg>
                            </a>

                            {{-- Delete --}}
                            <form action="{{ route('admin.locations.destroy', $location->id) }}" 
                                  method="POST" 
                                  class="inline"
                                  data-confirm="Lokasi ini akan dihapus."
                                  data-confirm-title="Hapus?"
                                  data-confirm-ok="Ya">
                                @csrf
                                @method('DELETE')

                                <button class="icon-btn delete hover:scale-110 transition" 
                                        title="Hapus">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <polyline points="3 6 5 6 21 6"/>
                                        <path d="M19 6l-1 14H6L5 6"/>
                                        <path d="M10 11v6M14 11v6"/>
                                        <path d="M9 6V4h6v2"/>
                                    </svg>
                                </button>
                            </form>

                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-slate-400 text-sm py-8">
                            Tidak ada data
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <x-table-pagination :paginator="$locations" :show-info="false" />

    </div>
</div>
```

</div>
@endsection
