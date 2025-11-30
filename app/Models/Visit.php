<?php 
// app/Models/Visit.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class Visit extends Model
{
    protected $table = 'visits';

    protected $fillable = [
        'patient_id','doctor_id','appointment_id',
        'status','started_at','ended_at','notes',
        'created_by','updated_by',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at'   => 'datetime',
    ];

    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function doctor(): BelongsTo  { return $this->belongsTo(Doctor::class); }
    public function appointment(): BelongsTo { return $this->belongsTo(Appointment::class); }

    public function medicalRecords(): HasMany { return $this->hasMany(MedicalRecord::class, 'visit_id'); }

    // سكوبات مفيدة
    public function scopeOpen($q){ return $q->where('status','open'); }
    public function scopeToday($q){ return $q->whereDate('created_at', now()->toDateString()); }
}
