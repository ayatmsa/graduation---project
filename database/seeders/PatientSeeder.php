<?php

namespace Database\Seeders;

use App\Models\Patient;
use Illuminate\Database\Seeder;

class PatientSeeder extends Seeder
{
    public function run(): void
    {
        $patients = [
            ['full_name'=>'أحمد محمد','gender'=>'male','birth_date'=>'1990-05-10','phone'=>'0921000001','email'=>'ahmed@example.com',
             'medical_history'=>'ضغط خفيف.','current_medications'=>'مسكنات حسب الحاجة.','allergies'=>'لا يوجد.','general_notes'=>'حساسية بسيطة.','active'=>1],
            ['full_name'=>'فاطمة علي','gender'=>'female','birth_date'=>'1995-09-22','phone'=>'0921000002','email'=>'fatima@example.com',
             'medical_history'=>'تقويم منذ سنة.','current_medications'=>null,'allergies'=>'حساسية من مضاد.','general_notes'=>'متابعة التقويم.','active'=>1],
            ['full_name'=>'يوسف عبدالسلام','gender'=>'male','birth_date'=>'1988-01-15','phone'=>'0921000003','email'=>'yousef@example.com',
             'medical_history'=>'لا توجد أمراض مزمنة.','current_medications'=>null,'allergies'=>'حساسية من البنسلين.','general_notes'=>'تنبيه قبل وصف مضاد.','active'=>1],
            ['full_name'=>'مريم سالم','gender'=>'female','birth_date'=>'2000-07-30','phone'=>'0921000004','email'=>'mariam@example.com',
             'medical_history'=>null,'current_medications'=>null,'allergies'=>null,'general_notes'=>'زيارة أولى.','active'=>1],
        ];

        foreach ($patients as $data) {
            Patient::updateOrCreate(['phone' => $data['phone']], $data);
        }
    }
}
