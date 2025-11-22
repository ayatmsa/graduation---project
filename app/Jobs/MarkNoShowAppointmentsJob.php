<?php

namespace App\Jobs;

use App\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class MarkNoShowAppointmentsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $graceMinutes;

    public function __construct(int $graceMinutes = 30)
    {
        $this->graceMinutes = $graceMinutes;
        $this->onQueue('default'); // عدّلي الطابور لو تبي
    }

    public function handle(): void
    {
        $threshold = Carbon::now()->subMinutes($this->graceMinutes);

        Appointment::where('status', 'scheduled')
            ->where('scheduled_at', '<', $threshold)
            ->chunkById(200, function ($chunk) {
                foreach ($chunk as $appointment) {
                    $appointment->status        = 'no_show';
                    $appointment->cancel_reason = 'تحويل تلقائي: تخطّي الموعد.';
                    $appointment->cancelled_by  = null;
                    $appointment->save();
                }
            });
    }
}
