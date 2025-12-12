<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DentalProcedure extends Model
{
    protected $fillable = [
        'medical_record_id',
        'tooth_number',
        'tooth_surface',
        'service_id',
        'status',
        'amount',
        'discount',
        'total',
        'notes',
    ];

    public function medicalRecord()
    {
        return $this->belongsTo(MedicalRecord::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }
    
}
