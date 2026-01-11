<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Service;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            ['name'=>'تنظيف أسنان','category'=>'تنظيف','default_duration_minutes'=>30,'default_price'=>120.00,'description'=>'تنظيف شامل مع تلميع.','active'=>1],
            ['name'=>'تنظيف عميق تحت اللثة','category'=>'تنظيف','default_duration_minutes'=>45,'default_price'=>200.00,'description'=>'تنظيف عميق لعلاج اللثة.','active'=>1],
            ['name'=>'حشوة سن أمامي','category'=>'حشوات','default_duration_minutes'=>45,'default_price'=>180.00,'description'=>'حشوة تجميلية.','active'=>1],
            ['name'=>'حشوة ضرس خلفي','category'=>'حشوات','default_duration_minutes'=>45,'default_price'=>150.00,'description'=>'حشوة للضروس.','active'=>1],
            ['name'=>'علاج عصب (قناة جذر)','category'=>'علاج عصب','default_duration_minutes'=>90,'default_price'=>500.00,'description'=>'تنظيف وحشو القنوات.','active'=>1],
            ['name'=>'خلع سن بسيط','category'=>'جراحة بسيطة','default_duration_minutes'=>30,'default_price'=>100.00,'description'=>'خلع مع تخدير موضعي.','active'=>1],
            ['name'=>'خلع ضرس عقل جراحي','category'=>'جراحة','default_duration_minutes'=>60,'default_price'=>350.00,'description'=>'خلع جراحي لضرس العقل.','active'=>1],
            ['name'=>'تبييض أسنان','category'=>'تجميل','default_duration_minutes'=>60,'default_price'=>400.00,'description'=>'جلسة تبييض بالعيادة.','active'=>1],
            ['name'=>'تقويم – متابعة شهرية','category'=>'تقويم','default_duration_minutes'=>20,'default_price'=>80.00,'description'=>'متابعة تقويم.','active'=>1],
            ['name'=>'تركيب تاج (كراون)','category'=>'تركيبات','default_duration_minutes'=>45,'default_price'=>600.00,'description'=>'تحضير السن وأخذ طبعة.','active'=>1],
            ['name'=>'متابعة دورية','category'=>'زيارة متابعة','default_duration_minutes'=>20,'default_price'=>0.00,'description'=>'زيارة متابعة بسيطة.','active'=>1],
        ];

        foreach ($services as $service) {
            Service::updateOrCreate(['name' => $service['name']], $service);
        }
    }
}
