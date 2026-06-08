<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monthly_attendance_recaps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedInteger('total_hadir')->default(0);
            $table->unsignedInteger('total_izin')->default(0);
            $table->unsignedInteger('total_tidak_absen')->default(0);
            $table->unsignedInteger('total_pending')->default(0);
            $table->decimal('attendance_percentage', 5, 2)->default(0);
            $table->enum('status', ['pending', 'disetujui', 'ditolak'])->default('pending');
            $table->dateTime('generated_at')->nullable();
            $table->dateTime('confirmed_at')->nullable();
            $table->dateTime('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->dateTime('locked_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'year', 'month'], 'monthly_attendance_recaps_user_year_month_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_attendance_recaps');
    }
};
