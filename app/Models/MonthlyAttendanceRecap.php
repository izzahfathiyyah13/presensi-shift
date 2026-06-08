<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MonthlyAttendanceRecap extends Model
{
    protected $fillable = [
        'user_id',
        'year',
        'month',
        'period_start',
        'period_end',
        'total_hadir',
        'total_izin',
        'total_tidak_absen',
        'total_pending',
        'attendance_percentage',
        'status',
        'generated_at',
        'confirmed_at',
        'rejected_at',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
        'locked_at',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'generated_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'rejected_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'locked_at' => 'datetime',
        'attendance_percentage' => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'Pending',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            default => ucfirst((string) $this->status),
        };
    }
}
