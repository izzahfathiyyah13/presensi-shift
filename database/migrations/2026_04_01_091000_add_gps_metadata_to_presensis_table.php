<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('presensis', function (Blueprint $table) {
            if (!Schema::hasColumn('presensis', 'gps_accuracy_meter')) {
                $table->decimal('gps_accuracy_meter', 8, 2)->nullable()->after('longitude');
            }

            if (!Schema::hasColumn('presensis', 'gps_captured_at')) {
                $table->dateTime('gps_captured_at')->nullable()->after('gps_accuracy_meter');
            }
        });
    }

    public function down(): void
    {
        Schema::table('presensis', function (Blueprint $table) {
            if (Schema::hasColumn('presensis', 'gps_captured_at')) {
                $table->dropColumn('gps_captured_at');
            }

            if (Schema::hasColumn('presensis', 'gps_accuracy_meter')) {
                $table->dropColumn('gps_accuracy_meter');
            }
        });
    }
};
