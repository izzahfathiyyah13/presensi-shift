@extends('layouts.app')

@section('title', 'Master Unit Kerja')
@section('header_note', 'Kelola unit kerja yang digunakan pada data pegawai, laporan, dan lokasi presensi.')

@section('content')
<div class="space-y-4">
    @if(session('success'))
        <div class="app-alert success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="app-alert error">{{ session('error') }}</div>
    @endif

    <div class="panel p-5">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h3 class="text-lg font-bold text-slate-900">Daftar Unit Kerja</h3>
                <p class="text-sm text-slate-500">Total {{ $units->total() }} unit kerja terdaftar.</p>
            </div>
            <a href="{{ route('admin.units.create') }}" class="btn-main text-center">Tambah</a>
        </div>
    </div>

    <div class="panel p-0 overflow-hidden">
        <div class="table-wrap border-0">
            <table class="app-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>NAMA UNIT</th>
                        <th>PEGAWAI</th>
                        <th>AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($units as $unit)
                        <tr>
                            <td>
                                <span class="inline-flex rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700">
                                    {{ $unit->id }}
                                </span>
                            </td>
                            <td class="font-semibold text-slate-900">{{ $unit->nama_unit }}</td>
                            <td>{{ $unit->users_count }}</td>
                            <td class="table-actions">
                                <a href="{{ route('admin.units.edit', $unit->id) }}" class="icon-btn edit" title="Edit">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>
                                </a>

                                <form
                                    action="{{ route('admin.units.destroy', $unit->id) }}"
                                    method="POST"
                                    class="inline"
                                    data-confirm="Unit kerja ini akan dihapus permanen."
                                    data-confirm-title="Hapus Unit Kerja?"
                                    data-confirm-ok="Ya, hapus"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button class="icon-btn delete" title="Hapus" {{ $unit->users_count > 0 ? 'disabled' : '' }}>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-slate-500">Belum ada unit kerja.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <x-table-pagination :paginator="$units" :show-info="false" />
        </div>
    </div>
</div>
@endsection

