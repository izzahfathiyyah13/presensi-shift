<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE presensis
            MODIFY status ENUM('menunggu','disetujui','ditolak','auto','alpa','izin')
            NOT NULL DEFAULT 'menunggu'
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE presensis
            MODIFY status ENUM('menunggu','disetujui','ditolak','auto','alpa')
            NOT NULL DEFAULT 'menunggu'
        ");
    }
};
