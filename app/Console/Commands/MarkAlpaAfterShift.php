<?php

namespace App\Console\Commands;

use App\Models\Shift;
use App\Services\PresensiMarkAlpaService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class MarkAlpaAfterShift extends Command
{
    protected $signature = 'presensi:mark-alpa-after-shift';
    protected $description = 'Menandai alpa otomatis untuk shift-shift yang baru saja selesai';

    public function __construct(
        private readonly PresensiMarkAlpaService $presensiMarkAlpaService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $now = now();
        
        // Dapatkan semua unique shift times
        $shifts = Shift::all();
        
        if ($shifts->isEmpty()) {
            $this->info('Tidak ada shift yang ditemukan.');
            return 0;
        }

        $shiftsThatJustEnded = [];

        foreach ($shifts as $shift) {
            // Parse shift end time
            $shiftEndTime = Carbon::createFromFormat('H:i:s', $shift->jam_keluar);
            
            // Calculate deadline (shift end + 1 hour grace period)
            $deadline = $shiftEndTime->copy()->addHour();
            
            // Get current time in HH:mm format
            $currentTime = $now->format('H:i:s');
            
            // Check if current time is exactly at or shortly after the deadline
            // Give a 2-minute window to catch the shift end
            $window = $deadline->copy();
            $windowStart = $window->copy()->subMinutes(2);
            $windowEnd = $window->copy()->addMinutes(2);
            
            if ($now->isBetween($windowStart, $windowEnd)) {
                $shiftsThatJustEnded[] = $shift;
            }
        }

        if (empty($shiftsThatJustEnded)) {
            $this->info('Tidak ada shift yang baru saja selesai dalam window waktu ini.');
            return 0;
        }

        $this->info('Ditemukan ' . count($shiftsThatJustEnded) . ' shift yang baru saja selesai. Menjalankan pengecekan absen...');

        // Run mark-alpa check for the last lookback days
        $result = $this->presensiMarkAlpaService->run(
            now(),
            null,  // from
            null,  // to
            7      // lookback days
        );

        $this->info("Pengecekan selesai. Dicek: {$result['checked']}, dibuat: {$result['created']}, diperbarui: {$result['updated']}");

        return 0;
    }
}
