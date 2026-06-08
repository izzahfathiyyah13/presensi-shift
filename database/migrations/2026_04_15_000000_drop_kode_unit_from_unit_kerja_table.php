<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('unit_kerja', function (Blueprint $table) {
            if (Schema::hasColumn('unit_kerja', 'kode_unit')) {
                $table->dropColumn('kode_unit');
            }
        });
    }

    public function down(): void
    {
        Schema::table('unit_kerja', function (Blueprint $table) {
            if (!Schema::hasColumn('unit_kerja', 'kode_unit')) {
                $table->string('kode_unit', 50)->nullable()->unique()->after('nama_unit');
            }
        });
    }
};
