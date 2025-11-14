<?php

namespace Database\Seeders;

use App\Models\Specialty;
use Illuminate\Database\Seeder;

class SpecialtiesSeeder extends Seeder
{
    public function run(): void
    {
        $specialties = [
            ['name' => 'طب الأسنان العام',        'description' => 'General Dentistry'],
            ['name' => 'تقويم الأسنان',          'description' => 'Orthodontics'],
            ['name' => 'جراحة الفم والوجه والفكين', 'description' => 'Oral & Maxillofacial Surgery'],
            ['name' => 'علاج العصب',             'description' => 'Endodontics'],
            ['name' => 'طب أسنان الأطفال',       'description' => 'Pediatric Dentistry'],
            ['name' => 'اللثة وزراعة الأسنان',    'description' => 'Periodontics & Implants'],
            ['name' => 'تجميل الأسنان',           'description' => 'Cosmetic Dentistry'],
            ['name' => 'تركيبات الأسنان',        'description' => 'Prosthodontics'],
            ['name' => 'أشعة الأسنان',           'description' => 'Dental Radiology'],
            ['name' => 'تنظيف وتبييض الأسنان',    'description' => 'Cleaning & Whitening'],
        ];

        foreach ($specialties as $spec) {
            Specialty::create([
                'name'        => $spec['name'],
                'description' => $spec['description'],
                'active'      => 1,
            ]);
        }
    }
}
