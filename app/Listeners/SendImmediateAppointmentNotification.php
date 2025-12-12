<?php

namespace App\Listeners;

use App\Events\{AppointmentBooked, AppointmentUpdated, AppointmentCancelled};
use App\Jobs\{SendAppointmentEmail, SendAppointmentSMS};

class SendImmediateAppointmentNotification
{
    public function handle($event): void
    {
        $appointment = $event->appointment->loadMissing(['patient','doctor','service']);
        $id = $appointment->id;

        // نصوص مختصرة
        $dt = optional($appointment->scheduled_at)->timezone(config('app.timezone'))->format('Y-m-d H:i');
        $service = $appointment->service->name ?? 'خدمة';
        $doctor  = $appointment->doctor->full_name ?? 'الطبيب';

        if ($event instanceof AppointmentBooked) {
            // Email
            dispatch(new SendAppointmentEmail($id, 'booked', "تأكيد الموعد - {$dt}"))->onQueue('mail');
            // SMS
            dispatch(new SendAppointmentSMS($id, "تم حجز موعدك بتاريخ {$dt} • {$service} لدى {$doctor}"))->onQueue('sms');
        }

        if ($event instanceof AppointmentUpdated) {
            dispatch(new SendAppointmentEmail($id, 'updated', "تحديث على موعدك - {$dt}"))->onQueue('mail');
            dispatch(new SendAppointmentSMS($id, "تم تعديل موعدك إلى {$dt} • {$service} لدى {$doctor}"))->onQueue('sms');
        }

        if ($event instanceof AppointmentCancelled) {
            dispatch(new SendAppointmentEmail($id, 'cancelled', "إلغاء موعدك"))->onQueue('mail');
            dispatch(new SendAppointmentSMS($id, "تم إلغاء موعدك. للتواصل مع العيادة."))->onQueue('sms');
        }
    }
}
