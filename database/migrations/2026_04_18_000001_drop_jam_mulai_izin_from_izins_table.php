<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('izins', function (Blueprint $table) {
            if (Schema::hasColumn('izins', 'jam_mulai_izin')) {
                $table->dropColumn('jam_mulai_izin');
            }
        });
    }

    public function down(): void
    {
        Schema::table('izins', function (Blueprint $table) {
            if (!Schema::hasColumn('izins', 'jam_mulai_izin')) {
                $table->time('jam_mulai_izin')->nullable()->after('tanggal_selesai');
            }
        });
    }
};
