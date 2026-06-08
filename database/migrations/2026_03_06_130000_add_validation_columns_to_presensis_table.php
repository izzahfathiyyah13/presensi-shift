<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('presensis', function (Blueprint $table) {
            if (!Schema::hasColumn('presensis', 'validated_by')) {
                $table->foreignId('validated_by')
                    ->nullable()
                    ->after('waktu_batas_validasi')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('presensis', 'tanggal_validasi')) {
                $table->dateTime('tanggal_validasi')->nullable()->after('validated_by');
            }

            if (!Schema::hasColumn('presensis', 'keterangan_validasi')) {
                $table->text('keterangan_validasi')->nullable()->after('alasan_penolakan');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('presensis', function (Blueprint $table) {
            if (Schema::hasColumn('presensis', 'validated_by')) {
                $table->dropConstrainedForeignId('validated_by');
            }

            if (Schema::hasColumn('presensis', 'tanggal_validasi')) {
                $table->dropColumn('tanggal_validasi');
            }

            if (Schema::hasColumn('presensis', 'keterangan_validasi')) {
                $table->dropColumn('keterangan_validasi');
            }
        });
    }
};
