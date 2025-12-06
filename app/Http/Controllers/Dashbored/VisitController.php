<?php // app/Http/Controllers/Dashbored/VisitController.php
namespace App\Http\Controllers\Dashbored;

use App\Http\Controllers\Controller;
use App\Models\{Visit, Patient, Doctor, Appointment, MedicalRecord};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Auth};
use Throwable;

class VisitController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:visit-list',   ['only' => ['index','show']]);
        $this->middleware('permission:visit-create', ['only' => ['startFromAppointment','storeWalkIn']]);
        $this->middleware('permission:visit-close',  ['only' => ['close']]);
    }

    /** قائمة الزيارات */
    public function index(Request $request)
    {
        $user = Auth::user();

        // نجيب doctor_id للمستخدم لو كان دكتور
        $doctorId = null;
        if ($user->hasRole('doctor')) {
            // الأولوية لعمود users.doctor_id إن وُجد
            $doctorId = $user->doctor_id ?? null;

            // لو مافيش، نجرب الربط doctors.user_id
            if (!$doctorId) {
                $doctorId = Doctor::where('user_id', $user->id)->value('id');
            }
        }

        $visits = Visit::with(['patient','doctor','appointment'])
            // دكتور: زياراته فقط
            ->when($doctorId, fn($q) => $q->where('doctor_id', $doctorId))

            // فلتر الحالة
            ->when(
                $request->filled('status') && in_array($request->status, ['open','closed','cancelled'], true),
                fn($q)   => $q->where('status', $request->status)
            )

            // بحث باسم المريض
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = trim($request->q);
                $q->whereHas('patient', fn($qq) => $qq->where('full_name', 'like', "%{$term}%"));
            })

            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        // علشان الـ Blade يعرف إذا العرض مُقيّد لطبيب
        $isDoctorScoped = (bool) $doctorId;

        return view('dashboard.visits.index', compact('visits', 'isDoctorScoped'));
    }

    /** عرض زيارة */
    public function show($id)
    {
        $visit = Visit::with([
            'patient','doctor','appointment',
            'medicalRecords' => function($q){ $q->latest(); }
        ])->findOrFail($id);

        return view('dashboard.visits.show', compact('visit'));
    }

    /** بدء زيارة من موعد موجود */
    public function startFromAppointment(Request $request, $appointmentId)
    {
        try {
            $visit = DB::transaction(function () use ($request, $appointmentId) {
                $appointment = Appointment::with(['patient','doctor'])->findOrFail($appointmentId);

                // لو فيه زيارة مفتوحة لنفس الموعد رجّعها
                $existing = Visit::where('appointment_id',$appointment->id)->where('status','open')->first();
                if ($existing) return $existing;

                return Visit::create([
                    'patient_id'    => $appointment->patient_id,
                    'doctor_id'     => $appointment->doctor_id,
                    'appointment_id'=> $appointment->id,
                    'status'        => 'open',
                    'started_at'    => now(),
                    'notes'         => $request->input('notes'),
                    'created_by'    => Auth::id(),
                ]);
            });

            return redirect()->route('visits.show', $visit->id)
                ->with('success','تم بدء الزيارة بنجاح.');
        } catch (Throwable $e) {
            report($e);
            return back()->with('error','فشل بدء الزيارة: '.$e->getMessage());
        }
    }

 

public function storeWalkIn(Request $request)
{
    $data = $request->validate([
        'patient_id'         => ['required','exists:patients,id'],
        'doctor_id'          => ['required','exists:doctors,id'],
        'service_id'         => ['nullable','exists:services,id'],
        'visit_type'         => ['required','in:normal,followup,emergency'],
        'priority'           => ['required','in:low,medium,high'],
        'notes'              => ['nullable','string'],
        'auto_create_record' => ['required','in:0,1'],
    ]);

    try {

        $visit = DB::transaction(function () use ($data) {

            $visit = Visit::create([
                'patient_id' => $data['patient_id'],
                'doctor_id'  => $data['doctor_id'],
                'service_id' => $data['service_id'] ?? null,
                'visit_type' => $data['visit_type'],
                'priority'   => $data['priority'],
                'status'     => 'open',
                'started_at' => now(),
                'notes'      => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            // إنشــــاء سجل طبي تلقائي
            if ($data['auto_create_record'] == "1") {
                MedicalRecord::create([
                    'patient_id'    => $data['patient_id'],
                    'doctor_id'     => $data['doctor_id'],
                    'appointment_id'=> null,
                    'record_type'   => 'dental',
                    'chief_complaint' => $data['notes'] ?? null,
                    'diagnosis'       => null,
                    'treatment_plan'  => null,
                    'notes'           => "سجل طبي منشأ تلقائياً مع زيارة طارئة",
                    'created_by'      => Auth::id(),
                ]);
            }

            return $visit;
        });

        return redirect()->route('visits.show', $visit->id)
            ->with('success','تم إنشاء الزيارة بنجاح.');

    } catch (\Throwable $e) {
        report($e);
        return back()->with('error','فشل إنشاء الزيارة: '.$e->getMessage());
    }
}



    /** إقفال الزيارة */
    public function close(Request $request, $id)
    {
        $request->validate([
            'notes' => ['nullable','string'],
        ]);

        try {
            DB::transaction(function () use ($request, $id) {
                $visit = Visit::where('id',$id)->where('status','open')->firstOrFail();
                $visit->update([
                    'status'     => 'closed',
                    'ended_at'   => now(),
                    'updated_by' => Auth::id(),
                    'notes'      => $request->input('notes', $visit->notes),
                ]);
            });

            return back()->with('success','تم إقفال الزيارة.');
        } catch (Throwable $e) {
            report($e);
            return back()->with('error','فشل إقفال الزيارة: '.$e->getMessage());
        }
    }
}
