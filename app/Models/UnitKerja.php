<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UnitKerja extends Model
{
    protected $table = 'unit_kerja';

    protected $fillable = [
        'nama_unit',
    ];

    public function users()
    {
        return $this->hasMany(User::class, 'unit_id');
    }

    public function presensiLocations()
    {
        return $this->hasMany(PresensiLocation::class, 'unit_id');
    }
}
