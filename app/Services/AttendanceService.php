<?php

namespace App\Services;

use App\Models\Izin;
use Carbon\Carbon;

class AttendanceService
{
    public const STATUS_HADIR_LENGKAP = 'hadir_lengkap';
    public const STATUS_HADIR_MASUK_SAJA = 'hadir_masuk_saja';
    public const STATUS_HADIR_KELUAR_SAJA = 'hadir_keluar_saja';
    public const STATUS_IZIN = 'izin';
    public const STATUS_TIDAK_HADIR = 'tidak_hadir';

    public const CATEGORY_HADIR = 'hadir';
    public const CATEGORY_IZIN = 'izin';
    public const CATEGORY_ALPA = 'alpa';

    public function evaluate(?string $checkIn, ?string $checkOut, ?Izin $izin = null, ?string $attendanceDate = null): array
    {
        $hasCheckIn = filled($checkIn);
        $hasCheckOut = filled($checkOut);

        if ($izin) {
            return $this->buildResult(
                self::STATUS_IZIN,
                'Izin',
                self::CATEGORY_IZIN,
                $hasCheckIn,
                $hasCheckOut,
                null
            );
        }

        if ($hasCheckIn && $hasCheckOut) {
            $minutes = $this->calculateWorkDurationMinutes($attendanceDate, $checkIn, $checkOut);

            return $this->buildResult(
                self::STATUS_HADIR_LENGKAP,
                'Hadir Lengkap',
                self::CATEGORY_HADIR,
                true,
                true,
                $minutes
            );
        }

        if ($hasCheckIn) {
            return $this->buildResult(
                self::STATUS_HADIR_MASUK_SAJA,
                'Hadir (Masuk saja)',
                self::CATEGORY_HADIR,
                true,
                false,
                null
            );
        }

        if ($hasCheckOut) {
            return $this->buildResult(
                self::STATUS_HADIR_KELUAR_SAJA,
                'Hadir (Keluar saja)',
                self::CATEGORY_HADIR,
                false,
                true,
                null
            );
        }

        return $this->buildResult(
            self::STATUS_TIDAK_HADIR,
            'Tidak Hadir',
            self::CATEGORY_ALPA,
            false,
            false,
            null
        );
    }

    public function calculateWorkDurationMinutes(
        ?string $attendanceDate,
        ?string $checkIn,
        ?string $checkOut = null
    ): ?int {
        if (!filled($attendanceDate) || !filled($checkIn)) {
            return null;
        }

        $checkInAt = Carbon::parse($attendanceDate . ' ' . $checkIn);
        $endAt = null;

        if (filled($checkOut)) {
            $endAt = Carbon::parse($attendanceDate . ' ' . $checkOut);
            if ($endAt->lt($checkInAt)) {
                $endAt->addDay();
            }
        }

        if (!$endAt || $endAt->lte($checkInAt)) {
            return null;
        }

        return $checkInAt->diffInMinutes($endAt);
    }

    private function buildResult(
        string $statusCode,
        string $statusLabel,
        string $category,
        bool $hasCheckIn,
        bool $hasCheckOut,
        ?int $workDurationMinutes
    ): array {
        return [
            'status_code' => $statusCode,
            'status_label' => $statusLabel,
            'status_category' => $category,
            'is_present' => in_array($category, [self::CATEGORY_HADIR], true),
            'has_check_in' => $hasCheckIn,
            'has_check_out' => $hasCheckOut,
            'work_duration_minutes' => $workDurationMinutes,
            'work_duration_human' => $this->formatMinutes($workDurationMinutes),
        ];
    }

    private function formatMinutes(?int $minutes): ?string
    {
        if ($minutes === null || $minutes < 1) {
            return null;
        }

        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;

        if ($hours > 0 && $remainingMinutes > 0) {
            return $hours . ' jam ' . $remainingMinutes . ' menit';
        }

        if ($hours > 0) {
            return $hours . ' jam';
        }

        return $remainingMinutes . ' menit';
    }
}
