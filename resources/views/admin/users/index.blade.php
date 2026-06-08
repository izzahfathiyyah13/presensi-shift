@extends('layouts.app')

@section('title', $pageTitle)
@section('header_note', 'Kelola akun pengguna berdasarkan role dengan tampilan terpusat.')

@section('content')
<div class="space-y-4">
    @if(session('success'))
        <div class="app-alert success">{{ session('success') }}</div>
    @endif

    <div class="panel p-4">
        <form method="GET" action="{{ $activeRole ? route('admin.users.role', $activeRole) : route('admin.users.index') }}" class="space-y-3">
            <div class="grid gap-3 xl:grid-cols-[minmax(0,1fr)_220px_auto_auto_auto_auto] xl:items-end">
                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">Cari Data {{ $activeRoleLabel }}</label>
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                        <input name="q"
                               value="{{ $search }}"
                               class="app-input pl-9"
                               placeholder="Cari nama, NIP, jabatan, atau unit kerja...">
                    </div>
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
                <button class="btn-soft" type="submit">Cari</button>
                <a href="{{ $activeRole ? route('admin.users.role', $activeRole) : route('admin.users.index') }}" class="btn-soft text-center">Reset</a>
                <a href="{{ route('admin.users.create', ['role' => $activeRole]) }}" class="btn-main inline-flex items-center justify-center gap-2">
                    <span>+</span>
                    <span>Tambah {{ $activeRole ? $activeRoleLabel : 'User' }}</span>
                </a>
            </div>
            <p class="text-sm font-medium text-slate-600">{{ $users->total() }} data {{ strtolower($activeRoleLabel) }}</p>
        </form>
    </div>

    <div class="table-wrap">
        <table class="app-table">
            <thead>
                <tr>
                    <th>USER</th>
                    <th>JABATAN</th>
                    <th>UNIT KERJA</th>
                    @if(!$activeRole)
                        <th>ROLE</th>
                    @endif
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <div class="flex h-11 w-11 items-center justify-center rounded-full bg-blue-100 text-sm font-bold text-blue-700">
                                    {{ strtoupper(substr($user->nama, 0, 1)) }}
                                </div>
                                <div>
                                    <div class="font-semibold text-slate-900">{{ $user->nama }}</div>
                                    <div class="text-xs text-slate-500">NIP: {{ $user->nip }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="font-medium text-slate-800">{{ $user->jabatan }}</div>
                            <div class="text-xs text-slate-500">ID User #{{ $user->id }}</div>
                        </td>
                        <td>
                            @if($user->unitKerja)
                                <span class="inline-flex rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700">{{ $user->unitKerja?->nama_unit ?? '-' }}</span>
                            @else
                                <span class="text-xs text-slate-400">-</span>
                            @endif
                        </td>
                        @if(!$activeRole)
                            <td>
                                <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{{ ucfirst($user->role) }}</span>
                            </td>
                        @endif
                        <td class="table-actions">
                            <a href="{{ route('admin.users.show', ['user' => $user->id, 'role' => $activeRole]) }}" class="icon-btn view" title="Lihat Detail">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
                            </a>
                            <a href="{{ route('admin.users.edit', ['user' => $user->id, 'role' => $activeRole]) }}" class="icon-btn edit" title="Edit">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>
                            </a>

                            <form action="{{ route('admin.users.destroy',$user->id) }}"
                                  method="POST"
                                  class="inline"
                                  data-confirm="Data user ini akan dihapus permanen."
                                  data-confirm-title="Hapus User?"
                                  data-confirm-ok="Ya, hapus">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="redirect_role" value="{{ $activeRole }}">
                                <button class="icon-btn delete" title="Hapus">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $activeRole ? 4 : 5 }}" class="text-center text-slate-500">Data user tidak ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <x-table-pagination :paginator="$users" :show-info="false" />
    </div>

</div>
@endsection
