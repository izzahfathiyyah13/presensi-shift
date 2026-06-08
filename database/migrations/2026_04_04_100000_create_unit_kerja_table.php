<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_kerja', function (Blueprint $table) {
            $table->id();
            $table->string('nama_unit', 150);
            $table->string('kode_unit', 50)->nullable()->unique();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        DB::table('unit_kerja')->insert([
            'nama_unit' => 'Unit Umum',
            'kode_unit' => 'UMUM',
            'keterangan' => 'Unit default untuk migrasi data pegawai lama.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_kerja');
    }
};
