<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shift_schedules', function (Blueprint $table) {
            if ($this->indexExists('shift_schedules', 'shift_schedules_user_id_hari_unique')) {
                $table->dropUnique('shift_schedules_user_id_hari_unique');
            }

            if (! $this->indexExists('shift_schedules', 'shift_schedules_user_id_tanggal_khusus_unique')) {
                $table->unique(['user_id', 'tanggal_khusus'], 'shift_schedules_user_id_tanggal_khusus_unique');
            }
        });

        if (Schema::hasTable('shift_schedule_customs')) {
            $legacySchedules = DB::table('shift_schedule_customs')->get();

            foreach ($legacySchedules as $item) {
                DB::table('shift_schedules')->updateOrInsert(
                    [
                        'user_id' => $item->user_id,
                        'tanggal_khusus' => $item->tanggal,
                    ],
                    [
                        'hari' => strtolower(Carbon::parse($item->tanggal)->locale('id')->dayName),
                        'shift_id' => $item->shift_id,
                        'created_at' => $item->created_at ?? now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        Schema::table('shift_schedules', function (Blueprint $table) {
            if ($this->indexExists('shift_schedules', 'shift_schedules_user_id_tanggal_khusus_unique')) {
                $table->dropUnique('shift_schedules_user_id_tanggal_khusus_unique');
            }

            if (! $this->indexExists('shift_schedules', 'shift_schedules_user_id_hari_unique')) {
                $table->unique(['user_id', 'hari'], 'shift_schedules_user_id_hari_unique');
            }
        });
    }

    private function indexExists(string $tableName, string $indexName): bool
    {
        return DB::table('information_schema.statistics')
            ->where('table_schema', DB::getDatabaseName())
            ->where('table_name', $tableName)
            ->where('index_name', $indexName)
            ->exists();
    }
};
