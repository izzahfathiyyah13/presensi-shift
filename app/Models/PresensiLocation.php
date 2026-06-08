<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PresensiLocation extends Model
{
    protected $fillable = [
        'nama_lokasi',
        'unit_id',
        'latitude',
        'longitude',
        'radius_meter',
        'alamat',
        'is_active',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'radius_meter' => 'integer',
        'is_active' => 'boolean',
    ];

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class, 'unit_id');
    }
}

