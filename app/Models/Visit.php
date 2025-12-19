<?php
// app/Models/Visit.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};
use Illuminate\Support\Facades\Auth;

class Visit extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'patient_id','doctor_id','appointment_id','service_id',
        'visit_type',   // normal, followup, emergency
        'priority',     // low, medium, high
        'status',       // open, closed, cancelled
        'started_at','ended_at','notes','cancel_reason',
        'created_by','updated_by',
    ];

    protected $casts = [
        'started_at'=>'datetime',
        'ended_at'=>'datetime',
        'deleted_at'=>'datetime',
    ];

    protected $appends = [
        'visit_type_label','priority_label','status_label',
        'status_badge_class','priority_badge_class',
    ];

    // Relations
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function doctor(): BelongsTo { return $this->belongsTo(Doctor::class); }
    public function appointment(): BelongsTo { return $this->belongsTo(Appointment::class); }
    public function service(): BelongsTo { return $this->belongsTo(Service::class); }
    public function medicalRecords(): HasMany { return $this->hasMany(MedicalRecord::class,'visit_id'); }
public function procedurePhotos()
{
    return $this->hasMany(ProcedurePhoto::class, 'visit_id');
}

    // Labels (عربي)
    public function getVisitTypeLabelAttribute(): string
    {
        return [
            'normal'    => 'عادية',
            'followup'  => 'متابعة',
            'emergency' => 'طارئة',
        ][$this->visit_type] ?? $this->visit_type;
    }

    public function getPriorityLabelAttribute(): string
    {
        return [
            'low'    => 'منخفضة',
            'medium' => 'متوسطة',
            'high'   => 'عاجلة',
        ][$this->priority] ?? $this->priority;
    }

    public function getStatusLabelAttribute(): string
    {
        return [
            'open'      => 'مفتوحة',
            'closed'    => 'مقفلة',
            'cancelled' => 'ملغاة',
        ][$this->status] ?? $this->status;
    }

    // Badge CSS classes
    public function getStatusBadgeClassAttribute(): string
    {
        return match($this->status){
            'open'      => 'badge bg-success',
            'closed'    => 'badge bg-secondary',
            'cancelled' => 'badge bg-danger',
            default     => 'badge bg-light'
        };
    }

    public function getPriorityBadgeClassAttribute(): string
    {
        return match($this->priority){
            'high'   => 'badge bg-danger',
            'medium' => 'badge bg-warning',
            'low'    => 'badge bg-info',
            default  => 'badge bg-light'
        };
    }

    // Audit
    protected static function booted()
    {
        static::creating(function ($m) { if (Auth::id()) $m->created_by = Auth::id(); });
        static::updating(function ($m) { if (Auth::id()) $m->updated_by = Auth::id(); });
    }
}
