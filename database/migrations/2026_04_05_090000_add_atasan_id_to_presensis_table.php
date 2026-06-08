<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('presensis', function (Blueprint $table) {
            $table->foreignId('atasan_id')
                ->nullable()
                ->after('user_id')
                ->constrained('users')
                ->nullOnDelete();
        });

        DB::table('presensis')
            ->join('users', 'users.id', '=', 'presensis.user_id')
            ->whereNull('presensis.atasan_id')
            ->whereNotNull('users.atasan_id')
            ->update([
                'presensis.atasan_id' => DB::raw('users.atasan_id'),
            ]);
    }

    public function down(): void
    {
        Schema::table('presensis', function (Blueprint $table) {
            $table->dropConstrainedForeignId('atasan_id');
        });
    }
};
