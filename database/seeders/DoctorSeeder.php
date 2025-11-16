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
        // نتأكد إن دور doctor موجود
        $doctorRole = Role::firstOrCreate(['name' => 'doctor']);

        /**
         * ملاحظة:
         * weekday في DoctorWorkingHour:
         * 0 = الأحد, 1 = الاثنين, 2 = الثلاثاء, 3 = الأربعاء, 4 = الخميس, 5 = الجمعة, 6 = السبت
         */

        $doctorsData = [
            [
                'full_name'      => 'د. أحمد سالم',
                'username'       => 'dr.ahmed',
                'email'          => 'dr.ahmed@example.com',
                'phone'          => '0910000001',
                'license_number' => 'D-001',
                'specialty_name' => 'طب الأسنان العام',

                // أوقات العمل
                'working_hours'  => [
                    // الأحد - الخميس من 09:00 إلى 13:00
                    ['weekday' => 0, 'start_time' => '09:00:00', 'end_time' => '13:00:00', 'active' => 1],
                    ['weekday' => 1, 'start_time' => '09:00:00', 'end_time' => '13:00:00', 'active' => 1],
                    ['weekday' => 2, 'start_time' => '09:00:00', 'end_time' => '13:00:00', 'active' => 1],
                    ['weekday' => 3, 'start_time' => '09:00:00', 'end_time' => '13:00:00', 'active' => 1],
                    ['weekday' => 4, 'start_time' => '09:00:00', 'end_time' => '13:00:00', 'active' => 1],
                ],

                // أيام الإجازة (اختياري)
                'day_offs' => [
                    // مثال: يوم 2025-11-20 إجازة
                    '2025-11-20',
                ],
            ],
            [
                'full_name'      => 'د. سارة علي',
                'username'       => 'dr.sarah',
                'email'          => 'dr.sarah@example.com',
                'phone'          => '0910000002',
                'license_number' => 'D-002',
                'specialty_name' => 'تقويم الأسنان',

                'working_hours'  => [
                    // الأحد - الثلاثاء مساءً
                    ['weekday' => 0, 'start_time' => '15:00:00', 'end_time' => '20:00:00', 'active' => 1],
                    ['weekday' => 1, 'start_time' => '15:00:00', 'end_time' => '20:00:00', 'active' => 1],
                    ['weekday' => 2, 'start_time' => '15:00:00', 'end_time' => '20:00:00', 'active' => 1],
                ],

                'day_offs' => [
                    // مثال: يوم 2025-11-25 إجازة
                    '2025-11-25',
                ],
            ],
            [
                'full_name'      => 'د. محمد خليفة',
                'username'       => 'dr.mohamed',
                'email'          => 'dr.mohamed@example.com',
                'phone'          => '0910000003',
                'license_number' => 'D-003',
                'specialty_name' => 'جراحة الفم والوجه والفكين',

                'working_hours'  => [
                    // الاثنين - الخميس من 10:00 إلى 16:00
                    ['weekday' => 1, 'start_time' => '10:00:00', 'end_time' => '16:00:00', 'active' => 1],
                    ['weekday' => 2, 'start_time' => '10:00:00', 'end_time' => '16:00:00', 'active' => 1],
                    ['weekday' => 3, 'start_time' => '10:00:00', 'end_time' => '16:00:00', 'active' => 1],
                    ['weekday' => 4, 'start_time' => '10:00:00', 'end_time' => '16:00:00', 'active' => 1],
                ],

                'day_offs' => [
                    '2025-11-22',
                ],
            ],
        ];

        foreach ($doctorsData as $item) {

            // 1) نجيب التخصص حسب الاسم
            $specialty = Specialty::where('name', $item['specialty_name'])->first();

            if (! $specialty) {
                $this->command->warn("Specialty not found: {$item['specialty_name']}");
                continue;
            }

            // 2) ننشئ / نجيب المستخدم
            $user = User::firstOrCreate(
                ['email' => $item['email']],   // شرط البحث
                [
                    'username' => $item['username'],
                    'password' => Hash::make('password123'), // غيّريها لو تبي
                    'active'   => 1,
                ]
            );

            // نضمن إنه عنده دور doctor
            if (! $user->hasRole($doctorRole->name)) {
                $user->assignRole($doctorRole);
            }

            // 3) ننشئ / نحدّث سجل الدكتور
            $doctor = Doctor::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'specialty_id'   => $specialty->id,
                    'full_name'      => $item['full_name'],
                    'license_number' => $item['license_number'],
                    'phone'          => $item['phone'],
                    'notes'          => null,
                    'active'         => 1,
                ]
            );

            // 4) أوقات العمل (DoctorWorkingHour)
            if (! empty($item['working_hours'])) {
                foreach ($item['working_hours'] as $wh) {
                    DoctorWorkingHour::updateOrCreate(
                        [
                            'doctor_id' => $doctor->id,
                            'weekday'   => $wh['weekday'],
                        ],
                        [
                            'start_time' => $wh['start_time'],
                            'end_time'   => $wh['end_time'],
                            'active'     => $wh['active'] ?? 1,
                        ]
                    );
                }
            }

            // 5) أيام الإجازة (DoctorDayOff)
            if (! empty($item['day_offs'])) {
                foreach ($item['day_offs'] as $offDate) {
                    DoctorDayOff::firstOrCreate([
                        'doctor_id' => $doctor->id,
                        'off_date'  => $offDate,
                    ]);
                }
            }
        }
    }
}
