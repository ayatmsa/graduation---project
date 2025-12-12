<?php

namespace App\Jobs;

use App\Models\Appointment;
use App\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\{InteractsWithQueue, SerializesModels};

class SendAppointmentEmail implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $appointmentId,
        public string $template,
        public string $subject,
        public string $mode = 'reminder' // 'reminder' | 'manual'
    ) {}

    public function handle(NotificationService $notify): void
    {
        $appointment = Appointment::with(['patient','doctor','service'])->find($this->appointmentId);
        if (!$appointment || empty($appointment->patient?->email)) return;

        // ⛔ امنع فقط في وضع التذكير
        if ($this->mode === 'reminder' && $appointment->status !== 'scheduled') {
            \Log::info("⛔ Skip Email: Appointment {$appointment->id} status={$appointment->status}");
            return;
        }
        if ($this->mode === 'reminder' && now()->greaterThan($appointment->scheduled_at)) {
            \Log::info("⛔ Skip Email: Appointment {$appointment->id} already passed");
            return;
        }

        $notify->sendEmail(
            to: $appointment->patient->email,
            subject: $this->subject,
            view: "emails.appointments.{$this->template}",
            data: ['a' => $appointment]
        );
    }
}
