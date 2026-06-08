<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Models\User;
use App\Models\Shift;
use App\Services\MonthlyAttendanceRecapService;
use App\Services\PresensiAutoApprovalService;
use App\Services\PresensiMarkAlpaService;
use Carbon\Carbon;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('presensi:auto-approve', function () {
    $total = app(PresensiAutoApprovalService::class)->run(now());
    $this->info("Auto-approve selesai. Total data: {$total}");
})->purpose('Auto approve presensi yang melewati batas validasi 3 hari');

Artisan::command('presensi:mark-alpa {--from=} {--to=} {--days=7}', function () {
    $fromOption = $this->option('from');
    $toOption = $this->option('to');
    $daysOption = (int) $this->option('days');

    try {
        $from = $fromOption ? Carbon::parse((string) $fromOption)->startOfDay() : null;
        $to = $toOption ? Carbon::parse((string) $toOption)->startOfDay() : null;
    } catch (\Throwable $e) {
        $this->error('Format tanggal tidak valid. Gunakan format yang bisa diparse Carbon, contoh: 2026-04-01');
        return 1;
    }

    $result = app(PresensiMarkAlpaService::class)->run(now(), $from, $to, $daysOption);
    $rangeLabel = ($from || $to)
        ? (($from?->toDateString() ?? '-') . ' s/d ' . ($to?->toDateString() ?? '-'))
        : ('rolling ' . max(1, min($daysOption, 60)) . ' hari');

    $this->info("Mark tidak absen selesai ({$rangeLabel}). Dicek: {$result['checked']}, dibuat: {$result['created']}, diperbarui: {$result['updated']}");
})->purpose('Menandai alpa otomatis jika melewati jadwal tetapi tidak ada absen masuk/keluar');

Artisan::command('presensi:generate-monthly-recaps {--month=}', function () {
    $monthOption = $this->option('month');

    try {
        $monthStart = $monthOption
            ? Carbon::parse((string) $monthOption)->startOfMonth()
            : now()->copy()->subMonthNoOverflow()->startOfMonth();
    } catch (\Throwable $e) {
        $this->error('Format bulan tidak valid. Contoh: 2026-03 atau 2026-03-01');
        return 1;
    }

    $service = app(MonthlyAttendanceRecapService::class);
    if (!$service->isMonthClosed($monthStart)) {
        $this->error('Rekap bulanan hanya dapat dibuat untuk bulan yang sudah selesai.');
        return 1;
    }

    $users = User::query()
        ->where('role', 'pegawai')
        ->pluck('id');

    $created = 0;
    foreach ($users as $userId) {
        if ($service->ensureForUserMonth((int) $userId, $monthStart)) {
            $created++;
        }
    }

    $this->info('Generate rekap bulanan selesai untuk ' . $monthStart->translatedFormat('F Y') . '. Total pegawai diproses: ' . $created);
})->purpose('Membuat atau memperbarui rekap absensi bulanan pegawai untuk bulan yang sudah selesai');

Schedule::command('presensi:auto-approve')->dailyAt('00:10');

// Dinamis scheduling untuk pengecekan absen berdasarkan shift yang berakhir
// Jalankan pengecekan setiap shift berakhir + grace period (1 jam)
$shifts = Shift::all();

if ($shifts->isNotEmpty()) {
    // Collect unique shift end times
    $uniqueShiftTimes = $shifts->pluck('jam_keluar')->unique();
    
    foreach ($uniqueShiftTimes as $shiftEndTime) {
        try {
            // Parse shift end time (format: HH:mm:ss)
            $time = Carbon::createFromFormat('H:i:s', $shiftEndTime);
            $hour = $time->hour;
            $minute = $time->minute;
            
            // Schedule mark-alpa to run after shift end + 1 hour grace period
            $deadlineHour = $hour;
            $deadlineMinute = $minute + 60; // Add 1 hour
            
            // Handle minute overflow (convert to next hour)
            if ($deadlineMinute >= 60) {
                $deadlineHour = ($deadlineHour + 1) % 24;
                $deadlineMinute = $deadlineMinute % 60;
            }
            
            // Format as HH:mm for Laravel Schedule
            $deadlineTime = str_pad($deadlineHour, 2, '0', STR_PAD_LEFT) . ':' . str_pad($deadlineMinute, 2, '0', STR_PAD_LEFT);
            
            Schedule::command('presensi:mark-alpa')
                ->dailyAt($deadlineTime)
                ->withoutOverlapping();
        } catch (\Exception $e) {
            // Skip invalid time formats
            continue;
        }
    }
}

Schedule::command('presensi:generate-monthly-recaps')->monthlyOn(1, '00:20')->withoutOverlapping();

