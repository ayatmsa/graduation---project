<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Patient extends Model
{
    use HasFactory;

    protected $fillable = [
        'full_name',
        'gender',
        'birth_date',
        'phone',
        'email',
        'medical_history',
        'current_medications',
        'allergies',
        'general_notes',
        'active',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'active'     => 'boolean',
    ];

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

     public function visits()
    {
        return $this->hasMany(Visit::class, 'patient_id');
    }


public function medicalRecords()
{
    return $this->hasMany(MedicalRecord::class);
}

public function attachments()
{
    return $this->hasMany(PatientAttachment::class);
}
}
