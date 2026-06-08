<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Izin extends Model
{
    protected $fillable = [
        'user_id',
        'jenis',
        'kategori',
        'tanggal_mulai',
        'tanggal_selesai',
        'keterangan',
        'dokumen',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
