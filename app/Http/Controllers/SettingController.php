<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Presensi;
use App\Models\PresensiLocation;
use App\Models\UnitKerja;
use App\Models\User;
use App\Models\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class SettingController extends Controller
{
    public function edit()
    {
        $user = Auth::user();

        abort_unless($user, 403);

        $user->loadMissing(['unitKerja', 'atasan', 'presensiLocation', 'bawahans']);
        $summary = $this->buildSummary($user);
        $quickLinks = $this->buildQuickLinks($user->role);

        return view('settings.edit', [
            'user' => $user,
            'canManageTelegramChatId' => in_array($user->role, ['admin', 'atasan'], true),
            'canManageTelegramBotToken' => $user->role === 'admin',
            'telegramBotToken' => AppSetting::getValue('telegram_bot_token', config('services.telegram.bot_token')),
            'summary' => $summary,
            'quickLinks' => $quickLinks,
        ]);
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        abort_unless($user, 403);

        $canManageTelegramChatId = in_array($user->role, ['admin', 'atasan'], true);
        $canManageTelegramBotToken = $user->role === 'admin';

        $validated = $request->validate([
            'telegram_chat_id' => $canManageTelegramChatId ? 'nullable|string|max:255' : 'nullable',
            'telegram_bot_token' => $canManageTelegramBotToken ? 'nullable|string|max:255' : 'nullable',
        ]);

        if ($canManageTelegramChatId) {
            $user->telegram_chat_id = $validated['telegram_chat_id'] ?? null;
            $user->save();
        }

        if ($canManageTelegramBotToken) {
            AppSetting::setValue('telegram_bot_token', $validated['telegram_bot_token'] ?? null);
        }

        Log::create([
            'user_id' => $user->id,
            'aktivitas' => 'Update Setelan',
            'keterangan' => 'User memperbarui setelan Telegram.',
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', 'Setelan berhasil diperbarui.');
    }

    private function buildSummary(User $user): array
    {
        return match ($user->role) {
            'admin' => [
                ['label' => 'Total Pegawai', 'value' => User::query()->where('role', 'pegawai')->count()],
                ['label' => 'Total Unit Kerja', 'value' => UnitKerja::query()->count()],
                ['label' => 'Total Lokasi', 'value' => PresensiLocation::query()->count()],
                ['label' => 'Bot Telegram', 'value' => AppSetting::getValue('telegram_bot_token') ? 'Sudah Diatur' : 'Belum Diatur'],
            ],
            'atasan' => [
                ['label' => 'Bawahan Aktif', 'value' => $user->bawahans()->count()],
                ['label' => 'Unit Kerja', 'value' => $user->unitKerja?->nama_unit ?? '-'],
                ['label' => 'Chat ID Telegram', 'value' => $user->telegram_chat_id ?: 'Belum Diatur'],
                ['label' => 'Presensi Menunggu', 'value' => $this->pendingPresensiCountForAtasan((int) $user->id)],
            ],
            'kepegawaian' => [
                ['label' => 'Unit Kerja', 'value' => $user->unitKerja?->nama_unit ?? '-'],
                ['label' => 'Pegawai Di Unit', 'value' => $this->pegawaiCountForUnit((int) $user->unit_id)],
                ['label' => 'Lokasi Tersedia Unit', 'value' => $this->availableLocationCountForUnit((int) $user->unit_id)],
                ['label' => 'Hak Akses', 'value' => 'Kelola izin, laporan, dan penetapan lokasi'],
            ],
            default => [
                ['label' => 'Unit Kerja', 'value' => $user->unitKerja?->nama_unit ?? '-'],
                ['label' => 'Atasan', 'value' => $user->atasan?->nama ?? '-'],
                ['label' => 'Lokasi Absen', 'value' => $user->presensiLocation?->nama_lokasi ?? 'Belum Ditentukan'],
                ['label' => 'Shift Hari Ini', 'value' => $user->shiftHariIni()?->shift?->nama_shift ?? '-'],
            ],
        };
    }

    private function buildQuickLinks(string $role): array
    {
        return match ($role) {
            'admin' => [
                ['label' => 'Kelola User', 'route' => route('admin.users.index')],
                ['label' => 'Master Lokasi', 'route' => route('admin.locations.index')],
                ['label' => 'Laporan Presensi', 'route' => route('admin.laporan.index')],
            ],
            'atasan' => [
                ['label' => 'Approval Presensi', 'route' => route('atasan.presensi.validasi')],
                ['label' => 'Riwayat Validasi', 'route' => route('atasan.presensi.history')],
                ['label' => 'Profil Saya', 'route' => route('profile.edit')],
            ],
            'kepegawaian' => [
                ['label' => 'Input Izin', 'route' => route('kepegawaian.izin.index')],
                ['label' => 'Lokasi Absen', 'route' => route('kepegawaian.locations.index')],
                ['label' => 'Laporan Presensi', 'route' => route('kepegawaian.laporan.index')],
            ],
            default => [
                ['label' => 'Halaman Presensi', 'route' => route('pegawai.presensi.index')],
                ['label' => 'Riwayat Presensi', 'route' => route('pegawai.presensi.riwayat')],
                ['label' => 'Jadwal Shift', 'route' => route('pegawai.shift.schedule.index')],
                ['label' => 'Laporan Pribadi', 'route' => route('pegawai.laporan.index')],
            ],
        };
    }

    private function pendingPresensiCountForAtasan(int $atasanId): int
    {
        if (!Schema::hasColumn('presensis', 'atasan_id')) {
            return Presensi::query()
                ->where('status', 'menunggu')
                ->whereHas('user', fn ($query) => $query->where('atasan_id', $atasanId))
                ->count();
        }

        return Presensi::query()
            ->where('status', 'menunggu')
            ->where(function ($query) use ($atasanId) {
                $query->where('atasan_id', $atasanId)
                    ->orWhere(function ($fallback) use ($atasanId) {
                        $fallback->whereNull('atasan_id')
                            ->whereHas('user', fn ($userQuery) => $userQuery->where('atasan_id', $atasanId));
                    });
            })
            ->count();
    }

    private function pegawaiCountForUnit(int $unitId): int
    {
        if ($unitId <= 0) {
            return 0;
        }

        return User::query()
            ->where('role', 'pegawai')
            ->where('unit_id', $unitId)
            ->count();
    }

    private function availableLocationCountForUnit(int $unitId): int
    {
        if ($unitId <= 0) {
            return 0;
        }

        return PresensiLocation::query()
            ->where(function ($query) use ($unitId) {
                $query->whereNull('unit_id')
                    ->orWhere('unit_id', $unitId);
            })
            ->count();
    }

}
