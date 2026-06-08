<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('presensis', function (Blueprint $table) {
            if (Schema::hasColumn('presensis', 'validated_by')) {
                $table->dropConstrainedForeignId('validated_by');
            }

            $columnsToDrop = [];

            if (Schema::hasColumn('presensis', 'alasan_penolakan')) {
                $columnsToDrop[] = 'alasan_penolakan';
            }

            if (Schema::hasColumn('presensis', 'gps_accuracy_meter')) {
                $columnsToDrop[] = 'gps_accuracy_meter';
            }

            if ($columnsToDrop !== []) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }

    public function down(): void
    {
        Schema::table('presensis', function (Blueprint $table) {
            if (!Schema::hasColumn('presensis', 'validated_by')) {
                $table->foreignId('validated_by')
                    ->nullable()
                    ->after('waktu_batas_validasi')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('presensis', 'alasan_penolakan')) {
                $table->text('alasan_penolakan')
                    ->nullable()
                    ->after('tanggal_validasi');
            }

            if (!Schema::hasColumn('presensis', 'gps_accuracy_meter')) {
                $table->decimal('gps_accuracy_meter', 8, 2)
                    ->nullable()
                    ->after('longitude');
            }
        });
    }
};
