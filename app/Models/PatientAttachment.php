<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PatientAttachment extends Model
{
    protected $fillable = [
        'patient_id',
        'medical_record_id',
        'appointment_id',
        'type',
        'file_path',
        'original_name',
        'mime_type',
        'size_in_bytes',
        'notes',
        'uploaded_by',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function medicalRecord()
    {
        return $this->belongsTo(MedicalRecord::class);
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }
}
