<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $units = DB::table('unit_kerja')
            ->orderBy('id')
            ->get(['id']);

        $counter = 1;
        foreach ($units as $unit) {
            DB::table('unit_kerja')
                ->where('id', $unit->id)
                ->update([
                    'kode_unit' => 'UK' . str_pad((string) $counter, 3, '0', STR_PAD_LEFT),
                    'updated_at' => now(),
                ]);

            $counter++;
        }
    }

    public function down(): void
    {
        // Tidak mengembalikan kode lama karena pemetaan sebelumnya tidak deterministik.
    }
};

