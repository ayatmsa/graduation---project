<?php

namespace App\Http\Controllers\Dashbored;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RealRashid\SweetAlert\Facades\Alert;
use jeremykenedy\LaravelLogger\App\Http\Traits\ActivityLogger;

class AppointmentController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:appointment-list',   ['only' => ['index','show','manageByPatient']]);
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



public function doctorDaySchedule(Request $request)
{

    $request->validate([
        'doctor_id' => ['required','exists:doctors,id'],
        'date'      => ['required','date'],
    ]);

    $doctorId = $request->doctor_id;
    $date     = Carbon::parse($request->date)->toDateString();

    // نجيب مواعيد الدكتور في نفس اليوم، المحجوزة/المكتملة فقط
    $appointments = Appointment::with('patient')
        ->where('doctor_id', $doctorId)
        ->whereIn('status', ['scheduled','completed'])
        ->whereDate('scheduled_at', $date)
        ->orderBy('scheduled_at')
        ->get()
        ->map(function ($a) {
            $start = $a->scheduled_at;
            $end   = (clone $start)->addMinutes($a->duration_minutes);

            return [
                'id'          => $a->id,
                'patient'     => $a->patient?->full_name ?? '-',
                'start_time'  => $start->format('H:i'),
                'end_time'    => $end->format('H:i'),
                'status'      => $a->status,
            ];
        });

    return response()->json([
        'success'      => true,
        'appointments' => $appointments,
    ]);
}

    /**
     * شاشة إدارة المواعيد حسب المريض:
     * - بحث باسم/هاتف
     * - عرض بيانات المريض
     * - عرض مواعيده
     * - فورم إضافة موعد جديد له
     */
    public function manageByPatient(Request $request)
    {
        $query        = $request->input('q');
        $patient      = null;
        $appointments = collect();
        $doctors      = Doctor::where('active', 1)->orderBy('full_name')->get();
        $services     = Service::where('active', 1)->orderBy('name')->get();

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
        'date'             => ['required','date'],
        'time'             => ['required','date_format:H:i'],
        'duration_minutes' => ['nullable','integer','min:10','max:480'],
        'notes'            => ['nullable','string'],
    ], $messages);

    try {
        DB::transaction(function () use ($request, $patient) {
            $duration   = $request->duration_minutes ?: 30;

            // بداية الموعد
            $newStart = Carbon::createFromFormat('Y-m-d H:i', $request->date.' '.$request->time);
            // نهاية الموعد
            $newEnd   = (clone $newStart)->addMinutes($duration);

            // نتحقق من وجود تضارب لمواعيد نفس الطبيب
            $exists = Appointment::where('doctor_id', $request->doctor_id)
                ->whereIn('status', ['scheduled','completed']) // نعتبرهم مشغولين
                ->whereDate('scheduled_at', $newStart->toDateString())
                ->where(function ($q) use ($newStart, $newEnd) {
                    $q->where('scheduled_at', '<', $newEnd) // بداية الموعد الموجود < نهاية الجديد
                      ->whereRaw('DATE_ADD(scheduled_at, INTERVAL duration_minutes MINUTE) > ?', [
                          $newStart->format('Y-m-d H:i:s')
                      ]); // نهاية الموجود > بداية الجديد
                })
                ->exists();

            if ($exists) {
                throw new \Exception('لا يمكن حجز هذا الموعد، هناك موعد آخر لنفس الطبيب في وقت متداخل.');
            }

            Appointment::create([
                'doctor_id'        => $request->doctor_id,
                'patient_id'       => $patient->id,
                'service_id'       => $request->service_id ?? null,
                'scheduled_at'     => $newStart,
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

        $this->validate($request, [
            'cancel_reason' => ['nullable','string','max:255'],
        ], [
            'cancel_reason.max' => 'سبب الإلغاء طويل أكثر من اللازم',
        ]);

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
        'date'             => ['required','date'],
        'time'             => ['required','date_format:H:i'],
        'duration_minutes' => ['nullable','integer','min:10','max:480'],
        'status'           => ['required','in:scheduled,cancelled,completed,no_show'],
        'cancel_reason'    => ['nullable','string','max:255'],
        'notes'            => ['nullable','string'],
    ], $messages);

    try {
        DB::transaction(function () use ($request, $appointment) {
            $duration = $request->duration_minutes ?: 30;

            $newStart = Carbon::createFromFormat('Y-m-d H:i', $request->date.' '.$request->time);
            $newEnd   = (clone $newStart)->addMinutes($duration);

            // منع التضارب مع مواعيد نفس الطبيب (ماعدا هذا الموعد نفسه)
            $exists = Appointment::where('doctor_id', $request->doctor_id)
                ->whereIn('status', ['scheduled','completed'])
                ->where('id', '!=', $appointment->id)
                ->whereDate('scheduled_at', $newStart->toDateString())
                ->where(function ($q) use ($newStart, $newEnd) {
                    $q->where('scheduled_at', '<', $newEnd)
                      ->whereRaw('DATE_ADD(scheduled_at, INTERVAL duration_minutes MINUTE) > ?', [
                          $newStart->format('Y-m-d H:i:s')
                      ]);
                })
                ->exists();

            if ($exists) {
                throw new \Exception('لا يمكن تعديل الموعد، يوجد تضارب مع موعد آخر لنفس الطبيب.');
            }

            $appointment->doctor_id        = $request->doctor_id;
            $appointment->service_id       = $request->service_id ?? $appointment->service_id;
            $appointment->scheduled_at     = $newStart;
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

        $appointment = Appointment::with(['doctor','patient','creator','service'])
            ->findOrFail($appointment_id);

        ActivityLogger::activity($appointment_id . ': عرض بيانات موعد');

        return view('dashboard.appointments.show', compact('appointment'));
    }
}
