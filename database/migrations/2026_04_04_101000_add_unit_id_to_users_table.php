<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('unit_id')
                ->nullable()
                ->after('atasan_id')
                ->constrained('unit_kerja')
                ->nullOnDelete();
        });

        $defaultUnitId = DB::table('unit_kerja')->where('kode_unit', 'UMUM')->value('id');

        if ($defaultUnitId) {
            DB::table('users')
                ->where('role', 'pegawai')
                ->whereNull('unit_id')
                ->update([
                    'unit_id' => $defaultUnitId,
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('unit_id');
        });
    }
};
