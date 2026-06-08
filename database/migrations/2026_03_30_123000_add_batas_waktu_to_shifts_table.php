<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shifts', function (Blueprint $table) {
            $table->time('batas_masuk_awal')->nullable()->after('jam_masuk');
            $table->time('batas_masuk_akhir')->nullable()->after('batas_masuk_awal');
            $table->time('batas_keluar_awal')->nullable()->after('jam_keluar');
            $table->time('batas_keluar_akhir')->nullable()->after('batas_keluar_awal');
        });
    }

    public function down(): void
    {
        Schema::table('shifts', function (Blueprint $table) {
            $table->dropColumn([
                'batas_masuk_awal',
                'batas_masuk_akhir',
                'batas_keluar_awal',
                'batas_keluar_akhir',
            ]);
        });
    }
};
