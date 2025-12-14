<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};
use Illuminate\Support\Facades\Auth;

class Visit extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'patient_id',
        'doctor_id',
        'appointment_id',
        'service_id',
        'visit_type',     // normal, followup, emergency
        'priority',       // low, medium, high
        'status',         // open, closed, cancelled
        'started_at',
        'ended_at',
        'notes',
        'cancel_reason',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at'   => 'datetime',
        'deleted_at' => 'datetime',
    ];

    // Relations
    public function patient(): BelongsTo    { return $this->belongsTo(Patient::class); }
    public function doctor(): BelongsTo     { return $this->belongsTo(Doctor::class); }
    public function appointment(): BelongsTo{ return $this->belongsTo(Appointment::class); }
    public function service(): BelongsTo    { return $this->belongsTo(Service::class); }
    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class, 'visit_id');
    }

    protected static function booted()
    {
        static::creating(function ($m) { if (Auth::id()) $m->created_by = Auth::id(); });
        static::updating(function ($m) { if (Auth::id()) $m->updated_by = Auth::id(); });
    }
}
