<?php

namespace App\Services;

use App\Models\Izin;
use App\Models\MonthlyAttendanceRecap;
use App\Models\Presensi;
use App\Models\ShiftSchedule;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class MonthlyAttendanceRecapService
{
    public const CONFIRMATION_WINDOW_DAYS = 10;

    public function resolveCalendarMonth(string $start, string $end): ?Carbon
    {
        $startDate = Carbon::parse($start)->startOfDay();
        $endDate = Carbon::parse($end)->startOfDay();

        if (!$startDate->isSameMonth($endDate)) {
            return null;
        }

        if (!$startDate->equalTo($startDate->copy()->startOfMonth())) {
            return null;
        }

        if (!$endDate->equalTo($startDate->copy()->endOfMonth()->startOfDay())) {
            return null;
        }

        return $startDate->copy()->startOfMonth();
    }

    public function isMonthClosed(Carbon $monthStart): bool
    {
        return $monthStart->copy()->endOfMonth()->lt(now()->startOfDay());
    }

    public function ensureForUserMonth(int $userId, Carbon $monthStart): ?MonthlyAttendanceRecap
    {
        $monthStart = $monthStart->copy()->startOfMonth();

        if (!$this->isMonthClosed($monthStart)) {
            return null;
        }

        $existing = MonthlyAttendanceRecap::query()
            ->where('user_id', $userId)
            ->where('year', $monthStart->year)
            ->where('month', $monthStart->month)
            ->first();

        if ($existing && $existing->status === 'disetujui') {
            return $existing;
        }

        $payload = $this->buildRecapPayload($userId, $monthStart);

        if ($existing) {
            $existing->fill(array_merge($payload, [
                'status' => 'pending',
                'confirmed_at' => null,
                'rejected_at' => null,
                'rejection_reason' => null,
                'locked_at' => null,
            ]));
            $existing->save();

            return $existing->refresh();
        }

        return MonthlyAttendanceRecap::create(array_merge($payload, [
            'user_id' => $userId,
            'status' => 'pending',
        ]));
    }

    public function ensureForUsers(iterable $userIds, Carbon $monthStart): Collection
    {
        $recaps = collect();

        foreach (collect($userIds)->filter()->unique()->values() as $userId) {
            $recaps->put((int) $userId, $this->ensureForUserMonth((int) $userId, $monthStart));
        }

        return $recaps->map(fn ($recap) => $recap?->loadMissing('user'));
    }

    public function buildPrintGate(iterable $userIds, string $start, string $end): array
    {
        $monthStart = $this->resolveCalendarMonth($start, $end);

        if (!$monthStart) {
            return [
                'allowed' => false,
                'month_start' => null,
                'reason' => 'Laporan hanya dapat dicetak untuk 1 bulan penuh, dari tanggal 1 sampai akhir bulan.',
                'recaps' => collect(),
            ];
        }

        if (!$this->isMonthClosed($monthStart)) {
            return [
                'allowed' => false,
                'month_start' => $monthStart,
                'reason' => 'Rekap bulan ' . $monthStart->translatedFormat('F Y') . ' belum final karena bulan berjalan belum selesai.',
                'recaps' => collect(),
            ];
        }

        $recaps = $this->ensureForUsers($userIds, $monthStart);
        $notApproved = $recaps->filter(fn ($recap) => !$recap || $recap->status !== 'disetujui');

        if ($notApproved->isNotEmpty()) {
            $expiredPending = $notApproved->filter(
                fn ($recap) => $recap && $recap->status === 'pending' && $this->hasConfirmationWindowExpired(Carbon::parse($recap->period_start))
            );

            $reason = $expiredPending->isNotEmpty()
                ? 'Laporan bulan ' . $monthStart->translatedFormat('F Y') . ' tidak dapat dicetak karena masih ada pegawai yang belum mengonfirmasi rekap dalam batas 10 hari awal bulan.'
                : 'Laporan bulan ' . $monthStart->translatedFormat('F Y') . ' belum dapat dicetak karena masih ada rekap bulanan yang belum dikonfirmasi pegawai.';

            return [
                'allowed' => false,
                'month_start' => $monthStart,
                'reason' => $reason,
                'recaps' => $recaps,
            ];
        }

        return [
            'allowed' => true,
            'month_start' => $monthStart,
            'reason' => null,
            'recaps' => $recaps,
        ];
    }

    public function approveByPegawai(MonthlyAttendanceRecap $recap): MonthlyAttendanceRecap
    {
        if ($recap->status !== 'pending') {
            throw ValidationException::withMessages([
                'rekap_bulanan' => 'Rekap bulanan ini tidak dapat disetujui lagi.',
            ]);
        }

        if (!$this->isWithinConfirmationWindow(Carbon::parse($recap->period_start))) {
            throw ValidationException::withMessages([
                'rekap_bulanan' => 'Konfirmasi rekap bulanan hanya dapat dilakukan dalam 10 hari pertama pada awal bulan berikutnya.',
            ]);
        }

        $recap->update([
            'status' => 'disetujui',
            'confirmed_at' => now(),
            'rejected_at' => null,
            'rejection_reason' => null,
            'locked_at' => now(),
        ]);

        return $recap->refresh();
    }

    public function resolveConfirmationWindowStart(Carbon $monthStart): Carbon
    {
        return $monthStart->copy()->addMonth()->startOfMonth()->startOfDay();
    }

    public function resolveConfirmationDeadline(Carbon $monthStart): Carbon
    {
        return $this->resolveConfirmationWindowStart($monthStart)
            ->copy()
            ->addDays(self::CONFIRMATION_WINDOW_DAYS - 1)
            ->endOfDay();
    }

    public function isWithinConfirmationWindow(Carbon $monthStart, ?Carbon $reference = null): bool
    {
        $reference ??= now();

        return $reference->betweenIncluded(
            $this->resolveConfirmationWindowStart($monthStart),
            $this->resolveConfirmationDeadline($monthStart)
        );
    }

    public function hasConfirmationWindowExpired(Carbon $monthStart, ?Carbon $reference = null): bool
    {
        $reference ??= now();

        return $reference->gt($this->resolveConfirmationDeadline($monthStart));
    }

    public function resolvePendingRecapForDashboard(int $userId, ?Carbon $reference = null): ?MonthlyAttendanceRecap
    {
        $reference ??= now();
        $monthStart = $reference->copy()->subMonthNoOverflow()->startOfMonth();

        if (!$this->isMonthClosed($monthStart)) {
            return null;
        }

        $recap = $this->ensureForUserMonth($userId, $monthStart);
        if (!$recap || $recap->status !== 'pending') {
            return null;
        }

        return $recap;
    }

    public function calculatePresenceAchievement(int $userId, string $start, string $end): array
    {
        [$scheduleRangeStart, $scheduleRangeEnd] = $this->resolveAchievementScheduleRange($start, $end);

        $presensiRows = Presensi::query()
            ->where('user_id', $userId)
            ->whereBetween('tanggal', [$start, $end])
            ->get();

        $scheduledCount = ShiftSchedule::query()
            ->where('user_id', $userId)
            ->whereBetween('tanggal_khusus', [$scheduleRangeStart, $scheduleRangeEnd])
            ->count();

        $completedPresencePoints = $presensiRows
            ->filter(fn ($item) => in_array($item->status, ['disetujui', 'auto'], true))
            ->unique(fn ($item) => $item->tanggal . ':' . $item->resolved_mode)
            ->count();

        $presenceTargetPoints = $scheduledCount * 2;
        $attendancePercentage = $presenceTargetPoints > 0
            ? round(($completedPresencePoints / $presenceTargetPoints) * 100, 2)
            : 0.0;

        return [
            'scheduled_count' => $scheduledCount,
            'presence_target_points' => $presenceTargetPoints,
            'presence_completed_points' => $completedPresencePoints,
            'attendance_percentage' => $attendancePercentage,
        ];
    }

    private function resolveAchievementScheduleRange(string $start, string $end): array
    {
        $startDate = Carbon::parse($start)->startOfDay();
        $endDate = Carbon::parse($end)->startOfDay();

        if ($startDate->isSameMonth($endDate)) {
            return [
                $startDate->copy()->startOfMonth()->toDateString(),
                $startDate->copy()->endOfMonth()->toDateString(),
            ];
        }

        return [
            $startDate->toDateString(),
            $endDate->toDateString(),
        ];
    }

    public function rejectByPegawai(MonthlyAttendanceRecap $recap, string $reason): MonthlyAttendanceRecap
    {
        if ($recap->status !== 'pending') {
            throw ValidationException::withMessages([
                'rekap_bulanan' => 'Rekap bulanan ini tidak dapat ditolak lagi.',
            ]);
        }

        $recap->update([
            'status' => 'ditolak',
            'confirmed_at' => null,
            'rejected_at' => now(),
            'rejection_reason' => trim($reason),
            'locked_at' => null,
        ]);

        return $recap->refresh();
    }

    public function returnToPending(MonthlyAttendanceRecap $recap, int $reviewerId, ?string $reviewNotes = null): MonthlyAttendanceRecap
    {
        if ($recap->status !== 'ditolak') {
            throw ValidationException::withMessages([
                'rekap_bulanan' => 'Hanya rekap yang ditolak yang dapat dikembalikan ke pending.',
            ]);
        }

        $refreshed = $this->ensureForUserMonth((int) $recap->user_id, Carbon::parse($recap->period_start));
        if (!$refreshed) {
            throw ValidationException::withMessages([
                'rekap_bulanan' => 'Rekap bulanan tidak tersedia untuk diproses ulang.',
            ]);
        }

        $refreshed->update([
            'status' => 'pending',
            'confirmed_at' => null,
            'rejected_at' => null,
            'rejection_reason' => null,
            'reviewed_by' => $reviewerId,
            'reviewed_at' => now(),
            'review_notes' => $reviewNotes ? trim($reviewNotes) : null,
            'locked_at' => null,
        ]);

        return $refreshed->refresh();
    }

    public function isMonthLocked(int $userId, Carbon|string $date): bool
    {
        $dateValue = $date instanceof Carbon
            ? $date->copy()->startOfDay()
            : Carbon::parse($date)->startOfDay();

        return MonthlyAttendanceRecap::query()
            ->where('user_id', $userId)
            ->where('year', $dateValue->year)
            ->where('month', $dateValue->month)
            ->where('status', 'disetujui')
            ->exists();
    }

    public function lockedMonthsInRange(int $userId, Carbon|string $startDate, Carbon|string $endDate): Collection
    {
        $start = $startDate instanceof Carbon
            ? $startDate->copy()->startOfDay()
            : Carbon::parse($startDate)->startOfDay();
        $end = $endDate instanceof Carbon
            ? $endDate->copy()->startOfDay()
            : Carbon::parse($endDate)->startOfDay();

        if ($end->lt($start)) {
            [$start, $end] = [$end, $start];
        }

        $months = collect();

        foreach (CarbonPeriod::create($start->copy()->startOfMonth(), '1 month', $end->copy()->startOfMonth()) as $month) {
            $months->push($month instanceof Carbon ? $month->copy()->startOfMonth() : Carbon::parse($month)->startOfMonth());
        }

        if ($months->isEmpty()) {
            return collect();
        }

        $lockedKeys = MonthlyAttendanceRecap::query()
            ->where('user_id', $userId)
            ->where('status', 'disetujui')
            ->where(function ($query) use ($months) {
                foreach ($months as $month) {
                    $query->orWhere(function ($nested) use ($month) {
                        $nested
                            ->where('year', $month->year)
                            ->where('month', $month->month);
                    });
                }
            })
            ->get(['year', 'month'])
            ->map(fn (MonthlyAttendanceRecap $recap) => sprintf('%04d-%02d', $recap->year, $recap->month));

        return $months
            ->filter(fn (Carbon $month) => $lockedKeys->contains(sprintf('%04d-%02d', $month->year, $month->month)))
            ->values();
    }

    public function ensureMonthEditable(int $userId, Carbon|string $date, ?string $message = null): void
    {
        if ($this->isMonthLocked($userId, $date)) {
            throw ValidationException::withMessages([
                'rekap_bulanan' => $message ?: 'Data absensi pada bulan tersebut sudah disetujui pegawai dan tidak dapat diubah lagi.',
            ]);
        }
    }

    public function ensurePeriodEditable(int $userId, Carbon|string $startDate, Carbon|string $endDate, ?string $message = null): void
    {
        $lockedMonths = $this->lockedMonthsInRange($userId, $startDate, $endDate);

        if ($lockedMonths->isEmpty()) {
            return;
        }

        $monthLabels = $lockedMonths
            ->map(fn (Carbon $month) => $month->translatedFormat('F Y'))
            ->implode(', ');

        throw ValidationException::withMessages([
            'rekap_bulanan' => $message
                ? rtrim($message, '. ') . ': ' . $monthLabels . '.'
                : 'Data izin tidak dapat diinput karena rekap bulanan pada periode ' . $monthLabels . ' sudah disetujui pegawai.',
        ]);
    }

    /**
     * Auto-confirm recaps that have exceeded the confirmation window
     * 
     * @param iterable $userIds User IDs to process
     * @param Carbon $monthStart Start of the month
     * @return void
     */
    public function autoConfirmExpiredRecaps(iterable $userIds, Carbon $monthStart): void
    {
        $monthStart = $monthStart->copy()->startOfMonth();

        $expiredRecaps = MonthlyAttendanceRecap::query()
            ->whereIn('user_id', collect($userIds)->filter()->unique()->values())
            ->where('year', $monthStart->year)
            ->where('month', $monthStart->month)
            ->where('status', 'pending')
            ->get();

        foreach ($expiredRecaps as $recap) {
            if ($this->hasConfirmationWindowExpired(Carbon::parse($recap->period_start))) {
                $recap->update([
                    'status' => 'disetujui',
                    'confirmed_at' => now(),
                    'rejected_at' => null,
                    'rejection_reason' => null,
                    'locked_at' => now(),
                ]);
            }
        }
    }

    private function buildRecapPayload(int $userId, Carbon $monthStart): array
    {
        $monthEnd = $monthStart->copy()->endOfMonth();
        $rows = $this->buildRowsForPeriod($userId, $monthStart->toDateString(), $monthEnd->toDateString());
        $achievement = $this->calculatePresenceAchievement($userId, $monthStart->toDateString(), $monthEnd->toDateString());
        $totalHadir = $rows->where('status', 'hadir')->count();
        $totalIzin = $rows->where('status', 'izin')->count();
        $totalTidakAbsen = $rows->whereIn('status', ['alfa', 'ditolak'])->count();
        $totalPending = $rows->where('status', 'menunggu')->count();

        return [
            'year' => $monthStart->year,
            'month' => $monthStart->month,
            'period_start' => $monthStart->toDateString(),
            'period_end' => $monthEnd->toDateString(),
            'total_hadir' => $totalHadir,
            'total_izin' => $totalIzin,
            'total_tidak_absen' => $totalTidakAbsen,
            'total_pending' => $totalPending,
            'attendance_percentage' => $achievement['attendance_percentage'],
            'generated_at' => now(),
        ];
    }

    private function buildRowsForPeriod(int $userId, string $start, string $end): Collection
    {
        $presensis = Presensi::query()
            ->with('shift')
            ->where('user_id', $userId)
            ->whereBetween('tanggal', [$start, $end])
            ->orderBy('created_at', 'desc')
            ->get()
            ->groupBy('tanggal')
            ->map(fn ($items) => $this->mergePresensiByDate($items));

        $izins = Izin::query()
            ->where('user_id', $userId)
            ->whereDate('tanggal_mulai', '<=', $end)
            ->whereDate('tanggal_selesai', '>=', $start)
            ->get(['tanggal_mulai', 'tanggal_selesai', 'keterangan']);

        $izinDates = [];
        foreach ($izins as $izin) {
            $izinStart = Carbon::parse($izin->tanggal_mulai)->max(Carbon::parse($start));
            $izinEnd = Carbon::parse($izin->tanggal_selesai)->min(Carbon::parse($end));
            foreach (CarbonPeriod::create($izinStart, $izinEnd) as $date) {
                $izinDates[$date->toDateString()] = trim((string) ($izin->keterangan ?? ''));
            }
        }

        $rowsAll = collect();
        foreach (CarbonPeriod::create($start, $end) as $date) {
            $dateKey = $date->toDateString();
            $presensi = $presensis->get($dateKey);
            $status = 'belum';

            if (isset($izinDates[$dateKey])) {
                $status = 'izin';
            } elseif ($presensi) {
                $status = $presensi->status;
            }

            $rowsAll->push([
                'tanggal' => $dateKey,
                'status' => $status,
            ]);
        }

        return $rowsAll;
    }

    private function mergePresensiByDate(Collection $items): object
    {
        $statuses = $items->pluck('status')->filter()->values();
        $status = 'belum';

        if ($statuses->contains('menunggu')) {
            $status = 'menunggu';
        } elseif ($statuses->contains('ditolak')) {
            $status = 'ditolak';
        } elseif ($statuses->contains('alpa')) {
            $status = 'alfa';
        } elseif ($statuses->isNotEmpty() && $statuses->every(fn ($value) => in_array($value, ['disetujui', 'auto'], true))) {
            $status = 'hadir';
        }

        return (object) [
            'tanggal' => $items->max('tanggal'),
            'status' => $status,
        ];
    }
}
