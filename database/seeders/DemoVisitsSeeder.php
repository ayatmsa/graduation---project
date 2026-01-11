<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

use App\Models\Appointment;
use App\Models\Visit;
use App\Models\MedicalRecord;

class DemoVisitsSeeder extends Seeder
{
    public function run(): void
    {
        // نجيب مواعيد مكتملة وعندها medical record
        $appointments = Appointment::where('status', 'completed')
            ->whereHas('medicalRecords')
            ->limit(50)
            ->get();

        if ($appointments->isEmpty()) {
            $this->command->warn('⚠️ لا توجد مواعيد completed عندها MedicalRecords.');
            return;
        }

        DB::transaction(function () use ($appointments) {

            foreach ($appointments as $appointment) {

                // لو الزيارة موجودة نتخطّاها
                if (Visit::where('appointment_id', $appointment->id)->exists()) {
                    continue;
                }

                $visit = Visit::create([
                    'patient_id'     => $appointment->patient_id,
                    'doctor_id'      => $appointment->doctor_id,
                    'appointment_id' => $appointment->id,
                    'service_id'     => $appointment->service_id,

                    'visit_type'     => collect(['normal','followup','emergency'])->random(),
                    'priority'       => collect(['low','medium','high'])->random(),
                    'status'         => 'closed',

                    'started_at'     => $appointment->scheduled_at,
                    'ended_at'       => Carbon::parse($appointment->scheduled_at)
                                            ->addMinutes($appointment->duration_minutes ?? 30),

                    'notes'          => 'زيارة تجريبية ناتجة عن موعد مكتمل',
                    'created_by'     => 1,
                ]);

                // ربط الزيارة بالسجل الطبي
                MedicalRecord::where('appointment_id', $appointment->id)
                    ->whereNull('visit_id')
                    ->update([
                        'visit_id' => $visit->id
                    ]);
            }
        });

        $this->command->info('✅ DemoVisitsSeeder: Visits + MedicalRecords linked.');
    }
}
