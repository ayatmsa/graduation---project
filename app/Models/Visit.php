<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};
use Illuminate\Support\Facades\Auth;

class Visit extends Model
{
    protected $fillable = [
        'patient_id',
        'doctor_id',
        'appointment_id',
        'service_id',
        'visit_type',
        'priority',
        'status',
        'started_at',
        'ended_at',
        'notes',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at'   => 'datetime',
    ];

    // علاقات
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function doctor(): BelongsTo { return $this->belongsTo(Doctor::class); }
    public function appointment(): BelongsTo { return $this->belongsTo(Appointment::class); }
    public function service(): BelongsTo { return $this->belongsTo(Service::class); }

    // سجلات الزيارة
    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class, 'visit_id');
    }

    // أحداث تعبئة created_by / updated_by تلقائي
    protected static function booted()
    {
        static::creating(function ($m) {
            if (Auth::id()) $m->created_by = Auth::id();
        });

        static::updating(function ($m) {
            if (Auth::id()) $m->updated_by = Auth::id();
        });
    }
}
