<?php

namespace App\Jobs;

use App\Events\AppointmentUpdated;
use App\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\{InteractsWithQueue, SerializesModels};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class MarkNoShowAppointmentsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $graceMinutes;
    public bool $dryRun;

    /**
     * @param int|null $graceMinutes يفضّل تركه null ليُقرأ من config
     * @param bool $dryRun لو true: يعرض ويعدّ فقط بدون حفظ
     */
    public function __construct(?int $graceMinutes = null, bool $dryRun = false)
    {
        $this->graceMinutes = $graceMinutes ?? (int) config('appointments.no_show_grace_minutes', 15);
        $this->dryRun       = $dryRun;

        $this->onQueue('default'); // غيّريه إذا تحبي صفّ آخر
    }

    public function handle(): void
    {
        $activeStatuses = (array) config('appointments.active_statuses', ['scheduled']);
        $skipIfRecord   = (bool) config('appointments.no_show_skip_if_has_record', true);

        $hasEndAt = Schema::hasColumn('appointments', 'end_at');

        // نقطة الفصل الزمنية: الآن (سنُطبّق نهاية الموعد + المهلة داخل الاستعلام SQL)
        $now = Carbon::now();

        $base = Appointment::query()
            ->whereIn('status', $activeStatuses)
            ->whereNull('deleted_at') // في حال soft deletes
            // شَرط انتهاء الوقت + مهلة السماح
            ->when($hasEndAt, function (Builder $q) {
                // end_at + grace < NOW()
                $q->whereRaw('TIMESTAMPADD(MINUTE, ?, end_at) < NOW()', [$this->graceMinutes]);
            }, function (Builder $q) {
                // (scheduled_at + duration_minutes) + grace < NOW()
                $q->whereRaw('TIMESTAMPADD(MINUTE, duration_minutes + ?, scheduled_at) < NOW()', [$this->graceMinutes]);
            });

        // استثناء المواعيد التي لها MedicalRecord (اختياري حسب الكونفق)
        if ($skipIfRecord) {
            $base->whereDoesntHave('medicalRecords'); // تأكدي أن العلاقة موجودة في موديل Appointment
            // لو ما عندك العلاقة، بدّل بالسطر التالي:
            // $base->whereNotExists(function($s){
            //     $s->select(DB::raw(1))
            //       ->from('medical_records')
            //       ->whereColumn('medical_records.appointment_id', 'appointments.id');
            // });
        }

        $total = 0;

        // نعالج على دفعات لتفادي استهلاك الموارد
        $base->orderBy('id')->chunkById(250, function ($chunk) use (&$total, $activeStatuses, $hasEndAt) {

            foreach ($chunk as $row) {
                DB::transaction(function () use (&$total, $row, $activeStatuses, $hasEndAt) {

                    // قفل وتحقق من الحالة لحظة التحديث (تفادي السباق)
                    /** @var Appointment $apt */
                    $apt = Appointment::whereKey($row->id)->lockForUpdate()->first();

                    if (! $apt) return;

                    // لو تغيّرت حالته بين الاستعلام والآن، تجاهل
                    if (! in_array($apt->status, $activeStatuses, true)) return;

                    // تحقق ثانوي من الزمن (تحسّبًا للاختلافات)
                    $endAt = $hasEndAt && $apt->end_at
                        ? Carbon::parse($apt->end_at)
                        : Carbon::parse($apt->scheduled_at)->copy()->addMinutes((int)($apt->duration_minutes ?: 30));

                    if (Carbon::now()->lt($endAt->copy()->addMinutes($this->graceMinutes))) {
                        return; // مازال في المهلة
                    }

                    // Dry-run: عدّ فقط
                    if ($this->dryRun) {
                        $total++;
                        return;
                    }

                    // التحويل إلى no_show
                    $apt->status         = 'no_show';
                    $apt->no_show_reason = $apt->no_show_reason ?: 'لم يحضر (تحويل تلقائي بعد انتهاء الوقت).';
                    // تتبّع اختياري إن وُجدت الأعمدة
                    if (Schema::hasColumn('appointments','handled_by')) $apt->handled_by = null; // سيستم
                    if (Schema::hasColumn('appointments','status_at'))  $apt->status_at  = now();

                    $apt->save();

                    // إطلاق Event لتحديث أي تذكيرات/واجهات تعتمد على الحالة
                    event(new AppointmentUpdated($apt));

                    $total++;
                });
            }

        });

        Log::info(sprintf(
            'No-Show Job: grace=%d dryRun=%s => converted=%d',
            $this->graceMinutes,
            $this->dryRun ? 'yes' : 'no',
            $total
        ));
    }
}
