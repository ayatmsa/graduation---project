<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Service;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        // تقدر تمسحي الجدول قبل (اختياري لو بيانات تجريبية فقط)
        // DB::table('services')->truncate();

        $services = [
            [
                'name'                     => 'تنظيف أسنان',
                'category'                 => 'تنظيف',
                'default_duration_minutes' => 30,
                'default_price'            => 120.00,
                'description'              => 'تنظيف أسنان شامل مع تلميع وإزالة الجير.',
                'active'                   => 1,
            ],
            [
                'name'                     => 'حشوة سن أمامي',
                'category'                 => 'حشوات',
                'default_duration_minutes' => 45,
                'default_price'            => 180.00,
                'description'              => 'حشوة تجميلية للسن الأمامي بنفس لون السن.',
                'active'                   => 1,
            ],
            [
                'name'                     => 'حشوة ضرس خلفي',
                'category'                 => 'حشوات',
                'default_duration_minutes' => 45,
                'default_price'            => 150.00,
                'description'              => 'حشوة للضروس الخلفية مع ضبط الإطباق.',
                'active'                   => 1,
            ],
            [
                'name'                     => 'خلع سن بسيط',
                'category'                 => 'جراحة بسيطة',
                'default_duration_minutes' => 30,
                'default_price'            => 100.00,
                'description'              => 'خلع سن بدون جراحة مع تخدير موضعي.',
                'active'                   => 1,
            ],
            [
                'name'                     => 'خلع ضرس عقل جراحي',
                'category'                 => 'جراحة',
                'default_duration_minutes' => 60,
                'default_price'            => 350.00,
                'description'              => 'خلع ضرس عقل مطمور/نص مطمور بطريقة جراحية.',
                'active'                   => 1,
            ],
            [
                'name'                     => 'تبييض أسنان',
                'category'                 => 'تجميل',
                'default_duration_minutes' => 60,
                'default_price'            => 400.00,
                'description'              => 'جلسة تبييض أسنان في العيادة مع حماية اللثة.',
                'active'                   => 1,
            ],
            [
                'name'                     => 'تقويم أسنان – متابعة شهرية',
                'category'                 => 'تقويم',
                'default_duration_minutes' => 20,
                'default_price'            => 80.00,
                'description'              => 'زيارة متابعة دورية لمريض التقويم.',
                'active'                   => 1,
            ],
            [
                'name'                     => 'علاج عصب (قناة جذر)',
                'category'                 => 'علاج عصب',
                'default_duration_minutes' => 90,
                'default_price'            => 500.00,
                'description'              => 'تنظيف وحشو قنوات الجذر للسن/الضرس.',
                'active'                   => 1,
            ],
            [
                'name'                     => 'تركيب تاج (كراون)',
                'category'                 => 'تركيبات',
                'default_duration_minutes' => 45,
                'default_price'            => 600.00,
                'description'              => 'تحضير السن وأخذ طبعة لتركيب تاج تجميلي.',
                'active'                   => 1,
            ],
            [
                'name'                     => 'متابعة دورية',
                'category'                 => 'زيارة متابعة',
                'default_duration_minutes' => 20,
                'default_price'            => 0.00,
                'description'              => 'زيارة متابعة سريعة لفحص الحالة بدون علاج كبير.',
                'active'                   => 1,
            ],
        ];

        foreach ($services as $service) {
            Service::updateOrCreate(
                ['name' => $service['name']],  // عشان ما يكررش لو شغّلت seeder أكثر من مرة
                $service
            );
        }
    }
}
