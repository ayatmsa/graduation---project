<?php

namespace App\Http\Controllers\Dashbored;

use App\Http\Controllers\Controller;
use App\Models\{Visit, Patient, Doctor, Appointment, MedicalRecord};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Auth};
use RealRashid\SweetAlert\Facades\Alert;
use jeremykenedy\LaravelLogger\App\Http\Traits\ActivityLogger;
use Throwable;

class VisitController extends Controller
{
    use ActivityLogger;

    public function __construct()
    {
        $this->middleware('permission:visit-list',   ['only' => ['index','show']]);
        $this->middleware('permission:visit-create', ['only' => ['startFromAppointment','storeWalkIn']]);
        $this->middleware('permission:visit-close',  ['only' => ['close']]);
    }

    /* ---------------------------------------------------------
     * أدوات مساعدة داخلية
     * --------------------------------------------------------- */

    private function decryptId(string $enc): int
    {
        try {
            return (int) decrypt($enc);
        } catch (\Throwable $e) {
            if (ctype_digit($enc)) return (int) $enc;
            abort(404, 'معرّف غير صالح.');
        }
    }

    private function ensureDoctorVisitOwner(Visit $visit): void
    {
        $user = Auth::user();
        if ($user->hasRole('doctor')) {
            $doctorId = $user->doctor?->id ?? Doctor::where('user_id',$user->id)->value('id');
            if (!$doctorId || $visit->doctor_id != $doctorId) {
                abort(403, 'غير مسموح لك.');
            }
        }
    }

    private function ensureDoctorAppointmentOwner(Appointment $a): void
    {
        $user = Auth::user();
        if ($user->hasRole('doctor')) {
            $doctorId = $user->doctor?->id ?? Doctor::where('user_id',$user->id)->value('id');
            if (!$doctorId || $a->doctor_id != $doctorId) {
                abort(403, 'غير مسموح لك.');
            }
        }
    }

    /* ---------------------------------------------------------
     * عرض القائمة
     * --------------------------------------------------------- */
    public function index(Request $request)
    {
        $user     = Auth::user();
        $doctorId = null;

        if ($user->hasRole('doctor')) {
            $doctorId = $user->doctor?->id ??
                        Doctor::where('user_id',$user->id)->value('id');
        }

        $visits = Visit::with(['patient','doctor','appointment'])
            ->when($doctorId, fn($q)=>$q->where('doctor_id',$doctorId))
            ->when(
                $request->filled('status')
                && in_array($request->status, ['open','closed','cancelled'], true),
                fn($q)=>$q->where('status',$request->status)
            )
            ->when($request->filled('q'), function($q) use ($request){
                $term = trim($request->q);
                $q->whereHas('patient', fn($qq)=>$qq->where('full_name','like',"%{$term}%"));
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        ActivityLogger::activity('عرض قائمة الزيارات');

        return view('dashboard.visits.index', compact('visits'));
    }

    /* ---------------------------------------------------------
     * عرض زيارة واحدة
     * --------------------------------------------------------- */
    public function show($id)
    {
        $id    = $this->decryptId((string)$id);

        $visit = Visit::with([
            'patient','doctor','appointment',
            'medicalRecords' => fn($q)=>$q->latest(),
        ])->findOrFail($id);

        $this->ensureDoctorVisitOwner($visit);

        ActivityLogger::activity($visit->id . ': عرض زيارة');
        return view('dashboard.visits.show', compact('visit'));
    }

    /* ---------------------------------------------------------
     * بدء زيارة من موعد
     * --------------------------------------------------------- */
    public function startFromAppointment(Request $request, $appointmentId)
    {
        $appointmentId = $this->decryptId((string)$appointmentId);

        try {
            $visit = DB::transaction(function () use ($request, $appointmentId) {

                $appointment = Appointment::with(['patient','doctor'])
                    ->findOrFail($appointmentId);

                $this->ensureDoctorAppointmentOwner($appointment);

                // 👈 منع تكرار زيارة مفتوحة لنفس الموعد
                $existing = Visit::where('appointment_id',$appointment->id)
                    ->where('status','open')
                    ->lockForUpdate()
                    ->first();

                if ($existing) return $existing;

                $visit = Visit::create([
                    'patient_id'     => $appointment->patient_id,
                    'doctor_id'      => $appointment->doctor_id,
                    'appointment_id' => $appointment->id,
                    'status'         => 'open',
                    'visit_type'     => 'normal',
                    'priority'       => 'medium',
                    'started_at'     => now(),
                    'notes'          => $request->notes,
                    'created_by'     => Auth::id(),
                ]);

                return $visit;
            });

            Alert::success('تم بدء الزيارة.');
            ActivityLogger::activity($visit->id . ': بدء زيارة من موعد');

            return redirect()->route('visits.show', $visit->id);

        } catch (Throwable $e) {
            report($e);
            Alert::warning('خطأ: '.$e->getMessage());
            return back();
        }
    }

    /* ---------------------------------------------------------
     * إنشاء زيارة بدون موعد (Walk-in)
     * --------------------------------------------------------- */
    public function storeWalkIn(Request $request)
    {
        $data = $request->validate([
            'patient_id'         => ['required','exists:patients,id'],
            'doctor_id'          => ['required','exists:doctors,id'],
            'service_id'         => ['nullable','exists:services,id'],
            'visit_type'         => ['required','in:normal,followup,emergency'],
            'priority'           => ['required','in:low,medium,high'],
            'notes'              => ['nullable','string','max:2000'],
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

                // 👈 إنشاء سجل طبي تلقائي لو مطلوب
                if ($data['auto_create_record'] == "1") {
                    MedicalRecord::create([
                        'patient_id'     => $data['patient_id'],
                        'doctor_id'      => $data['doctor_id'],
                        'visit_id'       => $visit->id,
                        'record_type'    => 'dental',
                        'chief_complaint'=> $data['notes'] ?? null,
                        'notes'          => 'سجل طبي منشأ تلقائياً مع زيارة Walk-in',
                        'created_by'     => Auth::id(),
                    ]);
                }

                return $visit;
            });

            Alert::success('تم إنشاء الزيارة.');
            ActivityLogger::activity($visit->id . ': إنشاء زيارة Walk-in');

            return redirect()->route('visits.show', $visit->id);

        } catch (Throwable $e) {
            report($e);
            Alert::warning('فشل: '.$e->getMessage());
            return back()->withInput();
        }
    }

    /* ---------------------------------------------------------
     * إقفال الزيارة
     * --------------------------------------------------------- */
    public function close(Request $request, $id)
    {
        $id = $this->decryptId((string)$id);

        $request->validate([
            'notes' => ['nullable','string','max:2000'],
        ]);

        try {
            DB::transaction(function () use ($request, $id) {

                $visit = Visit::with(['appointment','medicalRecords'])
                    ->where('id',$id)
                    ->where('status','open')
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->ensureDoctorVisitOwner($visit);

                $visit->update([
                    'status'     => 'closed',
                    'ended_at'   => now(),
                    'notes'      => $request->notes ?: $visit->notes,
                    'updated_by' => Auth::id(),
                ]);

                // 👈 لو فيه موعد مربوط + عنده سجل طبي = كمّليه
                if ($visit->appointment && $visit->appointment->status === 'scheduled') {
                    if ($visit->medicalRecords()->exists()) {
                        $visit->appointment->status = 'completed';
                        $visit->appointment->save();
                    }
                }
            });

            Alert::success('تم إقفال الزيارة.');
            ActivityLogger::activity($id . ': إقفال زيارة');
            return back();

        } catch (Throwable $e) {
            report($e);
            Alert::warning('فشل الإقفال: '.$e->getMessage());
            return back();
        }
    }
}
