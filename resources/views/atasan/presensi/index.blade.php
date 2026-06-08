@extends('layouts.app')

@section('title', 'Validasi Presensi')
@section('header_note', 'Tinjau data presensi pegawai yang menunggu persetujuan.')

@section('content')
<div class="space-y-6">
    @if(session('success'))
        <div class="app-alert success">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="app-alert error">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="app-alert error">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="panel p-6">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Presensi Menunggu Validasi</h2>
                <p class="text-sm text-slate-500">Tinjau foto, waktu, dan lokasi sebelum menyetujui atau menolak.</p>
            </div>
            <a href="{{ route('atasan.presensi.history') }}" class="inline-flex items-center justify-center rounded-xl bg-[#e8f0ff] px-4 py-2 text-sm font-semibold text-[#153b7a] hover:bg-[#dbe8ff]">
                Lihat Riwayat Validasi
            </a>
        </div>
    </div>

    <div class="panel p-6">
        <div class="table-wrap overflow-x-auto">
            <table class="app-table min-w-full">
                <thead>
                    <tr>
                        <th>Pegawai</th>
                        <th>Tanggal</th>
                        <th>Mode</th>
                        <th>Waktu</th>
                        <th>Lokasi</th>
                        <th>Foto</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($presensis as $item)
                        <tr>
                            <td>
                                <div class="font-medium text-slate-900">{{ $item->user->nama ?? '-' }}</div>
                                <div class="text-xs text-slate-500">{{ $item->user->nip ?? '-' }}</div>
                            </td>
                            <td>{{ \Carbon\Carbon::parse($item->tanggal)->format('d-m-Y') }}</td>
                            <td>
                                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                                    {{ $item->mode_label }}
                                </span>
                            </td>
                            <td>{{ $item->waktu_presensi ?? '-' }}</td>
                            <td class="text-xs">
                                @if(!is_null($item->latitude) && !is_null($item->longitude))
                                    <div>{{ $item->latitude }}, {{ $item->longitude }}</div>
                                    <a href="https://www.google.com/maps?q={{ $item->latitude }},{{ $item->longitude }}"
                                       target="_blank"
                                       class="inline-block mt-1 rounded bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-200">
                                        Lihat Map
                                    </a>
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                <div class="flex flex-wrap gap-2">
                                    @if($item->foto_presensi)
                                        <a href="{{ asset('storage/' . $item->foto_presensi) }}" target="_blank" class="font-semibold text-blue-600 hover:underline">Lihat Foto</a>
                                    @else
                                        <span>-</span>
                                    @endif
                                </div>
                            </td>
                            <td><span class="rounded bg-yellow-100 px-2 py-1 text-xs text-yellow-700">Menunggu</span></td>
                            <td class="table-actions">
                                <form action="{{ route('atasan.presensi.approve', $item->id) }}" method="POST" class="inline" data-confirm="Presensi ini akan disetujui." data-confirm-title="Setujui Presensi?" data-confirm-ok="Ya, setujui">
                                    @csrf
                                    @method('PUT')
                                    <button class="icon-btn approve" title="Setujui">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg>
                                    </button>
                                </form>

                                <form id="reject-form-{{ $item->id }}" action="{{ route('atasan.presensi.reject', $item->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="alasan_penolakan" id="reason-{{ $item->id }}">
                                    <button type="button"
                                            data-reject-with-reason
                                            data-form-id="reject-form-{{ $item->id }}"
                                            data-input-id="reason-{{ $item->id }}"
                                            data-title="Berikan alasan penolakan"
                                            class="icon-btn reject"
                                            title="Tolak">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-slate-500">Tidak ada data menunggu validasi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <x-table-pagination :paginator="$presensis" :show-info="false" />
        </div>
    </div>
</div>

@endsection
