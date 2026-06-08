@extends('layouts.app')

@section('title', 'Semua Log Aktivitas')
@section('header_note', 'Riwayat aktivitas sistem presensi.')
@section('header_actions')
    <a href="{{ route('admin.dashboard') }}" class="btn-soft">Kembali ke Dashboard</a>
@endsection

@section('content')
<div class="space-y-4">

    <div class="panel p-5">
        <div class="table-wrap overflow-x-auto">
            <table class="app-table min-w-full">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Aktivitas</th>
                        <th>Keterangan</th>
                        <th>User</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td>{{ $log->created_at->format('d-m-Y H:i:s') }}</td>
                            <td>{{ $log->aktivitas }}</td>
                            <td>{{ $log->keterangan ?? '-' }}</td>
                            <td>{{ $log->user->nama ?? 'Sistem' }}</td>
                            <td>{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-slate-500">Belum ada data log.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <x-table-pagination :paginator="$logs" />
        </div>

    </div>
</div>
@endsection
