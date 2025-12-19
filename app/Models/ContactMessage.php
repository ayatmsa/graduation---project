<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    protected $fillable = [
        'name','phone','email','subject','message',
        'status','handled_by','handled_at','internal_note',
        'ip','user_agent'
    ];

    public const STATUS_NEW = 'new';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_CLOSED = 'closed';

    public function handler()
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
