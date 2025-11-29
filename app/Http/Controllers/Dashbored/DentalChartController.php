<?php

namespace App\Http\Controllers\Dashbored;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\Service;
use App\Models\MedicalRecord;
use App\Models\DentalProcedure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RealRashid\SweetAlert\Facades\Alert;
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

    /** صفحة مخطط الأسنان لمريض معيّن */
   public function index($id)
{
    $patient   = Patient::findOrFail(decrypt($id));
    $services  = Service::where('active',1)->orderBy('name')->get();

    // أطباء مفعّلين للاختيار في المودال
    $doctors   = \App\Models\Doctor::where('active',1)
                    ->orderBy('full_name')
                    ->get(['id','full_name']);

    // هل اليوزر الحالي مربوط بدكتور؟
    $isDoctor  = auth()->user()->doctor?->id ? true : false;

    return view('dashboard.dental_chart.index', compact('patient','services','doctors','isDoctor'));
}


    /** API: ترجيع حالة الأسنان 1..32 */
    public function chartData($id)
    {
        $patient = Patient::findOrFail(decrypt($id));

        $procedures = DentalProcedure::with(['service:id,name','medicalRecord:id,patient_id'])
            ->whereHas('medicalRecord', fn($q)=>$q->where('patient_id', $patient->id))
            ->orderBy('created_at','desc')
            ->get();

        // الحالة الافتراضية لكل سن
        $teeth = [];
        foreach (range(1,32) as $n) {
            $teeth[(string)$n] = [
                'status'  => 'clear',
                'color'   => '#E5E7EB',
                'label'   => 'لا إجراء',
                'history' => [],
            ];
        }

        // تعبئة حالة كل سن وأرشيفه
        foreach ($procedures as $p) {
            $tooth = (string) $p->tooth_number;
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

        ActivityLogger::activity("API: جلب حالة الأسنان للمريض ID={$patient->id}");
        return response()->json(['success'=>true,'teeth'=>$teeth]);
    }

    /** API: إضافة إجراء لسن معيّن */
    public function storeProcedure(Request $request, $id)
    {
        $patient = Patient::findOrFail(decrypt($id));

        $this->validate($request, [
            'tooth_number'  => ['required','in:'.implode(',', range(1,32))],
            'tooth_surface' => ['nullable','string','max:20'],
            'service_id'    => ['nullable','exists:services,id'],
            'status'        => ['required','in:planned,in_progress,done,cancelled,needs_treatment'],
            'notes'         => ['nullable','string'],
            'appointment_id'=> ['nullable','exists:appointments,id'],
    'doctor_id'     => ['nullable','exists:doctors,id','not_in:0'],
        ], [
            'tooth_number.required' => 'اختاري رقم السن',
            'status.required'       => 'اختاري الحالة',
        ]);

        try {
            DB::transaction(function () use ($request, $patient) {
                $user     = Auth::user();
                $doctorId = $user->doctor?->id ?? $request->integer('doctor_id');

                // إنشاء سجل طبي سريع من نوع dental
                $record = MedicalRecord::create([
                    'patient_id'      => $patient->id,
                    'doctor_id'       => $doctorId,
                    'appointment_id'  => $request->integer('appointment_id') ?: null,
                    'record_type'     => 'dental',
                    'notes'           => $request->notes,
                    'created_by'      => $user->id,
                ]);

                DentalProcedure::create([
                    'medical_record_id' => $record->id,
                    'tooth_number'      => $request->tooth_number,
                    'tooth_surface'     => $request->tooth_surface ?: null,
                    'service_id'        => $request->service_id ?: null,
                    'status'            => $request->status,
                    'amount'            => null,
                    'discount'          => 0,
                    'total'             => null,
                    'notes'             => $request->notes,
                ]);
            });

            ActivityLogger::activity("إضافة إجراء سن للمريض ID={$patient->id}");
            return response()->json(['success'=>true]);

        } catch (\Exception $e) {
            ActivityLogger::activity("فشل إضافة إجراء سن للمريض ID={$patient->id}: ".$e->getMessage());
            return response()->json(['success'=>false,'message'=>$e->getMessage()], 422);
        }
    }

    /** API: حذف إجراء من تاريخ سن */
    public function destroyProcedure($procedureId)
    {
        try {
            DB::transaction(function () use ($procedureId) {
                $proc = DentalProcedure::findOrFail($procedureId);
                $proc->delete();
            });

            ActivityLogger::activity("حذف إجراء سن ID={$procedureId}");
            return response()->json(['success'=>true]);

        } catch (\Exception $e) {
            ActivityLogger::activity("فشل حذف إجراء سن ID={$procedureId}: ".$e->getMessage());
            return response()->json(['success'=>false,'message'=>$e->getMessage()], 422);
        }
    }

    /** خريطة الحالات → اللون + التسمية */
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
