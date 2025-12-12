<?php

namespace App\Jobs;

use App\Models\Appointment;
use App\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\{InteractsWithQueue, SerializesModels};

class SendAppointmentSMS implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $appointmentId,
        public string $message,
        public string $mode = 'reminder' // 'reminder' | 'manual'
    ) {}

    public function handle(NotificationService $notify): void
    {
        $appointment = Appointment::with('patient')->find($this->appointmentId);
        $phone = $appointment?->patient?->phone;
        if (!$appointment || empty($phone)) return;

        // ⛔ امنع فقط في وضع التذكير
        if ($this->mode === 'reminder' && $appointment->status !== 'scheduled') {
            \Log::info("⛔ Skip SMS: Appointment {$appointment->id} status={$appointment->status}");
            return;
        }
        if ($this->mode === 'reminder' && now()->greaterThan($appointment->scheduled_at)) {
            \Log::info("⛔ Skip SMS: Appointment {$appointment->id} already passed");
            return;
        }

        $notify->sendSMS($phone, $this->message);
    }
}

