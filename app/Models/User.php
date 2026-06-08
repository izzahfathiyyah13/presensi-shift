<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'nama',
        'nip',
        'jabatan',
        'tanggal_lahir',
        'role',
        'password',
        'telegram_chat_id',
        'atasan_id',
        'unit_id',
        'presensi_location_id',
        'is_presensi_radius_active',
        'foto_profil',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'tanggal_lahir' => 'date',
            'is_presensi_radius_active' => 'boolean',
        ];
    }

    public function shiftSchedules()
    {
        return $this->hasMany(ShiftSchedule::class);
    }

    public function atasan()
    {
        return $this->belongsTo(User::class, 'atasan_id');
    }

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class, 'unit_id');
    }

    public function presensiLocation()
    {
        return $this->belongsTo(PresensiLocation::class, 'presensi_location_id');
    }

    public function bawahans()
    {
        return $this->hasMany(User::class, 'atasan_id');
    }

    public function shiftHariIni()
    {
        $today = Carbon::today();

        $schedule = $this->shiftSchedules()
            ->whereDate('tanggal_khusus', $today->toDateString())
            ->with('shift')
            ->first();

        if ($schedule) {
            return $schedule;
        }

        return null;
    }

    public function isAdmin()
    {
        return $this->role === 'admin';
    }

    public function isPegawai()
    {
        return $this->role === 'pegawai';
    }

    public function isAtasan()
    {
        return $this->role === 'atasan';
    }

    public function isKepegawaian()
    {
        return $this->role === 'kepegawaian';
    }

    public function presensis()
    {
        return $this->hasMany(Presensi::class);
    }

    public function appNotifications()
    {
        return $this->hasMany(AppNotification::class);
    }

    public function monthlyAttendanceRecaps()
    {
        return $this->hasMany(MonthlyAttendanceRecap::class);
    }

    public function getProfilePhotoUrlAttribute()
    {
        return $this->foto_profil
            ? asset('storage/' . $this->foto_profil)
            : null;
    }
}

