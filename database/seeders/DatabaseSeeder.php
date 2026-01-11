<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ===== System Seeds (دائمًا) =====
        $this->call([
            PermissionTableSeeder::class,
            RoleSeeder::class,

            SpecialtiesSeeder::class,
            ServiceSeeder::class,
            DoctorSeeder::class,
            PatientSeeder::class,
        ]);

        // Super Admin (مرة وحدة)
        if (! User::where('email', 'admin@clinic.test')->exists()) {
            $user = User::create([
                'username' => 'superadmin',
                'email'    => 'admin@clinic.test',
                'password' => Hash::make('password123'),
                'active'   => 1,
            ]);
            $user->assignRole('super_admin');
        }

        // ===== Demo Seeds (Local/Testing فقط) =====
        if (app()->environment(['local','testing'])) {
            $this->call([
        DemoAppointmentsSeeder::class,
        DemoVisitsSeeder::class,
        DemoDentalProceduresSeeder::class,            ]);
        }
    }
}
