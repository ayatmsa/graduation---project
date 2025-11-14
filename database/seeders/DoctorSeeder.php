<?php

namespace Database\Seeders;

use App\Models\Doctor;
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

        // لو حابة تغيري البيانات / الإيميلات عدلي هنا
        $doctorsData = [
            [
                'full_name'     => 'د. أحمد سالم',
                'username'      => 'dr.ahmed',
                'email'         => 'dr.ahmed@example.com',
                'phone'         => '0910000001',
                'license_number'=> 'D-001',
                'specialty_name'=> 'طب الأسنان العام',
            ],
            [
                'full_name'     => 'د. سارة علي',
                'username'      => 'dr.sarah',
                'email'         => 'dr.sarah@example.com',
                'phone'         => '0910000002',
                'license_number'=> 'D-002',
                'specialty_name'=> 'تقويم الأسنان',
            ],
            [
                'full_name'     => 'د. محمد خليفة',
                'username'      => 'dr.mohamed',
                'email'         => 'dr.mohamed@example.com',
                'phone'         => '0910000003',
                'license_number'=> 'D-003',
                'specialty_name'=> 'جراحة الفم والوجه والفكين',
            ],
        ];

        foreach ($doctorsData as $item) {

            // 1) نجيب التخصص حسب الاسم (موجود في SpecialtySeeder)
            $specialty = Specialty::where('name', $item['specialty_name'])->first();

            if (! $specialty) {
                // لو مش لاقي التخصص، نطنش هذا الدكتور ونكمل
                $this->command->warn("Specialty not found: {$item['specialty_name']}");
                continue;
            }

            // 2) ننشئ / نجيب المستخدم (User) المرتبط بالدكتور
            $user = User::firstOrCreate(
                ['email' => $item['email']],   // شرط البحث
                [
                    'username' => $item['username'],
                    'password' => Hash::make('password123'), // غيريه لو تبي
                    'active'   => 1,
                ]
            );

            // نضمن إنه عنده دور doctor
            if (! $user->hasRole($doctorRole->name)) {
                $user->assignRole($doctorRole);
            }

            // 3) ننشئ / نحدّث سجل الدكتور في جدول doctors
            Doctor::firstOrCreate(
                ['user_id' => $user->id],      // شرط عدم التكرار
                [
                    'specialty_id'   => $specialty->id,
                    'full_name'      => $item['full_name'],
                    'license_number' => $item['license_number'],
                    'phone'          => $item['phone'],
                    'notes'          => null,
                    'active'         => 1,
                ]
            );
        }
    }
}
