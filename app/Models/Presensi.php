<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Presensi extends Model
{
    protected $fillable = [
        'user_id',
        'atasan_id',
        'shift_id',
        'presensi_mode',
        'tanggal',
        'jam_masuk',
        'jam_keluar',
        'foto_masuk',
        'foto_keluar',
        'latitude',
        'longitude',
        'gps_captured_at',
        'status',
        'waktu_batas_validasi',
        'tanggal_validasi',
        'keterangan_validasi',
    ];

    protected $casts = [
        'gps_captured_at' => 'datetime',
        'tanggal_validasi' => 'datetime',
        'waktu_batas_validasi' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function atasan()
    {
        return $this->belongsTo(User::class, 'atasan_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'menunggu' => 'Menunggu',
            'disetujui' => 'Disetujui',
            'auto' => 'Disetujui Otomatis',
            'ditolak' => 'Ditolak',
            'alpa' => 'Tidak Absen',
            'izin' => 'Izin',
            default => ucfirst((string) $this->status),
        };
    }

    public function getResolvedModeAttribute(): string
    {
        if (in_array($this->presensi_mode, ['masuk', 'keluar'], true)) {
            return $this->presensi_mode;
        }

        return $this->jam_keluar && !$this->jam_masuk ? 'keluar' : 'masuk';
    }

    public function getModeLabelAttribute(): string
    {
        return $this->resolved_mode === 'keluar' ? 'Absen Keluar' : 'Absen Masuk';
    }

    public function getWaktuPresensiAttribute(): ?string
    {
        return $this->resolved_mode === 'keluar'
            ? $this->jam_keluar
            : $this->jam_masuk;
    }

    public function getFotoPresensiAttribute(): ?string
    {
        return $this->resolved_mode === 'keluar'
            ? $this->foto_keluar
            : $this->foto_masuk;
    }

    public function getIsFinalAttribute(): bool
    {
        return in_array($this->status, ['disetujui', 'auto', 'alpa', 'izin'], true);
    }
}

