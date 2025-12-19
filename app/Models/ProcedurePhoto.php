<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProcedurePhoto extends Model
{
    protected $table = 'procedure_photos';

    protected $fillable = [
        'visit_id','type','file_path','caption','uploaded_by'
    ];

    public function visit()
    {
        return $this->belongsTo(Visit::class, 'visit_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
