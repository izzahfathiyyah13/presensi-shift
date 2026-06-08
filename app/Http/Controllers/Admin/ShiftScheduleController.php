<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\InAppNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class ShiftScheduleController extends Controller
{
    public function index(Request $request)
    {
        $selectedMonth = $request->query('bulan', now()->format('Y-m'));
        $selectedUnitId = $request->query('unit_id');
        $search = trim((string) $request->query('search', ''));
        $monthDate = preg_match('/^\d{4}-\d{2}$/', (string) $selectedMonth)
            ? Carbon::createFromFormat('Y-m', $selectedMonth)->startOfMonth()
            : now()->startOfMonth();
        $monthStart = $monthDate->copy()->startOfMonth();
        $monthEnd = $monthDate->copy()->endOfMonth();
        $monthDates = collect();
        for ($date = $monthStart->copy(); $date->lte($monthEnd); $date->addDay()) {
            $monthDates->push($date->copy());
        }

        $userQuery = User::query()
            ->with('unitKerja:id,nama_unit')
            ->where('role', 'pegawai')
            ->when($selectedUnitId, fn ($query) => $query->where('unit_id', $selectedUnitId))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($searchQuery) use ($search) {
                    $searchQuery->where('nama', 'like', '%' . $search . '%')
                        ->orWhere('nip', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('nama');

        $users = (clone $userQuery)
            ->paginate(10)
            ->withQueryString();

        $userIds = $users->pluck('id');

        $shifts = Shift::orderBy('nama_shift')->get();
        $unitKerjas = UnitKerja::query()->orderBy('nama_unit')->get(['id', 'nama_unit']);

        $scheduleQuery = ShiftSchedule::query()
            ->with(['user.unitKerja:id,nama_unit', 'shift'])
            ->whereHas('user', fn ($query) => $query->where('role', 'pegawai'))
            ->whereBetween('tanggal_khusus', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->when($selectedUnitId, fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->where('unit_id', $selectedUnitId)))
            ->when($search !== '', function ($query) use ($search) {
                $query->whereHas('user', function ($userQuery) use ($search) {
                    $userQuery->where(function ($searchQuery) use ($search) {
                        $searchQuery->where('nama', 'like', '%' . $search . '%')
                            ->orWhere('nip', 'like', '%' . $search . '%');
                    });
                });
            })
            ->orderBy('tanggal_khusus')
            ->orderBy('user_id');

        $activeShiftCount = (clone $scheduleQuery)->count();

        $schedules = (clone $scheduleQuery)
            ->when($userIds->isNotEmpty(), fn ($query) => $query->whereIn('user_id', $userIds))
            ->when($userIds->isEmpty(), fn ($query) => $query->whereRaw('1 = 0'))
            ->get();

        $scheduleMap = $schedules->groupBy('user_id')->map(function ($items) {
            return $items->keyBy(fn ($item) => optional($item->tanggal_khusus)->toDateString());
        });

        return view('admin.shift_schedule.index', [
            'users' => $users,
            'shifts' => $shifts,
            'schedules' => $schedules,
            'activeShiftCount' => $activeShiftCount,
            'scheduleMap' => $scheduleMap,
            'selectedMonth' => $monthDate->format('Y-m'),
            'monthDates' => $monthDates,
            'unitKerjas' => $unitKerjas,
            'selectedUnitId' => $selectedUnitId,
            'search' => $search,
        ]);
    }

    public function create()
    {
        $users = User::query()
            ->with('unitKerja:id,nama_unit')
            ->where('role', 'pegawai')
            ->orderBy('nama')
            ->get(['id', 'nama', 'nip', 'unit_id']);
        $shifts = Shift::orderBy('nama_shift')->get();

        return view('admin.shift_schedule.create', compact('users', 'shifts'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateSchedule($request);

        $user = User::query()
            ->where('role', 'pegawai')
            ->findOrFail($validated['user_id']);
        $shift = Shift::findOrFail($validated['shift_id']);
        $existingSchedule = ShiftSchedule::query()
            ->with('shift')
            ->where('user_id', $user->id)
            ->whereDate('tanggal_khusus', $validated['tanggal_khusus'])
            ->first();

        if ($this->isScheduleLocked($validated['tanggal_khusus'], $existingSchedule?->shift ?? $shift)) {
            return back()
                ->withInput()
                ->with('error', 'Jadwal shift tidak bisa diubah karena sudah masuk waktu mulai presensi.');
        }

        ShiftSchedule::updateOrCreate(
            [
                'user_id' => $user->id,
                'tanggal_khusus' => $validated['tanggal_khusus'],
            ],
            [
                'shift_id' => $validated['shift_id'],
                'hari' => $this->hariIndonesia(Carbon::parse($validated['tanggal_khusus'])),
            ]
        );

        $this->notifyScheduleUpdated($user, $validated['tanggal_khusus'], false);

        return redirect()->route('admin.shift.schedule.index', [
            'bulan' => Carbon::parse($validated['tanggal_khusus'])->format('Y-m'),
        ])->with('success', 'Jadwal shift per tanggal berhasil disimpan.');
    }

    public function edit($id)
    {
        $schedule = ShiftSchedule::with(['user.unitKerja', 'shift'])->findOrFail($id);
        $shifts = Shift::orderBy('nama_shift')->get();

        return view('admin.shift_schedule.edit', compact('schedule', 'shifts'));
    }

    public function update(Request $request, $id)
    {
        $validated = $this->validateSchedule($request, $id);

        $schedule = ShiftSchedule::with(['user', 'shift'])->findOrFail($id);
        $user = User::query()
            ->where('role', 'pegawai')
            ->findOrFail($validated['user_id']);
        $targetShift = Shift::findOrFail($validated['shift_id']);
        $lockShift = $schedule->shift ?? $targetShift;

        if (
            $this->isScheduleLocked($schedule->tanggal_khusus, $lockShift)
            || $this->isScheduleLocked($validated['tanggal_khusus'], $targetShift)
        ) {
            return back()
                ->withInput()
                ->with('error', 'Jadwal shift tidak bisa diubah karena sudah masuk waktu mulai presensi.');
        }

        $schedule->update([
            'user_id' => $user->id,
            'shift_id' => $validated['shift_id'],
            'tanggal_khusus' => $validated['tanggal_khusus'],
            'hari' => $this->hariIndonesia(Carbon::parse($validated['tanggal_khusus'])),
        ]);

        $this->notifyScheduleUpdated($user, $validated['tanggal_khusus'], true);

        return redirect()->route('admin.shift.schedule.index', [
            'bulan' => Carbon::parse($validated['tanggal_khusus'])->format('Y-m'),
        ])->with('success', 'Jadwal shift berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $schedule = ShiftSchedule::with('shift')->findOrFail($id);

        if ($this->isScheduleLocked($schedule->tanggal_khusus, $schedule->shift)) {
            return redirect()->route('admin.shift.schedule.index')
                ->with('error', 'Jadwal shift tidak bisa dihapus karena sudah masuk waktu mulai presensi.');
        }

        $schedule->delete();

        return redirect()->route('admin.shift.schedule.index')
            ->with('success', 'Jadwal shift berhasil dihapus.');
    }

    public function updateWeekly(Request $request, $userId)
    {
        return redirect()->route('admin.shift.schedule.index')
            ->with('error', 'Pola jadwal shift sekarang berbasis tanggal. Gunakan form jadwal per tanggal.');
    }

    public function updateWeeklyBulk(Request $request)
    {
        $validated = $request->validate([
            'bulan' => ['required', 'date_format:Y-m'],
            'jadwal' => ['nullable', 'array'],
            'jadwal.*' => ['nullable', 'array'],
            'jadwal.*.*' => ['nullable', 'exists:shifts,id'],
        ]);

        $monthDate = Carbon::createFromFormat('Y-m', $validated['bulan'])->startOfMonth();
        $monthStart = $monthDate->copy()->startOfMonth();
        $monthEnd = $monthDate->copy()->endOfMonth();
        $jadwal = $validated['jadwal'] ?? [];

        if (empty($jadwal)) {
            return redirect()->route('admin.shift.schedule.index', ['bulan' => $monthDate->format('Y-m')])
                ->with('error', 'Belum ada data jadwal yang dapat disimpan.');
        }

        $users = User::query()
            ->where('role', 'pegawai')
            ->whereIn('id', array_keys($jadwal))
            ->get()
            ->keyBy('id');

        $shiftIds = collect($jadwal)
            ->flatMap(fn ($rows) => array_values($rows))
            ->filter(fn ($value) => !empty($value))
            ->map(fn ($value) => (int) $value)
            ->unique()
            ->values();
        $shifts = Shift::query()
            ->whereIn('id', $shiftIds)
            ->get()
            ->keyBy('id');
        $existingSchedules = ShiftSchedule::query()
            ->with('shift')
            ->whereIn('user_id', $users->keys())
            ->whereBetween('tanggal_khusus', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get()
            ->groupBy('user_id')
            ->map(fn ($items) => $items->keyBy(fn ($item) => optional($item->tanggal_khusus)->toDateString()));

        $appliedChanges = 0;
        $blockedChanges = 0;

        foreach ($users as $userId => $user) {
            $rows = $jadwal[$userId] ?? [];
            $userExistingSchedules = $existingSchedules->get($userId, collect());
            foreach ($rows as $date => $shiftId) {
                $targetDate = Carbon::parse($date)->startOfDay();

                if ($targetDate->lt($monthStart) || $targetDate->gt($monthEnd)) {
                    continue;
                }

                $dateKey = $targetDate->toDateString();
                $currentSchedule = $userExistingSchedules->get($dateKey);
                $currentShiftId = $currentSchedule?->shift_id ? (int) $currentSchedule->shift_id : null;
                $nextShiftId = $shiftId ? (int) $shiftId : null;
                $hasChange = $currentShiftId !== $nextShiftId;

                if (!$hasChange) {
                    continue;
                }

                $currentShift = $currentSchedule?->shift;
                $targetShift = $nextShiftId ? $shifts->get($nextShiftId) : null;

                if (
                    $this->isScheduleLocked($targetDate, $currentShift)
                    || $this->isScheduleLocked($targetDate, $targetShift)
                ) {
                    $blockedChanges++;
                    continue;
                }

                if ($shiftId) {
                    ShiftSchedule::updateOrCreate(
                        [
                            'user_id' => $user->id,
                            'tanggal_khusus' => $targetDate->toDateString(),
                        ],
                        [
                            'shift_id' => $shiftId,
                            'hari' => $this->hariIndonesia($targetDate),
                        ]
                    );
                    $appliedChanges++;
                } else {
                    if ($currentSchedule) {
                        $currentSchedule->delete();
                        $appliedChanges++;
                    }
                }
            }
        }

        $redirect = redirect()->route('admin.shift.schedule.index', [
            'bulan' => $monthDate->format('Y-m'),
            'unit_id' => $request->input('unit_id'),
            'search' => $request->input('search'),
        ]);

        if ($appliedChanges === 0 && $blockedChanges > 0) {
            return $redirect->with('error', 'Semua perubahan jadwal ditolak karena sudah masuk waktu mulai presensi.');
        }

        $message = 'Jadwal shift per bulan berhasil disimpan.';
        if ($blockedChanges > 0) {
            $message .= ' ' . $blockedChanges . ' perubahan ditolak karena sudah masuk waktu mulai presensi.';
        }

        return $redirect->with('success', $message);
    }

    private function validateSchedule(Request $request, ?int $scheduleId = null): array
    {
        return $request->validate([
            'user_id' => ['required', Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'pegawai'))],
            'tanggal_khusus' => [
                'required',
                'date',
                Rule::unique('shift_schedules', 'tanggal_khusus')
                    ->ignore($scheduleId)
                    ->where(fn ($query) => $query->where('user_id', $request->input('user_id'))),
            ],
            'shift_id' => ['required', 'exists:shifts,id'],
        ], [
            'tanggal_khusus.unique' => 'Pegawai sudah memiliki jadwal pada tanggal tersebut.',
        ]);
    }

    private function notifyScheduleUpdated(User $user, string $date, bool $isUpdate): void
    {
        $formattedDate = Carbon::parse($date)->translatedFormat('d F Y');
        $actionLabel = $isUpdate ? 'Diperbarui' : 'Ditambahkan';

        $notifier = new InAppNotifier();
        $notifier->notifyUser(
            (int) $user->id,
            "Jadwal Shift {$actionLabel}",
            "Admin mengatur jadwal shift Anda untuk tanggal {$formattedDate}. Silakan cek menu presensi.",
            route('pegawai.dashboard')
        );
        $notifier->notifyRole(
            'kepegawaian',
            "Jadwal Shift {$actionLabel}",
            'Jadwal pegawai ' . $user->nama . ' untuk tanggal ' . $formattedDate . ' telah diperbarui oleh admin.',
            route('kepegawaian.dashboard')
        );
    }

    private function hariIndonesia(Carbon $date): string
    {
        return match ($date->dayOfWeekIso) {
            1 => 'senin',
            2 => 'selasa',
            3 => 'rabu',
            4 => 'kamis',
            5 => 'jumat',
            6 => 'sabtu',
            default => 'minggu',
        };
    }

    private function isScheduleLocked(Carbon|string $scheduleDate, ?Shift $shift): bool
    {
        $date = $scheduleDate instanceof Carbon
            ? $scheduleDate->copy()->startOfDay()
            : Carbon::parse($scheduleDate)->startOfDay();
        $today = now()->startOfDay();

        if ($date->lt($today)) {
            return true;
        }

        if ($date->gt($today)) {
            return false;
        }

        if (!$shift) {
            return false;
        }

        $startTime = $shift->batas_masuk_awal ?: $shift->jam_masuk;
        if (!$startTime) {
            return false;
        }

        $presensiStartAt = Carbon::parse($today->toDateString() . ' ' . $startTime);

        return now()->gte($presensiStartAt);
    }
}


