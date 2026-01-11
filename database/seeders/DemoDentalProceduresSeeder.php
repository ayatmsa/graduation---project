<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

use App\Models\MedicalRecord;
use App\Models\DentalProcedure;
use App\Models\Service;

class DemoDentalProceduresSeeder extends Seeder
{
    public function run(): void
    {
        $records  = MedicalRecord::whereNotNull('visit_id')->limit(50)->get();
        $services = Service::where('active', 1)->get();

        if ($records->isEmpty() || $services->isEmpty()) {
            $this->command->warn('⚠️ لا توجد MedicalRecords أو Services.');
            return;
        }

        DB::transaction(function () use ($records, $services) {

            foreach ($records as $record) {

                $proceduresCount = rand(1, 3);

                for ($i = 0; $i < $proceduresCount; $i++) {

                    $service  = $services->random();
                    $amount   = $service->default_price ?? rand(100, 500);
                    $discount = rand(0, 1) ? rand(0, 50) : 0;

                    DentalProcedure::create([
                        'medical_record_id' => $record->id,
                        'tooth_number'      => rand(11, 48),      // أرقام الأسنان
                        'tooth_surface'     => collect(['O','M','D','B','L'])->random(),
                        'service_id'        => $service->id,
                        'status'            => collect(['planned','done'])->random(),
                        'amount'            => $amount,
                        'discount'          => $discount,
                        'total'             => max($amount - $discount, 0),
                        'notes'             => 'إجراء تجريبي للأسنان',
                    ]);
                }
            }
        });

        $this->command->info('✅ DemoDentalProceduresSeeder: Dental procedures created.');
    }
}
