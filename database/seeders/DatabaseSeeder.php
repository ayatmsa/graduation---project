<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1) صلاحيات
        $this->call([
            // PermissionTableSeeder::class,
            // RoleSeeder::class,
            // SpecialtiesSeeder::class,   
                    DoctorSeeder::class,
            PatientSeeder::class,
            ]);

        // 2) (اختياري) إنشاء أول مستخدم سوبر أدمن
        // if (! User::where('email', 'admin@clinic.test')->exists()) {
        //     $user = User::create([
        //         'username' => 'superadmin',
        //         'email'    => 'admin@clinic.test',
        //         'password' => Hash::make('password123'),
        //         'active'   => 1,
        //     ]);

        //     $user->assignRole('super_admin');
        // }
    }
}
