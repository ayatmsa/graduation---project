<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class Appointment extends Model
{
    use HasFactory, SoftDeletes;

    
    protected $fillable = [
        'doctor_id','patient_id','service_id',
        'scheduled_at','duration_minutes',
        'status','cancel_reason','no_show_reason',
        'notes','created_by','cancelled_by',
        'rescheduled_at','rescheduled_by',
    ];

    protected $casts = [
        'scheduled_at'   => 'datetime',
        'rescheduled_at' => 'datetime',
    ];

    // علاقات
    public function doctor()   { return $this->belongsTo(Doctor::class, 'doctor_id'); }
    public function patient()  { return $this->belongsTo(Patient::class, 'patient_id'); }
    public function service()  { return $this->belongsTo(Service::class, 'service_id'); }
    public function creator()  { return $this->belongsTo(User::class, 'created_by'); }
    public function canceller(){ return $this->belongsTo(User::class, 'cancelled_by'); }
    public function rescheduler(){ return $this->belongsTo(User::class, 'rescheduled_by'); }
    public function medicalRecords(){ return $this->hasMany(MedicalRecord::class); }

    // EndAt محسوبة
    public function getEndAtAttribute(): ?Carbon
    {
        if (!$this->scheduled_at) return null;
        return (clone $this->scheduled_at)->addMinutes($this->duration_minutes ?? 30);
    }

    // نطاق تداخل SQL (أسرع من contains على الذاكرة)
    public function scopeOverlap(Builder $q, int $doctorId, string $date, string $start, string $end, ?int $excludeId = null): Builder
    {
        return $q->where('doctor_id', $doctorId)
            ->whereDate('scheduled_at', $date)
            ->whereIn('status', ['scheduled','completed'])
            ->when($excludeId, fn($qq)=>$qq->where('id','!=',$excludeId))
            ->whereRaw(
                '(scheduled_at < ?) AND (DATE_ADD(scheduled_at, INTERVAL duration_minutes MINUTE) > ?)',
                ["{$date} {$end}:00", "{$date} {$start}:00"]
            );
    }
}
