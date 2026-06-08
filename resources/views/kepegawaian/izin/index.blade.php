@extends('layouts.app')

@section('title', 'Input Izin Pegawai')
@section('header_note', 'Input dan kelola riwayat izin pegawai.')

@section('content')
<div class="space-y-4">
    @if(session('success'))
        <div class="app-alert success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="app-alert error">{{ $errors->first() }}</div>
    @endif

    @if($managedUnit)
        <div class="rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
            Anda sedang mengelola izin untuk unit kerja <span class="font-semibold">{{ $managedUnit->nama_unit }}</span>.
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-5">
        <div class="panel p-6 lg:col-span-2">
            <h2 class="mb-4 text-lg font-semibold text-slate-900">Form Izin Pegawai</h2>
            <form action="{{ route('kepegawaian.izin.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="app-label">Pegawai</label>
                    <select name="user_id" class="app-select" required>
                        <option value="">Pilih Pegawai</option>
                        @foreach ($pegawai as $item)
                            <option value="{{ $item->id }}" {{ old('user_id') == $item->id ? 'selected' : '' }}>
                                {{ $item->nama }} - {{ $item->nip }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="app-label">Jenis Izin</label>
                    <select name="jenis" class="app-select" required>
                        <option value="izin biasa" {{ old('jenis') === 'izin biasa' ? 'selected' : '' }}>Izin Biasa</option>
                        <option value="sakit" {{ old('jenis') === 'sakit' ? 'selected' : '' }}>Sakit</option>
                        <option value="dadakan" {{ old('jenis') === 'dadakan' ? 'selected' : '' }}>Dadakan</option>
                        <option value="cuti" {{ old('jenis') === 'cuti' ? 'selected' : '' }}>Cuti</option>
                        <option value="dinas luar" {{ old('jenis') === 'dinas luar' ? 'selected' : '' }}>Dinas Luar</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="app-label">Mulai</label>
                        <input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai') }}" class="app-input" required>
                    </div>
                    <div>
                        <label class="app-label">Selesai</label>
                        <input type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai') }}" class="app-input" required>
                    </div>
                </div>
                <p class="text-xs text-slate-500">Satu pegawai tidak bisa memiliki izin yang bertumpuk pada tanggal yang sama atau dalam rentang tanggal yang saling beririsan.</p>
                <div>
                    <label class="app-label">Kategori</label>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
                        <p id="kategori-preview" class="font-semibold text-slate-900">
                            {{ old('tanggal_mulai') && \Carbon\Carbon::today()->gt(\Carbon\Carbon::parse(old('tanggal_mulai'))->startOfDay()) ? 'Post' : 'Pra' }}
                        </p>
                        <p class="mt-1 text-sm text-slate-500">
                            Otomatis ditentukan dari tanggal mulai izin. Jika diajukan sebelum atau pada tanggal mulai maka <b>Pra</b>, jika diajukan setelah tanggal mulai maka <b>Post</b>.
                        </p>
                    </div>
                </div>
                <div>
                    <label class="app-label">Keterangan</label>
                    <textarea name="keterangan" class="app-textarea" rows="3">{{ old('keterangan') }}</textarea>
                </div>
                <div>
                    <label class="app-label">Dokumen Pendukung (Opsional)</label>
                    <input type="file" name="dokumen" accept=".jpg,.jpeg,.png,.webp,image/*" class="app-input">
                    <p class="mt-1 text-xs text-slate-500">Boleh dikosongkan. Jika diisi: format JPG, JPEG, PNG, WEBP, maksimal 2MB.</p>
                </div>
                <button type="submit" class="btn-main w-full">Simpan Izin</button>
            </form>
        </div>

        <div class="panel p-6 lg:col-span-3">
            <h2 class="mb-4 text-lg font-semibold text-slate-900">Riwayat Izin</h2>
            <div class="table-wrap overflow-x-auto">
                <table class="app-table min-w-full">
                    <thead>
                            <tr>
                                <th>Pegawai</th>
                                <th>Jenis</th>
                                <th>Kategori</th>
                                <th>Tanggal</th>
                                <th>Keterangan</th>
                                <th>Dokumen</th>
                            </tr>
                    </thead>
                    <tbody>
                        @forelse ($izins as $izin)
                            <tr>
                                <td>{{ $izin->user->nama ?? '-' }}</td>
                                <td>{{ $izin->jenis }}</td>
                                <td class="uppercase">{{ $izin->kategori }}</td>
                                <td>{{ \Carbon\Carbon::parse($izin->tanggal_mulai)->format('d-m-Y') }} s/d {{ \Carbon\Carbon::parse($izin->tanggal_selesai)->format('d-m-Y') }}</td>
                                <td>{{ $izin->keterangan ?? '-' }}</td>
                                <td>
                                    @if($izin->dokumen)
                                        <a href="{{ route('kepegawaian.izin.dokumen', $izin->id) }}" target="_blank" class="font-semibold text-blue-600 hover:underline">Lihat</a>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-slate-500">Belum ada data izin.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <x-table-pagination :paginator="$izins" :show-info="false" />
            </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tanggalMulaiInput = document.querySelector('input[name="tanggal_mulai"]');
    const kategoriPreview = document.getElementById('kategori-preview');

    if (!tanggalMulaiInput || !kategoriPreview) {
        return;
    }

    const updateKategoriPreview = () => {
        if (!tanggalMulaiInput.value) {
            kategoriPreview.textContent = 'Pra';
            return;
        }

        const today = new Date();
        today.setHours(0, 0, 0, 0);

        const tanggalMulai = new Date(`${tanggalMulaiInput.value}T00:00:00`);
        kategoriPreview.textContent = today > tanggalMulai ? 'Post' : 'Pra';
    };

    updateKategoriPreview();
    tanggalMulaiInput.addEventListener('change', updateKategoriPreview);
});
</script>
@endsection
