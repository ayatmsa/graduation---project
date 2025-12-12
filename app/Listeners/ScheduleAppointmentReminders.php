<?php

namespace App\Listeners;

use App\Events\{AppointmentBooked, AppointmentUpdated};
use App\Jobs\{SendAppointmentEmail, SendAppointmentSMS};
use Carbon\Carbon;

class ScheduleAppointmentReminders
{
    public function handle($event): void
    {
        $a = $event->appointment->loadMissing(['patient','doctor','service']);
        if (!$a->scheduled_at) return;

        $start = Carbon::parse($a->scheduled_at, config('app.timezone'));
        $now   = now();

        // نقاط التذكير: 24 ساعة، 3 ساعات
        $reminders = [
            ['diff' => now()->diffInSeconds($start->copy()->subHours(24), false), 'label' => '24h'],
            ['diff' => now()->diffInSeconds($start->copy()->subHours(3) , false), 'label' => '3h'],
        ];

        foreach ($reminders as $r) {
            // لو الوقت فات أو قريب جدًا → تجاهل (أو ارسل فورًا لو تبي)
            if ($r['diff'] <= 60) continue;

            $subject = "تذكير بالموعد خلال " . ($r['label'] === '24h' ? '24 ساعة' : '3 ساعات');
            $emailJob = new SendAppointmentEmail($a->id, 'reminder', $subject);
            $smsJob   = new SendAppointmentSMS($a->id, $subject . " - " . $start->format('Y-m-d H:i'));

            // جدولة بتأخير
            dispatch($emailJob)->delay($r['diff'])->onQueue('mail');
            dispatch($smsJob)->delay($r['diff'])->onQueue('sms');
        }
    }
}
