<?php

namespace App\Services;

use Illuminate\Support\Facades\Mail;
use Illuminate\Contracts\View\Factory as ViewFactory;

class NotificationService
{
    public function __construct(protected ViewFactory $view) {}

    public function sendEmail(string $to, string $subject, string $view, array $data = []): void
    {
        Mail::send($view, $data, function($m) use ($to, $subject) {
            $m->to($to)->subject($subject);
        });
    }

    public function sendSMS(string $phone, string $message): void
    {
        // TODO: اربطي مزودك الحقيقي هنا (Twilio/Nexmo/مزود محلي...)
        // مثال وهمي:
        // Http::post(config('services.sms.endpoint'), [
        //    'to' => $phone,
        //    'message' => $message,
        //    'api_key' => config('services.sms.key'),
        // ]);
        \Log::info("SMS → {$phone}: {$message}");
    }
}
