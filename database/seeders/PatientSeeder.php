<?php

namespace Database\Seeders;

use App\Models\Patient;
use Illuminate\Database\Seeder;

class PatientSeeder extends Seeder
{
    public function run(): void
    {
        $patients = [
            [
                'full_name'          => 'أحمد محمد',
                'gender'             => 'male',
                'birth_date'         => '1990-05-10',
                'phone'              => '0921000001',
                'email'              => 'ahmed@example.com',
                'medical_history'    => 'ضغط خفيف، مراجعات سابقة لدى طبيب أسنان.',
                'current_medications'=> 'مسكنات بسيطة حسب الحاجة.',
                'allergies'          => 'لا يوجد.',
                'general_notes'      => 'يعاني من حساسية بسيطة في اللثة عند التنظيف.',
                'active'             => 1,
            ],
            [
                'full_name'          => 'فاطمة علي',
                'gender'             => 'female',
                'birth_date'         => '1995-09-22',
                'phone'              => '0921000002',
                'email'              => 'fatima@example.com',
                'medical_history'    => 'ارتداء تقويم منذ سنة.',
                'current_medications'=> null,
                'allergies'          => 'حساسية خفيفة من بعض أنواع المضادات الحيوية.',
                'general_notes'      => 'تراجع باستمرار لمتابعة وضع التقويم.',
                'active'             => 1,
            ],
            [
                'full_name'          => 'يوسف عبدالسلام',
                'gender'             => 'male',
                'birth_date'         => '1988-01-15',
                'phone'              => '0921000003',
                'email'              => 'yousef@example.com',
                'medical_history'    => 'لا توجد أمراض مزمنة معروفة.',
                'current_medications'=> null,
                'allergies'          => 'حساسية من البنسلين.',
                'general_notes'      => 'يجب التنبيه للطبيب قبل وصف أي مضاد حيوي.',
                'active'             => 1,
            ],
            [
                'full_name'          => 'مريم سالم',
                'gender'             => 'female',
                'birth_date'         => '2000-07-30',
                'phone'              => '0921000004',
                'email'              => 'mariam@example.com',
                'medical_history'    => null,
                'current_medications'=> null,
                'allergies'          => null,
                'general_notes'      => 'زيارة أولى للفحص العام.',
                'active'             => 1,
            ],
        ];

        foreach ($patients as $data) {
            Patient::updateOrCreate(
                [
                    'full_name' => $data['full_name'],
                    'phone'     => $data['phone'],
                ],
                $data
            );
        }
    }
}
