<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('unit_kerja', 'keterangan')) {
            Schema::table('unit_kerja', function (Blueprint $table) {
                $table->dropColumn('keterangan');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasColumn('unit_kerja', 'keterangan')) {
            Schema::table('unit_kerja', function (Blueprint $table) {
                $table->text('keterangan')->nullable()->after('kode_unit');
            });
        }
    }
};

