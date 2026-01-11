<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\DoctorDayOff;
use App\Models\DoctorWorkingHour;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DoctorSeeder extends Seeder
{
    public function run(): void
    {
        $doctorRole = Role::firstOrCreate(['name' => 'doctor', 'guard_name' => 'web']);

        $doctorsData = [
            [
                'full_name' => 'د. أحمد سالم',
                'username' => 'dr.ahmed',
                'email' => 'dr.ahmed@example.com',
                'phone' => '0910000001',
                'license_number' => 'D-001',
                'specialty_name' => 'طب الأسنان العام',
                'working_hours' => [
                    ['weekday'=>0,'start_time'=>'09:00:00','end_time'=>'13:00:00','active'=>1],
                    ['weekday'=>1,'start_time'=>'09:00:00','end_time'=>'13:00:00','active'=>1],
                    ['weekday'=>2,'start_time'=>'09:00:00','end_time'=>'13:00:00','active'=>1],
                    ['weekday'=>3,'start_time'=>'09:00:00','end_time'=>'13:00:00','active'=>1],
                    ['weekday'=>4,'start_time'=>'09:00:00','end_time'=>'13:00:00','active'=>1],
                ],
                'day_offs' => ['2025-11-20'],
            ],
            [
                'full_name' => 'د. سارة علي',
                'username' => 'dr.sarah',
                'email' => 'dr.sarah@example.com',
                'phone' => '0910000002',
                'license_number' => 'D-002',
                'specialty_name' => 'تقويم الأسنان',
                'working_hours' => [
                    ['weekday'=>0,'start_time'=>'15:00:00','end_time'=>'20:00:00','active'=>1],
                    ['weekday'=>1,'start_time'=>'15:00:00','end_time'=>'20:00:00','active'=>1],
                    ['weekday'=>2,'start_time'=>'15:00:00','end_time'=>'20:00:00','active'=>1],
                ],
                'day_offs' => ['2025-11-25'],
            ],
            [
                'full_name' => 'د. محمد خليفة',
                'username' => 'dr.mohamed',
                'email' => 'dr.mohamed@example.com',
                'phone' => '0910000003',
                'license_number' => 'D-003',
                'specialty_name' => 'جراحة الفم والوجه والفكين',
                'working_hours' => [
                    ['weekday'=>1,'start_time'=>'10:00:00','end_time'=>'16:00:00','active'=>1],
                    ['weekday'=>2,'start_time'=>'10:00:00','end_time'=>'16:00:00','active'=>1],
                    ['weekday'=>3,'start_time'=>'10:00:00','end_time'=>'16:00:00','active'=>1],
                    ['weekday'=>4,'start_time'=>'10:00:00','end_time'=>'16:00:00','active'=>1],
                ],
                'day_offs' => ['2025-11-22'],
            ],
        ];

        foreach ($doctorsData as $item) {
            $specialty = Specialty::where('name', $item['specialty_name'])->first();
            if (! $specialty) { $this->command->warn("Specialty not found: {$item['specialty_name']}"); continue; }

            $user = User::firstOrCreate(
                ['email' => $item['email']],
                ['username'=>$item['username'],'password'=>Hash::make('password123'),'active'=>1]
            );

            if (! $user->hasRole('doctor')) $user->assignRole($doctorRole);

            $doctor = Doctor::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'specialty_id'=>$specialty->id,
                    'full_name'=>$item['full_name'],
                    'license_number'=>$item['license_number'],
                    'phone'=>$item['phone'],
                    'notes'=>null,
                    'active'=>1,
                ]
            );

            foreach (($item['working_hours'] ?? []) as $wh) {
                DoctorWorkingHour::updateOrCreate(
                    ['doctor_id'=>$doctor->id,'weekday'=>$wh['weekday']],
                    ['start_time'=>$wh['start_time'],'end_time'=>$wh['end_time'],'active'=>$wh['active'] ?? 1]
                );
            }

            foreach (($item['day_offs'] ?? []) as $offDate) {
                DoctorDayOff::firstOrCreate(['doctor_id'=>$doctor->id,'off_date'=>$offDate]);
            }
        }
    }
}
