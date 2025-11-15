<?php

namespace App\Http\Controllers\Dashbored;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RealRashid\SweetAlert\Facades\Alert;
use jeremykenedy\LaravelLogger\App\Http\Traits\ActivityLogger;
use Carbon\Carbon;

class AppointmentController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:appointment-list',   ['only' => ['index','show','manageByPatient','doctorDaySchedule']]);
        $this->middleware('permission:appointment-create', ['only' => ['storeForPatient']]);
        $this->middleware('permission:appointment-edit',   ['only' => ['edit','update','cancel']]);
        $this->middleware('permission:appointment-delete', ['only' => ['destroy']]);
    }

    /**
     * قائمة عامة لكل المواعيد.
     */
    public function index(Request $request)
    {
        ActivityLogger::activity('عرض قائمة المواعيد العامة');

        $appointments = Appointment::with(['doctor','patient','service'])
            ->orderBy('scheduled_at', 'DESC')
            ->paginate(10);

        return view('dashboard.appointments.index', compact('appointments'))
            ->with('i', ($request->input('page', 1) - 1) * 10);
    }

    /**
     * شاشة إدارة المواعيد حسب المريض (بحث + عرض بيانات المريض + مواعيده + إضافة موعد).
     */
    public function manageByPatient(Request $request)
    {
        $query        = $request->input('q');
        $patient      = null;
        $appointments = collect();

        $doctors  = Doctor::where('active', 1)->orderBy('full_name')->get();
        $services = Service::where('active', 1)->orderBy('name')->get();

        if ($query) {
            $patient = Patient::where('full_name', 'like', "%{$query}%")
                ->orWhere('phone', 'like', "%{$query}%")
                ->first();

            if ($patient) {
                $appointments = Appointment::with(['doctor','service'])
                    ->where('patient_id', $patient->id)
                    ->orderBy('scheduled_at', 'DESC')
                    ->get();
            }
        }

        ActivityLogger::activity('إدارة المواعيد حسب المريض - بحث: '.$query);

        return view('dashboard.appointments.manage_by_patient', compact(
            'query','patient','appointments','doctors','services'
        ));
    }

    /**
     * API: مواعيد الطبيب في هذا اليوم (لـ AJAX).
     */
    public function doctorDaySchedule(Request $request)
    {
        $request->validate([
            'doctor_id' => ['required','exists:doctors,id'],
            'date'      => ['required','date'],
        ]);

        $doctorId = $request->doctor_id;
        $date     = Carbon::parse($request->date)->toDateString();

        $appointments = Appointment::with('patient')
            ->where('doctor_id', $doctorId)
            ->whereDate('scheduled_at', $date)
            ->whereIn('status', ['scheduled','completed']) // اللي مهمين في الجدول
            ->orderBy('scheduled_at')
            ->get()
            ->map(function ($a) {
                $start = $a->scheduled_at;
                $end   = (clone $start)->addMinutes($a->duration_minutes);

                return [
                    'id'         => $a->id,
                    'patient'    => $a->patient?->full_name ?? '-',
                    'start_time' => $start->format('H:i'),
                    'end_time'   => $end->format('H:i'),
                    'status'     => $a->status,
                ];
            });

        return response()->json([
            'success'      => true,
            'appointments' => $appointments,
        ]);
    }

    /**
     * إضافة موعد لمريض معيّن من شاشة إدارة المواعيد.
     */
    public function storeForPatient(Request $request, $patientId)
    {
        $patient = Patient::findOrFail($patientId);

        $messages = [
            'doctor_id.required' => 'الرجاء اختيار الطبيب',
            'date.required'      => 'الرجاء اختيار تاريخ الموعد',
            'time.required'      => 'الرجاء اختيار وقت الموعد',
        ];

        $this->validate($request, [
            'doctor_id'        => ['required','exists:doctors,id'],
            'service_id'       => ['nullable','exists:services,id'],
            'date'             => ['required','date'],
            'time'             => ['required','date_format:H:i'],
            'duration_minutes' => ['nullable','integer','min:10','max:480'],
            'notes'            => ['nullable','string'],
        ], $messages);

        try {
            DB::transaction(function () use ($request, $patient) {
                $scheduled_at = $request->date.' '.$request->time.':00';
                $duration     = $request->duration_minutes ?: 30;

                // منع تضارب مواعيد لنفس الطبيب في نفس اليوم (حسب المدة)
                $newStart = Carbon::parse($scheduled_at);
                $newEnd   = (clone $newStart)->addMinutes($duration);

                $conflict = Appointment::where('doctor_id', $request->doctor_id)
                    ->whereDate('scheduled_at', $newStart->toDateString())
                    ->whereIn('status', ['scheduled','completed'])
                    ->get()
                    ->contains(function ($a) use ($newStart, $newEnd) {
                        $existStart = $a->scheduled_at;
                        $existEnd   = (clone $existStart)->addMinutes($a->duration_minutes);
                        // تداخل: (A_start < B_end) && (A_end > B_start)
                        return $existStart < $newEnd && $existEnd > $newStart;
                    });

                if ($conflict) {
                    throw new \Exception('لا يمكن حجز هذا الموعد، يوجد تداخل مع مواعيد أخرى لنفس الطبيب.');
                }

                Appointment::create([
                    'doctor_id'        => $request->doctor_id,
                    'patient_id'       => $patient->id,
                    'service_id'       => $request->service_id,
                    'scheduled_at'     => $scheduled_at,
                    'duration_minutes' => $duration,
                    'status'           => 'scheduled',
                    'notes'            => $request->notes,
                    'created_by'       => Auth::id(),
                ]);
            });

            Alert::success('تم حجز الموعد للمريض بنجاح');
            ActivityLogger::activity($patient->id . ': إضافة موعد جديد للمريض');

            return redirect()->route('appointments.manageByPatient', [
                'q' => $patient->phone ?? $patient->full_name
            ]);

        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity($patient->id . ': فشل إضافة موعد جديد للمريض');
            return back()->withInput();
        }
    }

    /**
     * إلغاء موعد (تغيير الحالة إلى cancelled فقط).
     */
    public function cancel(Request $request, $id)
    {
        $appointment_id = decrypt($id);

        $messages = [
            'cancel_reason.max' => 'سبب الإلغاء طويل أكثر من اللازم',
        ];

        $this->validate($request, [
            'cancel_reason' => ['nullable','string','max:255'],
        ], $messages);

        try {
            DB::transaction(function () use ($appointment_id, $request) {
                $appointment = Appointment::findOrFail($appointment_id);
                $appointment->status        = 'cancelled';
                $appointment->cancel_reason = $request->cancel_reason ?: 'تم الإلغاء من قبل المستخدم.';
                $appointment->save();
            });

            Alert::success('تم إلغاء الموعد بنجاح (الحالة: ملغى)');
            ActivityLogger::activity($appointment_id . ': إلغاء موعد');
            return back();

        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity($appointment_id . ': فشل إلغاء موعد');
            return back();
        }
    }

    /**
     * عرض شاشة تعديل الموعد.
     */
    public function edit($id)
    {
        $appointment_id = decrypt($id);

        $appointment = Appointment::with(['doctor','patient','service'])->findOrFail($appointment_id);
        $doctors     = Doctor::where('active', 1)->orderBy('full_name')->get();
        $services    = Service::where('active', 1)->orderBy('name')->get();

        ActivityLogger::activity($appointment_id . ': عرض صفحة تعديل موعد');

        return view('dashboard.appointments.edit', compact('appointment','doctors','services'));
    }

    /**
     * حفظ تعديل الموعد.
     */
    public function update(Request $request, $id)
    {
        $appointment_id = decrypt($id);
        $appointment    = Appointment::findOrFail($appointment_id);

        $messages = [
            'doctor_id.required' => 'الرجاء اختيار الطبيب',
            'date.required'      => 'الرجاء اختيار تاريخ الموعد',
            'time.required'      => 'الرجاء اختيار وقت الموعد',
            'status.in'          => 'حالة الموعد غير صحيحة',
        ];

        $this->validate($request, [
            'doctor_id'        => ['required','exists:doctors,id'],
            'service_id'       => ['nullable','exists:services,id'],
            'date'             => ['required','date'],
            'time'             => ['required','date_format:H:i'],
            'duration_minutes' => ['nullable','integer','min:10','max:480'],
            'status'           => ['required','in:scheduled,cancelled,completed,no_show'],
            'cancel_reason'    => ['nullable','string','max:255'],
            'notes'            => ['nullable','string'],
        ], $messages);

        try {
            DB::transaction(function () use ($request, $appointment) {
                $scheduled_at = $request->date.' '.$request->time.':00';
                $duration     = $request->duration_minutes ?: 30;

                $newStart = Carbon::parse($scheduled_at);
                $newEnd   = (clone $newStart)->addMinutes($duration);

                // منع تضارب مع مواعيد أخرى لنفس الطبيب (مع تجاهل الموعد الحالي)
                $conflict = Appointment::where('doctor_id', $request->doctor_id)
                    ->whereDate('scheduled_at', $newStart->toDateString())
                    ->where('id', '!=', $appointment->id)
                    ->whereIn('status', ['scheduled','completed'])
                    ->get()
                    ->contains(function ($a) use ($newStart, $newEnd) {
                        $existStart = $a->scheduled_at;
                        $existEnd   = (clone $existStart)->addMinutes($a->duration_minutes);
                        return $existStart < $newEnd && $existEnd > $newStart;
                    });

                if ($conflict) {
                    throw new \Exception('لا يمكن حفظ التعديل: يوجد تداخل مع مواعيد أخرى لنفس الطبيب.');
                }

                $appointment->doctor_id        = $request->doctor_id;
                $appointment->service_id       = $request->service_id;
                $appointment->scheduled_at     = $scheduled_at;
                $appointment->duration_minutes = $duration;
                $appointment->status           = $request->status;
                $appointment->cancel_reason    = $request->status === 'cancelled'
                                                ? $request->cancel_reason
                                                : null;
                $appointment->notes            = $request->notes;
                $appointment->save();
            });

            Alert::success('تم تعديل بيانات الموعد بنجاح');
            ActivityLogger::activity($appointment_id . ': تعديل موعد');

            return redirect()->route('appointments.manageByPatient', [
                'q' => $appointment->patient?->phone ?? $appointment->patient?->full_name
            ]);

        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity($appointment_id . ': فشل تعديل موعد');
            return back()->withInput();
        }
    }

    /**
     * حذف نهائي لموعد.
     */
    public function destroy($id)
    {
        $appointment_id = decrypt($id);

        try {
            DB::transaction(function () use ($appointment_id) {
                $appointment = Appointment::findOrFail($appointment_id);
                $appointment->delete();
            });

            Alert::success('تم حذف الموعد نهائياً');
            ActivityLogger::activity($appointment_id . ': حذف موعد نهائي');
            return back();

        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity($appointment_id . ': فشل حذف موعد نهائي');
            return back();
        }
    }

    /**
     * عرض تفاصيل الموعد.
     */
    public function show($id)
    {
        $appointment_id = decrypt($id);

        $appointment = Appointment::with(['doctor','patient','service','creator'])->findOrFail($appointment_id);

        ActivityLogger::activity($appointment_id . ': عرض بيانات موعد');

        return view('dashboard.appointments.show', compact('appointment'));
    }
}
