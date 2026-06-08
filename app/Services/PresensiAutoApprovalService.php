<?php

namespace App\Services;

use App\Models\Log;
use App\Models\Presensi;
use Carbon\CarbonInterface;

class PresensiAutoApprovalService
{
    public function __construct(
        private readonly MonthlyAttendanceRecapService $monthlyAttendanceRecapService
    ) {
    }

    public function run(?CarbonInterface $now = null): int
    {
        $now = $now ? $now->copy() : now();
        $fallbackLimit = $now->copy()->subDays(3);
        $total = 0;

        Presensi::query()
            ->where('status', 'menunggu')
            ->where(function ($query) use ($now, $fallbackLimit) {
                $query->where(function ($q) use ($now) {
                    $q->whereNotNull('waktu_batas_validasi')
                        ->where('waktu_batas_validasi', '<=', $now);
                })->orWhere(function ($q) use ($fallbackLimit) {
                    $q->whereNull('waktu_batas_validasi')
                        ->where('created_at', '<=', $fallbackLimit);
                });
            })
            ->orderBy('id')
            ->chunkById(200, function ($items) use (&$total, $now) {
                foreach ($items as $presensi) {
                    if ($this->monthlyAttendanceRecapService->isMonthLocked((int) $presensi->user_id, (string) $presensi->tanggal)) {
                        continue;
                    }

                    $presensi->update([
                        'status' => 'auto',
                        'tanggal_validasi' => $now,
                        'keterangan_validasi' => 'Disetujui otomatis oleh sistem karena melewati batas waktu validasi 3 hari.',
                    ]);

                    Log::create([
                        'user_id' => $presensi->user_id,
                        'aktivitas' => 'Auto Approval Presensi',
                        'keterangan' => 'Presensi ID #' . $presensi->id . ' disetujui otomatis oleh sistem (3 hari tanpa validasi atasan).',
                        'ip_address' => '127.0.0.1',
                    ]);

                    $total++;
                }
            });

        return $total;
    }
}
