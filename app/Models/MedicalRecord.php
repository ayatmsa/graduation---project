<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicalRecord extends Model
{


    
    protected $fillable = [
        'patient_id',
        'doctor_id',
        'visit_id',
        'appointment_id',
        'record_type',
        'chief_complaint',
        'diagnosis',
        'treatment_plan',
        'notes',
        'next_visit_date',
        'created_by',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function procedures()
    {
        return $this->hasMany(DentalProcedure::class);
    }

    public function attachments()
    {
        return $this->hasMany(PatientAttachment::class);
    }

public function visit()
{
    return $this->belongsTo(\App\Models\Visit::class, 'visit_id');
}



}
