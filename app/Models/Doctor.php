<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Doctor extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'specialty_id',
        'full_name',
        'license_number',
        'phone',
        'active',
        'notes',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function specialty()
    {
        return $this->belongsTo(Specialty::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function workingHours()
{
    return $this->hasMany(\App\Models\DoctorWorkingHour::class, 'doctor_id');
}

public function dayOffs()
{
    return $this->hasMany(\App\Models\DoctorDayOff::class, 'doctor_id');
}

public function medicalRecords()
{
    return $this->hasMany(MedicalRecord::class);
}
}
