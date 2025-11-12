<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Specialty;

class SpecialtiesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $specialties = [
            [
                'name'        => 'زراعة الأسنان',
                'description' => 'متخصص في زراعة الأسنان والتعويضات الثابتة والمتحركة.',
                'active'      => true,
            ],
            [
                'name'        => 'تقويم الأسنان',
                'description' => 'علاج مشاكل إطباق الأسنان والفكين باستخدام التقويم المعدني أو الشفاف.',
                'active'      => true,
            ],
            [
                'name'        => 'علاج جذور الأسنان',
                'description' => 'علاج التهابات العصب وتنظيف قنوات الجذور وحشوها.',
                'active'      => true,
            ],
            [
                'name'        => 'طب أسنان الأطفال',
                'description' => 'رعاية أسنان الأطفال والوقاية من التسوس ومتابعة النمو.',
                'active'      => true,
            ],
            [
                'name'        => 'طب الفم واللثة',
                'description' => 'تشخيص وعلاج أمراض اللثة والفم والتهابات الأنسجة الداعمة للأسنان.',
                'active'      => true,
            ],
            [
                'name'        => 'تجميل الأسنان',
                'description' => 'تبييض الأسنان، الفينير، وعدة إجراءات لتحسين المظهر الجمالي.',
                'active'      => true,
            ],
            [
                'name'        => 'جراحة الفم والفكين',
                'description' => 'إجراء العمليات الجراحية في الفم والوجه والفكين مثل خلع الأسنان المطمورة.',
                'active'      => true,
            ],
        ];

        foreach ($specialties as $item) {
            Specialty::updateOrCreate(
                ['name' => $item['name']],
                [
                    'description' => $item['description'],
                    'active'      => $item['active'],
                ]
            );
        }
    }
}
