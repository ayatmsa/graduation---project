<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'username',
        'email',
        'password',
        'active',
        'image',
    ];

    protected $hidden = ['password','remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? \Storage::disk('public')->url($this->image) : null;
    }
    public function doctor()
{
    return $this->hasOne(\App\Models\Doctor::class, 'user_id');
}

public function appointmentsCreated()
{
    return $this->hasMany(\App\Models\Appointment::class, 'created_by');
}

}