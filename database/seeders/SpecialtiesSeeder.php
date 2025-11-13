<?php

namespace Database\Seeders;

use App\Models\Specialty;
use Illuminate\Database\Seeder;

class SpecialtiesSeeder extends Seeder
{
    public function run(): void
    {
        $specialties = [
            // Dental categories
            ['name' => 'طب الأسنان العام', 'description' => 'General Dentistry'],
            ['name' => 'تقويم الأسنان', 'description' => 'Orthodontics'],
            ['name' => 'جراحة الفم والوجه والفكين', 'description' => 'Oral & Maxillofacial Surgery'],
            ['name' => 'علاج العصب', 'description' => 'Endodontics'],
            ['name' => 'طب أسنان الأطفال', 'description' => 'Pediatric Dentistry'],
            ['name' => 'اللثة وزراعة الأسنان', 'description' => 'Periodontics & Implants'],
            ['name' => 'تجميل الأسنان', 'description' => 'Cosmetic Dentistry'],
            ['name' => 'تركيبات الأسنان', 'description' => 'Prosthodontics'],
            ['name' => 'أشعة الأسنان', 'description' => 'Dental Radiology'],
            ['name' => 'تنظيف وتبييض الأسنان', 'description' => 'Cleaning & Whitening'],

            // General medicine (future modules)
            ['name' => 'الطب العام', 'description' => 'General Medicine'],
            ['name' => 'طب الأطفال', 'description' => 'Pediatrics'],
            ['name' => 'النساء والولادة', 'description' => 'Gynecology & Obstetrics'],
            ['name' => 'العيون', 'description' => 'Ophthalmology'],
            ['name' => 'الجلدية', 'description' => 'Dermatology'],
            ['name' => 'أمراض القلب', 'description' => 'Cardiology'],
            ['name' => 'الباطنية', 'description' => 'Internal Medicine'],
            ['name' => 'الأنف والأذن والحنجرة', 'description' => 'ENT'],
            ['name' => 'العظام', 'description' => 'Orthopedics'],
            ['name' => 'الأعصاب', 'description' => 'Neurology'],
            ['name' => 'الجهاز الهضمي', 'description' => 'Gastroenterology'],
            ['name' => 'المسالك البولية', 'description' => 'Urology'],
            ['name' => 'الغدد الصماء', 'description' => 'Endocrinology'],
            ['name' => 'التخدير', 'description' => 'Anesthesiology'],
            ['name' => 'أمراض الدم', 'description' => 'Hematology'],
            ['name' => 'الصحة النفسية', 'description' => 'Psychiatry'],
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
