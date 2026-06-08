<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'presensi_location_id')) {
                $table->foreignId('presensi_location_id')
                    ->nullable()
                    ->after('unit_id')
                    ->constrained('presensi_locations')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'presensi_location_id')) {
                $table->dropConstrainedForeignId('presensi_location_id');
            }
        });
    }
};
