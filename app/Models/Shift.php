<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    protected $fillable = [
        'nama_shift',
        'jam_masuk',
        'jam_keluar',
        'is_overnight',
        'batas_masuk_awal',
        'batas_masuk_akhir',
        'batas_keluar_awal',
        'batas_keluar_akhir',
    ];

    public function schedules()
    {
        return $this->hasMany(ShiftSchedule::class);
    }
}
