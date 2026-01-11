<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Service;
use App\Models\Appointment;
use App\Models\MedicalRecord;
use App\Models\DoctorWorkingHour;
use App\Models\DoctorDayOff;

class DemoAppointmentsSeeder extends Seeder
{
    public function run(): void
    {
        $doctors  = Doctor::where('active', 1)->get();
        $patients = Patient::where('active', 1)->get();
        $services = Service::where('active', 1)->get();

        if ($doctors->isEmpty() || $patients->isEmpty() || $services->isEmpty()) {
            $this->command->error('❌ لازم Doctors / Patients / Services قبل DemoAppointmentsSeeder');
            return;
        }

        $recordsToCreate = 50;
        $created = 0;

        DB::transaction(function () use ($doctors, $patients, $services, $recordsToCreate, &$created) {

            while ($created < $recordsToCreate) {

                $doctor  = $doctors->random();
                $patient = $patients->random();
                $service = $services->random();

                $day  = Carbon::today()->addDays(rand(-20, 10));
                $date = $day->toDateString();

                if (DoctorDayOff::where('doctor_id', $doctor->id)->where('off_date', $date)->exists()) {
                    continue;
                }

                $wh = DoctorWorkingHour::where('doctor_id', $doctor->id)
                    ->where('weekday', $day->dayOfWeek)
                    ->where('active', 1)
                    ->first();

                if (! $wh) continue;

                $duration = (int)($service->default_duration_minutes ?? 30);

                $start = Carbon::parse("$date {$wh->start_time}");
                $end   = Carbon::parse("$date {$wh->end_time}")->subMinutes($duration);
                if ($start->gte($end)) continue;

                $minutes = rand(0, $start->diffInMinutes($end));
                $scheduledAt = $start->copy()->addMinutes($minutes);
                $scheduledAt->minute = (int)(floor($scheduledAt->minute / 10) * 10);
                $scheduledAt->second = 0;

                $conflict = Appointment::overlap(
                    $doctor->id,
                    $date,
                    $scheduledAt->format('H:i'),
                    $scheduledAt->copy()->addMinutes($duration)->format('H:i')
                )->exists();

                if ($conflict) continue;

                $status = $this->randomStatus($day);

                $appointment = Appointment::create([
                    'doctor_id'        => $doctor->id,
                    'patient_id'       => $patient->id,
                    'service_id'       => $service->id,
                    'scheduled_at'     => $scheduledAt,
                    'duration_minutes' => $duration,
                    'status'           => $status,
                    'notes'            => rand(0, 1) ? 'موعد تجريبي' : null,
                    'created_by'       => 1,
                ]);

                if ($status === 'cancelled') {
                    $appointment->update([
                        'cancel_reason' => 'إلغاء تجريبي',
                        'cancelled_by'  => 1,
                    ]);
                }

                if ($status === 'no_show') {
                    $appointment->update([
                        'no_show_reason' => 'لم يحضر (تجريبي)',
                    ]);
                }

                if ($status === 'completed') {
                    MedicalRecord::create([
                        'patient_id'      => $patient->id,
                        'doctor_id'       => $doctor->id,
                        'appointment_id'  => $appointment->id,
                        'visit_id'        => null, // visits later
                        'record_type'     => 'dental',
                        'chief_complaint' => 'ألم أو فحص روتيني',
                        'diagnosis'       => 'تشخيص تجريبي',
                        'treatment_plan'  => 'خطة علاج تجريبية',
                        'notes'           => 'ملاحظات طبية تجريبية',
                        'next_visit_date' => rand(0, 1) ? $scheduledAt->copy()->addDays(rand(7, 30))->toDateString() : null,
                        'created_by'      => 1,
                    ]);
                }

                $created++;
            }
        });

        $this->command->info("✅ DemoAppointmentsSeeder: Created {$created} appointments.");
    }

    private function randomStatus(Carbon $day): string
    {
        if ($day->lt(Carbon::today())) {
            return collect(['completed','completed','scheduled','cancelled','no_show'])->random();
        }
        return collect(['scheduled','scheduled','cancelled'])->random();
    }
}
