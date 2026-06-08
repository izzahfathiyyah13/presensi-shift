<?php

namespace App\Services;

use App\Models\Izin;
use App\Models\Log;
use App\Models\Presensi;
use App\Models\ShiftSchedule;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class PresensiMarkAlpaService
{
    public function __construct(
        private readonly MonthlyAttendanceRecapService $monthlyAttendanceRecapService
    ) {
    }

    public function run(?Carbon $now = null, ?Carbon $from = null, ?Carbon $to = null, int $lookbackDays = 7): array
    {
        $now ??= now();
        $checked = 0;
        $created = 0;
        $updated = 0;

        $targetDates = $this->resolveTargetDates($now, $from, $to, $lookbackDays);

        foreach ($targetDates as $targetDate) {
            $rows = $this->buildRowsForDate($targetDate);

            foreach ($rows as $row) {
                $checked++;

                $shiftEnd = Carbon::parse($targetDate->toDateString() . ' ' . $row->jam_keluar);
                if ((bool) $row->is_overnight || $row->jam_keluar <= $row->jam_masuk) {
                    $shiftEnd->addDay();
                }

                $attendanceDeadline = $shiftEnd->copy()->addHour();
                if ($now->lessThanOrEqualTo($attendanceDeadline)) {
                    continue;
                }

                $hasIzin = Izin::query()
                    ->where('user_id', $row->user_id)
                    ->whereDate('tanggal_mulai', '<=', $targetDate->toDateString())
                    ->whereDate('tanggal_selesai', '>=', $targetDate->toDateString())
                    ->exists();

                if ($hasIzin) {
                    continue;
                }

                $presensi = Presensi::query()
                    ->where('user_id', $row->user_id)
                    ->where('shift_id', $row->shift_id)
                    ->whereDate('tanggal', $targetDate->toDateString())
                    ->first();

                if ($presensi) {
                    continue;
                }

                if ($this->monthlyAttendanceRecapService->isMonthLocked((int) $row->user_id, $targetDate)) {
                    continue;
                }

                Presensi::create([
                    'user_id' => $row->user_id,
                    'shift_id' => $row->shift_id,
                    'tanggal' => $targetDate->toDateString(),
                    'status' => 'alpa',
                    'tanggal_validasi' => $now,
                    'keterangan_validasi' => 'Ditandai tidak absen otomatis oleh sistem karena tidak ada absen masuk/keluar pada jadwal.',
                ]);

                Log::create([
                    'user_id' => $row->user_id,
                    'aktivitas' => 'Auto Tidak Absen Presensi',
                    'keterangan' => 'Presensi tanggal ' . $targetDate->toDateString() . ' ditandai tidak absen otomatis oleh sistem.',
                    'ip_address' => '127.0.0.1',
                ]);

                $created++;
            }
        }

        return [
            'checked' => $checked,
            'created' => $created,
            'updated' => $updated,
        ];
    }

    private function resolveTargetDates(Carbon $now, ?Carbon $from, ?Carbon $to, int $lookbackDays): Collection
    {
        if ($from || $to) {
            $start = ($from ?? $to ?? $now)->copy()->startOfDay();
            $end = ($to ?? $from ?? $now)->copy()->startOfDay();

            if ($start->gt($end)) {
                [$start, $end] = [$end, $start];
            }

            $today = $now->copy()->startOfDay();
            if ($end->gt($today)) {
                $end = $today;
            }

            if ($start->gt($today)) {
                return collect();
            }

            $dates = collect();
            for ($cursor = $start->copy(); $cursor->lte($end); $cursor->addDay()) {
                $dates->push($cursor->copy());
            }

            return $dates;
        }

        $safeLookbackDays = max(1, min($lookbackDays, 60));
        $dates = collect();

        for ($offset = 0; $offset < $safeLookbackDays; $offset++) {
            $dates->push($now->copy()->subDays($offset)->startOfDay());
        }

        return $dates;
    }

    private function buildRowsForDate(Carbon $date): Collection
    {
        $dateString = $date->toDateString();

        $datedRows = ShiftSchedule::query()
            ->join('shifts', 'shifts.id', '=', 'shift_schedules.shift_id')
            ->join('users', 'users.id', '=', 'shift_schedules.user_id')
            ->select([
                'shift_schedules.user_id',
                'shift_schedules.shift_id',
                'shifts.jam_masuk',
                'shifts.jam_keluar',
                'shifts.is_overnight',
            ])
            ->whereDate('shift_schedules.tanggal_khusus', $dateString)
            ->where('users.role', 'pegawai')
            ->get();

        return $datedRows;
    }
}
