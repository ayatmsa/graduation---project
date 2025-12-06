<?php
// app/Models/Visit.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};
use Illuminate\Support\Facades\Auth;

class Visit extends Model
{
    protected $table = 'visits';

    /** ثوابت الحالة */
    public const STATUS_OPEN    = 'open';
    public const STATUS_CLOSED  = 'closed';
    public const STATUS_CANCEL  = 'cancelled';

    /** (اختياري) ثوابت النوع/الأولوية لو بتستخدميهم */
    public const TYPE_NORMAL    = 'normal';
    public const TYPE_FOLLOWUP  = 'followup';
    public const TYPE_EMERGENCY = 'emergency';

    public const PRIORITY_LOW   = 'low';
    public const PRIORITY_MED   = 'medium';
    public const PRIORITY_HIGH  = 'high';

    protected $fillable = [
        'patient_id',
        'doctor_id',
        'appointment_id',
        'status',
        'started_at',
        'ended_at',
        'notes',
        'created_by',
        'updated_by',

        // اختياري: ضيفيهم فقط لو موجودين في قاعدة البيانات
        'priority',      // low | medium | high
        'visit_type',    // normal | followup | emergency
        'service_id',    // لو عايزة تربطي الزيارة بخدمة مبدئية
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at'   => 'datetime',
    ];

    /*============= علاقات =============*/
    public function patient(): BelongsTo     { return $this->belongsTo(Patient::class); }
    public function doctor(): BelongsTo      { return $this->belongsTo(Doctor::class); }
    public function appointment(): BelongsTo { return $this->belongsTo(Appointment::class); }

    // لو عندك جدول services
    public function service(): BelongsTo     { return $this->belongsTo(Service::class); }

    // أهم علاقة لربط مخطط الأسنان بالسجلات الطبية داخل الزيارة
    public function medicalRecords(): HasMany
    {
        // المفتاح الخارجي في medical_records هو visit_id
        return $this->hasMany(MedicalRecord::class, 'visit_id');
    }

    /*============= Scopes =============*/
    public function scopeOpen($q)  { return $q->where('status', self::STATUS_OPEN); }
    public function scopeToday($q) { return $q->whereDate('created_at', now()->toDateString()); }

    /*============= أحداث لتعبئة created_by/updated_by تلقائيًا =============*/
    protected static function booted()
    {
        static::creating(function ($model) {
            if (empty($model->created_by) && Auth::id()) {
                $model->created_by = Auth::id();
            }
        });

        static::updating(function ($model) {
            if (Auth::id()) {
                $model->updated_by = Auth::id();
            }
        });
    }

    /*============= أدوات صغيرة =============*/
    public function getIsOpenAttribute(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }
}
