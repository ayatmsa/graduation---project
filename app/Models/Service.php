<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'category',
        'default_duration_minutes',
        'default_price',
        'description',
        'active',
    ];

    protected $casts = [
        'default_price' => 'decimal:2',
        'active'        => 'boolean',
    ];

    public function appointments()
    {
        return $this->hasMany(Appointment::class, 'service_id');
    }
}
