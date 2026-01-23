<?php

namespace App\Http\Controllers\Dashbored;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\Service;
use App\Models\MedicalRecord;
use App\Models\DentalProcedure;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use jeremykenedy\LaravelLogger\App\Http\Traits\ActivityLogger;

class DentalChartController extends Controller
{
    use ActivityLogger;

    public function __construct()
    {
        $this->middleware('permission:medical-record-list',   ['only' => ['index','chartData']]);
        $this->middleware('permission:medical-record-create', ['only' => ['storeProcedure']]);
        $this->middleware('permission:medical-record-delete', ['only' => ['destroyProcedure']]);
    }

    /** صفحة المخطط */
   public function index($id, Request $request)
{
    $patient  = Patient::findOrFail(decrypt($id));

    // للقائمة (Blade foreach)
    $services = Service::where('active', 1)
        ->orderBy('name')
        ->get();

    // ✅ JSON للـ Alpine (سعر الخدمة)
    $servicesJson = $services->map(function ($s) {
        return [
            'id'    => $s->id,
            'name'  => $s->name,
            'price' => (string) ($s->default_price ?? '0.00'),
        ];
    })->values();

    $doctors  = \App\Models\Doctor::where('active', 1)
        ->orderBy('full_name')
        ->get(['id','full_name']);

    $isDoctor = auth()->user()->doctor?->id ? true : false;

    $visits = Visit::where('patient_id', $patient->id)
        ->latest()
        ->get(['id','patient_id','created_at']);

    $visitId = $request->integer('visit_id') ?: null;

    return view('dashboard.dental_chart.index', compact(
        'patient','services','servicesJson','doctors','isDoctor','visits','visitId'
    ));
}


    /** API: جلب بيانات الأسنان (يدعم visit_id) */
    public function chartData($id, Request $request)
    {
        $patient = Patient::findOrFail(decrypt($id));
        $visitId = $request->integer('visit_id');

        $procedures = DentalProcedure::with(['service:id,name','medicalRecord:id,patient_id,visit_id'])
            ->whereHas('medicalRecord', function ($q) use ($patient, $visitId) {
                $q->where('patient_id', $patient->id);
                if ($visitId) $q->where('visit_id', $visitId);
            })
            ->orderBy('created_at', 'desc')
            ->get();

        $teeth = [];
        foreach (range(1, 32) as $n) {
            $teeth[(string)$n] = [
                'status'  => 'clear',
                'color'   => '#E5E7EB',
                'label'   => 'لا إجراء',
                'history' => [],
            ];
        }

        foreach ($procedures as $p) {
            $tooth = (string)$p->tooth_number;
            if (!isset($teeth[$tooth])) continue;

            $map = $this->statusMap($p->status ?? 'done');

            if ($teeth[$tooth]['status'] === 'clear') {
                $teeth[$tooth]['status'] = $p->status ?? 'done';
                $teeth[$tooth]['color']  = $map['color'];
                $teeth[$tooth]['label']  = $map['label'];
            }

            $teeth[$tooth]['history'][] = [
                'id'         => $p->id,
                'service'    => $p->service?->name,
                'surface'    => $p->tooth_surface,
                'status'     => $p->status,
                'amount'     => $p->amount,
                'notes'      => $p->notes,
                'created_at' => $p->created_at->toDateTimeString(),
            ];
        }

        ActivityLogger::activity("API: DentalChart patient={$patient->id}".($visitId ? " visit_id={$visitId}" : ''));
        return response()->json(['success' => true, 'teeth' => $teeth]);
    }

    /** API: إضافة إجراء سن */
    public function storeProcedure(Request $request, $id)
    {
        $patient = Patient::findOrFail(decrypt($id));

        $validated = $request->validate([
            'tooth_number'  => ['required','in:'.implode(',', range(1,32))],
            'tooth_surface' => ['nullable','string','max:20'],
            'service_id'    => ['nullable','exists:services,id'],
            'status'        => ['required','in:planned,in_progress,done,cancelled,needs_treatment'],
            'notes'         => ['nullable','string'],
            'appointment_id'=> ['nullable','exists:appointments,id'],
            'doctor_id'     => ['nullable','exists:doctors,id','not_in:0'],
            'visit_id'      => ['nullable','exists:visits,id'],
        ]);

        try {
            DB::transaction(function () use ($validated, $patient) {
                $user     = Auth::user();
                $doctorId = $user->doctor?->id ?? ($validated['doctor_id'] ?? null);

                $visitId = $validated['visit_id'] ?? null;
                if ($visitId) {
                    $visit = Visit::findOrFail($visitId);
                    if ($visit->patient_id !== $patient->id) abort(422, 'الزيارة لا تخص هذا المريض.');
                }

                $record = MedicalRecord::create([
                    'patient_id'      => $patient->id,
                    'doctor_id'       => $doctorId,
                    'appointment_id'  => $validated['appointment_id'] ?? null,
                    'visit_id'        => $visitId,
                    'record_type'     => 'dental',
                    'notes'           => $validated['notes'] ?? null,
                    'created_by'      => $user->id,
                ]);

                DentalProcedure::create([
                    'medical_record_id' => $record->id,
                    'tooth_number'      => $validated['tooth_number'],
                    'tooth_surface'     => $validated['tooth_surface'] ?? null,
                    'service_id'        => $validated['service_id'] ?? null,
                    'status'            => $validated['status'],
                    'amount'            => null,
                    'discount'          => 0,
                    'total'             => null,
                    'notes'             => $validated['notes'] ?? null,
                ]);
            });

            ActivityLogger::activity("DentalProcedure created patient={$patient->id} visit_id=".($validated['visit_id'] ?? 'null'));
            return response()->json(['success' => true]);

        } catch (\Throwable $e) {
            report($e);
            ActivityLogger::activity("DentalProcedure failed patient={$patient->id}: ".$e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /** API: حذف إجراء */
    public function destroyProcedure($procedureId)
    {
        try {
            DB::transaction(function () use ($procedureId) {
                $proc = DentalProcedure::findOrFail($procedureId);
                $proc->delete();
            });

            ActivityLogger::activity("DentalProcedure deleted id={$procedureId}");
            return response()->json(['success' => true]);

        } catch (\Throwable $e) {
            report($e);
            ActivityLogger::activity("DentalProcedure delete failed id={$procedureId}: ".$e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    private function statusMap(string $status): array
    {
        return match ($status) {
            'done'             => ['color'=>'#10B981', 'label'=>'منجز/نظيف 🟢'],
            'planned'          => ['color'=>'#3B82F6', 'label'=>'حشوة/خطة 🔵'],
            'in_progress'      => ['color'=>'#F59E0B', 'label'=>'قيد العلاج 🟡'],
            'needs_treatment'  => ['color'=>'#EF4444', 'label'=>'يحتاج علاج 🔴'],
            'cancelled'        => ['color'=>'#9CA3AF', 'label'=>'ملغي ⚪'],
            default            => ['color'=>'#E5E7EB', 'label'=>'لا إجراء'],
        };
    }
}
