<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('presensis', 'presensi_mode')) {
            Schema::table('presensis', function (Blueprint $table) {
                $table->enum('presensi_mode', ['masuk', 'keluar'])
                    ->default('masuk')
                    ->after('shift_id');
            });
        }

        $now = now();
        $records = DB::table('presensis')->orderBy('id')->get();

        foreach ($records as $record) {
            $hasMasuk = !empty($record->jam_masuk) || !empty($record->foto_masuk);
            $hasKeluar = !empty($record->jam_keluar) || !empty($record->foto_keluar);

            if ($hasMasuk && $hasKeluar) {
                DB::table('presensis')
                    ->where('id', $record->id)
                    ->update([
                        'presensi_mode' => 'masuk',
                        'jam_keluar' => null,
                        'foto_keluar' => null,
                        'updated_at' => $now,
                    ]);

                DB::table('presensis')->insert([
                    'user_id' => $record->user_id,
                    'shift_id' => $record->shift_id,
                    'presensi_mode' => 'keluar',
                    'tanggal' => $record->tanggal,
                    'jam_masuk' => null,
                    'jam_keluar' => $record->jam_keluar,
                    'foto_masuk' => null,
                    'foto_keluar' => $record->foto_keluar,
                    'latitude' => $record->latitude,
                    'longitude' => $record->longitude,
                    'gps_accuracy_meter' => $record->gps_accuracy_meter ?? null,
                    'gps_captured_at' => $record->gps_captured_at ?? null,
                    'status' => $record->status,
                    'waktu_batas_validasi' => $record->waktu_batas_validasi,
                    'validated_by' => $record->validated_by,
                    'tanggal_validasi' => $record->tanggal_validasi,
                    'alasan_penolakan' => $record->alasan_penolakan,
                    'keterangan_validasi' => $record->keterangan_validasi,
                    'atasan_id' => $record->atasan_id ?? null,
                    'created_at' => $record->created_at,
                    'updated_at' => $now,
                ]);

                continue;
            }

            DB::table('presensis')
                ->where('id', $record->id)
                ->update([
                    'presensi_mode' => $hasKeluar ? 'keluar' : 'masuk',
                    'updated_at' => $now,
                ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('presensis', 'presensi_mode')) {
            Schema::table('presensis', function (Blueprint $table) {
                $table->dropColumn('presensi_mode');
            });
        }
    }
};
