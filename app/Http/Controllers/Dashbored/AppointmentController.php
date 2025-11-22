<?php

namespace App\Http\Controllers\Dashbored;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\DoctorDayOff;
use App\Models\DoctorWorkingHour;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Service;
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
        // عرض القوائم + التفاصيل + شاشة إدارة المواعيد حسب المريض + API جدول اليوم
        $this->middleware('permission:appointment-list', [
            'only' => ['index','show','manageByPatient','doctorDaySchedule','today']
        ]);

        // إنشاء موعد
        $this->middleware('permission:appointment-create', [
            'only' => ['storeForPatient']
        ]);

        // تعديل موعد
        $this->middleware('permission:appointment-edit', [
            'only' => ['edit','update','quickStatus']
        ]);

        // إلغاء موعد (تغيير الحالة إلى cancelled)
        $this->middleware('permission:appointment-cancel', [
            'only' => ['cancel']
        ]);

        // حذف نهائي
        $this->middleware('permission:appointment-delete', [
            'only' => ['destroy']
        ]);
    }



public function today(Request $request)
{
    ActivityLogger::activity('عرض مواعيد اليوم');

    $user = Auth::user();
    $today = Carbon::today(); // حسب timezone التطبيق

    $appointments = Appointment::with(['doctor','patient','service'])
        ->whereDate('scheduled_at', $today->toDateString())
        ->when($user->hasRole('doctor'), function ($q) use ($user) {
            // لو دكتور → يشوف مواعيده فقط
            $doctorId = $user->doctor?->id;
            if ($doctorId) {
                $q->where('doctor_id', $doctorId);
            } else {
                $q->whereRaw('1=0');
            }
        })
        ->orderBy('scheduled_at', 'ASC')
        ->paginate(20);

    return view('dashboard.appointments.today', compact('appointments'))
        ->with('i', ($request->input('page', 1) - 1) * 20);
}

    /**
     * التأكد أن الموعد داخل دوام الطبيب ومش في يوم إجازة.
     *
     * @throws \Exception
     */
    private function ensureWithinDoctorSchedule(int $doctorId, string $scheduledAt, int $durationMinutes = 30): void
    {
        $dt       = Carbon::parse($scheduledAt);   // مثال 2025-11-15 10:30:00
        $date     = $dt->toDateString();           // 2025-11-15
        $weekday  = $dt->dayOfWeek;                // 0-6 (الأحد = 0)

        // 1) لو عنده إجازة في هذا اليوم
        $dayOffExists = DoctorDayOff::where('doctor_id', $doctorId)
            ->where('off_date', $date)
            ->exists();

        if ($dayOffExists) {
            throw new \Exception('لا يمكن حجز موعد في هذا اليوم، الطبيب في إجازة.');
        }

        // 2) نجيب وقت الدوام لليوم هذا
        $workingHour = DoctorWorkingHour::where('doctor_id', $doctorId)
            ->where('weekday', $weekday)
            ->where('active', 1)
            ->first();

        if (! $workingHour) {
            throw new \Exception('لا يوجد وقت دوام محدد لهذا الطبيب في هذا اليوم.');
        }

        // نحسب بداية ونهاية الدوام كـ DateTime
        $start = Carbon::parse($date . ' ' . $workingHour->start_time); // مثال 09:00
        $end   = Carbon::parse($date . ' ' . $workingHour->end_time);   // مثال 14:00

        $appointmentStart = $dt;
        $appointmentEnd   = (clone $dt)->addMinutes($durationMinutes);

        // لازم الموعد بالكامل يكون داخل الفترة
        if ($appointmentStart->lt($start) || $appointmentEnd->gt($end)) {
            throw new \Exception('وقت الموعد خارج نطاق دوام الطبيب في هذا اليوم.');
        }
    }

    /**
     * تأكد إن الدكتور (لو رول doctor) يملك الموعد هذا.
     *
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     */
    private function ensureDoctorOwnsAppointment(Appointment $appointment): void
    {
        $user = Auth::user();

        if ($user->hasRole('doctor')) {
            $doctorId = $user->doctor?->id;
            if (! $doctorId || $appointment->doctor_id != $doctorId) {
                abort(403, 'غير مسموح لك بعرض أو تعديل هذا الموعد.');
            }
        }
    }

    /**
     * قائمة عامة لكل المواعيد.
     * - الأدمن / الرسبشن: يشوفوا كل شيء
     * - الدكتور: بس مواعيده هو
     */
    public function index(Request $request)
    {
        ActivityLogger::activity('عرض قائمة المواعيد العامة');

        $user = Auth::user();

        $appointments = Appointment::with(['doctor','patient','service'])
            ->when($user->hasRole('doctor'), function ($q) use ($user) {
                $doctorId = $user->doctor?->id;
                if ($doctorId) {
                    $q->where('doctor_id', $doctorId);
                } else {
                    // لو هو دكتور ومافيش ريكورد doctor مربوط
                    $q->whereRaw('1=0');
                }
            })
            ->orderBy('scheduled_at', 'DESC')
            ->paginate(10);

        return view('dashboard.appointments.index', compact('appointments'))
            ->with('i', ($request->input('page', 1) - 1) * 10);
    }

    /**
     * شاشة إدارة المواعيد حسب المريض:
     * - بحث باسم / هاتف
     * - عرض بيانات المريض
     * - عرض مواعيده
     * - إضافة موعد جديد له
     *
     * لو المستخدم رول doctor → يشتغل بس على مرضاه هو.
     */
    public function manageByPatient(Request $request)
    {
        $query        = $request->input('q');
        $patient      = null;
        $appointments = collect();

        $user = Auth::user();

        // لو دكتور → نجيب الـ doctor_id
        $doctorId = $user->hasRole('doctor')
            ? $user->doctor?->id
            : null;

        // قائمة الأطباء في الفورم:
        // - أدمن: كل الأطباء
        // - دكتور: نفسه فقط
        $doctorsQuery = Doctor::where('active', 1)->orderBy('full_name');

        if ($doctorId && $user->hasRole('doctor')) {
            $doctorsQuery->where('id', $doctorId);
        }

        $doctors  = $doctorsQuery->get();
        $services = Service::where('active', 1)->orderBy('name')->get();

        if ($query) {

            // نجيب المريض بالاسم أو الهاتف
            $patientQuery = Patient::where(function ($q) use ($query) {
                    $q->where('full_name', 'like', "%{$query}%")
                      ->orWhere('phone', 'like', "%{$query}%");
                });

            // لو دكتور → لازم المريض يكون عنده مواعيد مع هذا الدكتور
            if ($doctorId && $user->hasRole('doctor')) {
                $patientQuery->whereHas('appointments', function ($q) use ($doctorId) {
                    $q->where('doctor_id', $doctorId);
                });
            }

            $patient = $patientQuery->first();

            if ($patient) {
                $appointments = Appointment::with(['doctor','service'])
                    ->where('patient_id', $patient->id)
                    ->when($doctorId && $user->hasRole('doctor'), function ($q) use ($doctorId) {
                        $q->where('doctor_id', $doctorId);
                    })
                    ->orderBy('scheduled_at', 'DESC')
                    ->get();
            }
        }

        ActivityLogger::activity('إدارة المواعيد حسب المريض - بحث: ' . $query);

        return view('dashboard.appointments.manage_by_patient', compact(
            'query', 'patient', 'appointments', 'doctors', 'services'
        ));
    }

    /**
     * API: مواعيد الطبيب في هذا اليوم (لـ AJAX).
     * - لو رول doctor → يتجاهل doctor_id من الريكوست ويستعمل نفسه.
     * - لو أدمن / رسبشن → يستعمل doctor_id اللي في الريكوست.
     */
    public function doctorDaySchedule(Request $request)
    {
        $request->validate([
            'doctor_id' => ['nullable','exists:doctors,id'],
            'date'      => ['required','date'],
        ]);

        $user = Auth::user();
        $date = Carbon::parse($request->date)->toDateString();

        if ($user->hasRole('doctor')) {
            // دايماً يستعمل doctor_id متاع نفسه ويتجاهل اللي جاي من الريكوست
            $doctorId = $user->doctor?->id;
        } else {
            $doctorId = $request->doctor_id;
        }

        if (! $doctorId) {
            return response()->json([
                'success'      => true,
                'appointments' => [],
            ]);
        }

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
                $scheduled_at = $request->date . ' ' . $request->time . ':00';
                $duration     = $request->duration_minutes ?: 30;

                // ✅ التأكد أن الموعد داخل دوام الطبيب وليس في يوم إجازة
                $this->ensureWithinDoctorSchedule(
                    (int) $request->doctor_id,
                    $scheduled_at,
                    (int) $duration
                );

                // ✅ منع تداخل المواعيد لنفس الطبيب في نفس اليوم حسب المدة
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
    $appointment = Appointment::findOrFail($appointment_id);
    $this->ensureDoctorOwnsAppointment($appointment);

    $this->validate($request, [
        'cancel_reason' => ['nullable','string','max:255'],
    ]);

    try {
        DB::transaction(function () use ($appointment, $request) {
            $appointment->status        = 'cancelled';
            $appointment->cancel_reason = $request->cancel_reason ?: 'تم الإلغاء من قبل المستخدم.';
            $appointment->cancelled_by  = Auth::id();
            $appointment->save();
        });

        Alert::success('تم إلغاء الموعد (ملغى)');
        ActivityLogger::activity($appointment->id . ': إلغاء موعد');
        return back();

    } catch (\Exception $e) {
        Alert::warning($e->getMessage());
        ActivityLogger::activity($appointment->id . ': فشل إلغاء موعد');
        return back()->withInput();
    }
}
public function quickStatus(Request $request, $id)
{
    $appointment_id = decrypt($id);
    $appointment    = Appointment::with('patient')->findOrFail($appointment_id);
    $this->ensureDoctorOwnsAppointment($appointment);

    $request->validate([
        'status' => ['required','in:completed,no_show'],
        'reason' => ['nullable','string','max:255'],
    ]);

    try {
        DB::transaction(function () use ($request, $appointment) {
            $newStatus = $request->status;

            if ($newStatus === 'completed') {
                // لازم سجل طبي مربوط
                $hasRecord = \App\Models\MedicalRecord::where('appointment_id', $appointment->id)->exists();
                if (! $hasRecord) {
                    throw new \Exception('لا يمكن التحويل إلى "مكتمل" بدون سجل طبي مرتبط.');
                }
                $appointment->status        = 'completed';
                $appointment->cancel_reason = null;
                $appointment->cancelled_by  = null;
            }

            if ($newStatus === 'no_show') {
                $appointment->status        = 'no_show';
                $appointment->cancel_reason = $request->reason ?: 'تم التحويل إلى لم يحضر (زر سريع).';
                $appointment->cancelled_by  = null; // هذا ليس إلغاء، مجرد لم يحضر
            }

            $appointment->save();
        });

        Alert::success('تم تحديث حالة الموعد.');
        ActivityLogger::activity($appointment->id . ": تحديث سريع للحالة إلى {$request->status}");

        // رجوع للصفحة السابقة
        return back();

    } catch (\Exception $e) {
        Alert::warning($e->getMessage());
        return back()->withInput();
    }
}


    /**
     * عرض شاشة تعديل الموعد.
     */
    public function edit($id)
    {
        $appointment_id = decrypt($id);

        $appointment = Appointment::with(['doctor','patient','service'])->findOrFail($appointment_id);
        $this->ensureDoctorOwnsAppointment($appointment);

        $user     = Auth::user();
        $doctorsQ = Doctor::where('active', 1)->orderBy('full_name');

        // لو دكتور → يشوف نفسه بس في قائمة الأطباء
        if ($user->hasRole('doctor') && $user->doctor?->id) {
            $doctorsQ->where('id', $user->doctor->id);
        }

        $doctors  = $doctorsQ->get();
        $services = Service::where('active', 1)->orderBy('name')->get();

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

        $this->ensureDoctorOwnsAppointment($appointment);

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
                $scheduled_at = $request->date . ' ' . $request->time . ':00';
                $duration     = $request->duration_minutes ?: 30;

                $newStart = Carbon::parse($scheduled_at);
                $newEnd   = (clone $newStart)->addMinutes($duration);

                // ✅ لو الموعد حيكون "محجوز" بعد التعديل، نتحقق من دوام الطبيب والإجازة
                if ($request->status === 'scheduled') {
                    $this->ensureWithinDoctorSchedule(
                        (int) $request->doctor_id,
                        $scheduled_at,
                        (int) $duration
                    );
                }

                // ✅ لو بيغيّر الحالة إلى "مكتمل" → لازم يكون فيه سجل طبي واحد على الأقل
                if ($request->status === 'completed') {
                    $hasRecord = MedicalRecord::where('appointment_id', $appointment->id)->exists();

                    if (! $hasRecord) {
                        throw new \Exception('لا يمكن تحويل الموعد إلى "مكتمل" بدون وجود سجل طبي مرتبط بهذا الموعد.');
                    }
                }

                // ✅ منع تضارب مع مواعيد أخرى لنفس الطبيب (مع تجاهل الموعد الحالي)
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

                // حفظ البيانات الأساسية
                $appointment->doctor_id        = $request->doctor_id;
                $appointment->service_id       = $request->service_id;
                $appointment->scheduled_at     = $scheduled_at;
                $appointment->duration_minutes = $duration;
                $appointment->status           = $request->status;
                $appointment->notes            = $request->notes;

                // إعادة ضبط بيانات الإلغاء / عدم الحضور
                $appointment->cancel_reason = null;
                $appointment->cancelled_by  = null;

                // لو ملغى أو لم يحضر → نخزّن السبب + المستخدم
                if (in_array($request->status, ['cancelled','no_show'])) {
                    $appointment->cancel_reason = $request->cancel_reason ?: (
                        $request->status === 'cancelled'
                            ? 'تم الإلغاء من قبل المستخدم.'
                            : null
                    );
                    $appointment->cancelled_by  = Auth::id();
                }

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

        $appointment = Appointment::findOrFail($appointment_id);
        $this->ensureDoctorOwnsAppointment($appointment);

        try {
            DB::transaction(function () use ($appointment) {
                $appointment->delete();
            });

            Alert::success('تم حذف الموعد نهائياً');
            ActivityLogger::activity($appointment->id . ': حذف موعد نهائي');
            return back();

        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity($appointment->id . ': فشل حذف موعد نهائي');
            return back();
        }
    }

    /**
     * عرض تفاصيل الموعد.
     */
    public function show($id)
    {
        $appointment_id = decrypt($id);

        $appointment = Appointment::with(['doctor','patient','service','creator','canceller'])
            ->findOrFail($appointment_id);

        $this->ensureDoctorOwnsAppointment($appointment);

        ActivityLogger::activity($appointment_id . ': عرض بيانات موعد');

        return view('dashboard.appointments.show', compact('appointment'));
    }
}
