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

// 🔔 Events للإشعارات
use App\Events\AppointmentBooked;
use App\Events\AppointmentUpdated;
use App\Events\AppointmentCancelled;
use App\Jobs\SendAppointmentEmail;
use App\Jobs\SendAppointmentSMS;

class AppointmentController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:appointment-list', [
            'only' => ['index','show','manageByPatient','doctorDaySchedule','today','calendarView','calendar']
        ]);
        $this->middleware('permission:appointment-create', ['only' => ['storeForPatient']]);
        $this->middleware('permission:appointment-edit',   ['only' => ['edit','update','quickStatus','notifyNow']]);
        $this->middleware('permission:appointment-cancel', ['only' => ['cancel']]);
        $this->middleware('permission:appointment-delete', ['only' => ['destroy']]);
    }

    /* =================== أدوات داخلية =================== */

    private function ensureWithinDoctorSchedule(int $doctorId, string $scheduledAt, int $durationMinutes = 30): void
    {
        $dt       = Carbon::parse($scheduledAt);
        $date     = $dt->toDateString();
        $weekday  = $dt->dayOfWeek;

        if (DoctorDayOff::where('doctor_id',$doctorId)->where('off_date',$date)->exists()) {
            throw new \Exception('لا يمكن حجز موعد في هذا اليوم، الطبيب في إجازة.');
        }

        $wh = DoctorWorkingHour::where('doctor_id',$doctorId)->where('weekday',$weekday)->where('active',1)->first();
        if (! $wh) throw new \Exception('لا يوجد وقت دوام محدد لهذا الطبيب في هذا اليوم.');

        $start = Carbon::parse($date.' '.$wh->start_time);
        $end   = Carbon::parse($date.' '.$wh->end_time);

        $appointmentStart = $dt;
        $appointmentEnd   = (clone $dt)->addMinutes($durationMinutes);

        if ($appointmentStart->lt($start) || $appointmentEnd->gt($end)) {
            throw new \Exception('وقت الموعد خارج نطاق دوام الطبيب في هذا اليوم.');
        }
    }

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

    /* =================== شاشات القائمة =================== */

    public function today(Request $request)
    {
        ActivityLogger::activity('عرض مواعيد اليوم');
        $user  = Auth::user();
        $today = Carbon::today();

        $appointments = Appointment::with(['doctor','patient','service'])
            ->whereDate('scheduled_at', $today->toDateString())
            ->when($user->hasRole('doctor'), function ($q) use ($user) {
                $doctorId = $user->doctor?->id;
                $doctorId ? $q->where('doctor_id', $doctorId) : $q->whereRaw('1=0');
            })
            ->orderBy('scheduled_at','ASC')
            ->paginate(20);

        return view('dashboard.appointments.today', compact('appointments'))
            ->with('i', ($request->input('page', 1) - 1) * 20);
    }

    public function index(Request $request)
    {
        ActivityLogger::activity('عرض قائمة المواعيد العامة');
        $user = Auth::user();

        $appointments = Appointment::with(['doctor','patient','service'])
            ->when($user->hasRole('doctor'), function ($q) use ($user) {
                $doctorId = $user->doctor?->id;
                $doctorId ? $q->where('doctor_id',$doctorId) : $q->whereRaw('1=0');
            })
            ->orderBy('scheduled_at','DESC')
            ->paginate(10);

        return view('dashboard.appointments.index', compact('appointments'))
            ->with('i', ($request->input('page', 1) - 1) * 10);
    }

    public function availableDoctors(Request $request)
{
    $request->validate([
        'date'     => ['required', 'date'],
        'time'     => ['nullable', 'date_format:H:i'],
        'duration' => ['nullable', 'integer', 'min:10', 'max:480'],
    ]);

    $date     = Carbon::parse($request->date)->toDateString();
    $weekday  = Carbon::parse($date)->dayOfWeek; // 0..6
    $time     = $request->time;                  // optional
    $duration = (int)($request->duration ?: 30);

    $doctors = Doctor::query()
        ->where('active', 1)

        // عنده دوام في هذا اليوم
        ->whereHas('workingHours', function ($q) use ($weekday) {
            $q->where('weekday', $weekday)->where('active', 1);
        })

        // مش في إجازة في هذا اليوم
        ->whereDoesntHave('dayOffs', function ($q) use ($date) {
            $q->where('off_date', $date);
        })

        // لو الوقت موجود → لازم يكون داخل الدوام
        ->when($time, function ($q) use ($date, $weekday, $time, $duration) {
            $start = Carbon::parse($date . ' ' . $time . ':00');
            $end   = (clone $start)->addMinutes($duration);

            $q->whereHas('workingHours', function ($wh) use ($weekday, $start, $end) {
                $wh->where('weekday', $weekday)
                   ->where('active', 1)
                   ->whereRaw('? >= start_time AND ? <= end_time', [
                       $start->format('H:i:s'),
                       $end->format('H:i:s'),
                   ]);
            });
        })

        ->orderBy('full_name')
        ->get(['id', 'full_name']);

    return response()->json([
        'success' => true,
        'doctors' => $doctors,
    ]);
}
public function availableSlots(Request $request)
{
    $request->validate([
        'doctor_id' => ['required','exists:doctors,id'],
        'date'      => ['required','date'],
        'duration'  => ['nullable','integer','min:10','max:480'],
        'step'      => ['nullable','integer','min:5','max:60'], // دقة التقسيم
    ]);

    $doctorId = (int)$request->doctor_id;
    $date     = Carbon::parse($request->date)->toDateString();
    $weekday  = Carbon::parse($date)->dayOfWeek;
    $duration = (int)($request->duration ?: 30);
    $step     = (int)($request->step ?: 15); // كل 15 دقيقة

    // ✅ لو الطبيب في إجازة → ولا Slot
    $isDayOff = DoctorDayOff::where('doctor_id', $doctorId)
        ->where('off_date', $date)
        ->exists();

    if ($isDayOff) {
        return response()->json(['success'=>true, 'slots'=>[]]);
    }

    // ✅ وقت الدوام
    $wh = DoctorWorkingHour::where('doctor_id', $doctorId)
        ->where('weekday', $weekday)
        ->where('active', 1)
        ->first();

    if (!$wh) {
        return response()->json(['success'=>true, 'slots'=>[]]);
    }

    $workStart = Carbon::parse($date.' '.$wh->start_time);
    $workEnd   = Carbon::parse($date.' '.$wh->end_time);

    // ✅ المواعيد الموجودة (محجوز + مكتمل) في هذا اليوم
    $existing = Appointment::where('doctor_id', $doctorId)
        ->whereDate('scheduled_at', $date)
        ->whereIn('status', ['scheduled','completed'])
        ->get(['scheduled_at','duration_minutes'])
        ->map(function ($a) {
            $s = $a->scheduled_at instanceof Carbon ? $a->scheduled_at->copy() : Carbon::parse($a->scheduled_at);
            $d = (int)($a->duration_minutes ?: 30);
            $e = (clone $s)->addMinutes($d);
            return [$s, $e];
        })
        ->values();

    // ✅ توليد Slots
    $slots = [];
    $cursor = $workStart->copy();

    while ($cursor->copy()->addMinutes($duration)->lte($workEnd)) {
        $slotStart = $cursor->copy();
        $slotEnd   = $cursor->copy()->addMinutes($duration);

        // تداخل؟
        $conflict = $existing->contains(function ($range) use ($slotStart, $slotEnd) {
            [$es, $ee] = $range;
            return $es < $slotEnd && $ee > $slotStart; // overlap
        });

        if (!$conflict) {
            $slots[] = [
                'start_time' => $slotStart->format('H:i'),
                'end_time'   => $slotEnd->format('H:i'),
                'label'      => $slotStart->format('H:i').' - '.$slotEnd->format('H:i'),
            ];
        }

        $cursor->addMinutes($step);
    }

    return response()->json([
        'success' => true,
        'slots'   => $slots,
    ]);
}

    public function manageByPatient(Request $request)
    {
        $query        = $request->input('q');
        $patient      = null;
        $appointments = collect();
        $user         = Auth::user();
        $doctorId     = $user->hasRole('doctor') ? $user->doctor?->id : null;

        $doctorsQuery = Doctor::where('active',1)->orderBy('full_name');
        if ($doctorId && $user->hasRole('doctor')) $doctorsQuery->where('id',$doctorId);
        $doctors  = $doctorsQuery->get();
        $services = Service::where('active',1)->orderBy('name')->get();

        if ($query) {
            $patientQuery = Patient::where(function ($q) use ($query) {
                $q->where('full_name','like',"%{$query}%")->orWhere('phone','like',"%{$query}%");
            });

            if ($doctorId && $user->hasRole('doctor')) {
                $patientQuery->whereHas('appointments', fn($q)=>$q->where('doctor_id',$doctorId));
            }

            $patient = $patientQuery->first();
            if ($patient) {
                $appointments = Appointment::with(['doctor','service'])
                    ->where('patient_id',$patient->id)
                    ->when($doctorId && $user->hasRole('doctor'), fn($q)=>$q->where('doctor_id',$doctorId))
                    ->orderBy('scheduled_at','DESC')
                    ->get();
            }
        }

        ActivityLogger::activity('إدارة المواعيد حسب المريض - بحث: '.$query);
        return view('dashboard.appointments.manage_by_patient', compact('query','patient','appointments','doctors','services'));
    }

    public function doctorDaySchedule(Request $request)
    {
        $request->validate([
            'doctor_id' => ['nullable','exists:doctors,id'],
            'date'      => ['required','date'],
        ]);

        $user     = Auth::user();
        $date     = Carbon::parse($request->date)->toDateString();
        $doctorId = $user->hasRole('doctor') ? ($user->doctor?->id) : $request->doctor_id;

        if (! $doctorId) {
            return response()->json(['success' => true, 'appointments' => []]);
        }

        $appointments = Appointment::with('patient')
            ->where('doctor_id', $doctorId)
            ->whereDate('scheduled_at', $date)
            ->whereIn('status', ['scheduled','completed'])
            ->orderBy('scheduled_at')
            ->get()
            ->map(function ($a) {
                $start = $a->scheduled_at instanceof \Carbon\Carbon
                    ? $a->scheduled_at->copy()
                    : \Carbon\Carbon::parse($a->scheduled_at);

                $duration = (int)($a->duration_minutes ?: 30);
                $end = (clone $start)->addMinutes($duration);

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

    /* =================== CRUD =================== */

 public function storeForPatient(Request $request, $patientId)
{
    $patient = Patient::findOrFail($patientId);

    $this->validate($request, [
        'doctor_id'        => ['required','exists:doctors,id'],
        'service_id'       => ['nullable','exists:services,id'],
        'date'             => ['required','date'],
        'slot_start'       => ['required','date_format:H:i'],  // ✅ بدل time
        'duration_minutes' => ['nullable','integer','min:10','max:480'],
        'notes'            => ['nullable','string'],
    ]);

    try {
        $appointment = DB::transaction(function () use ($request, $patient) {

            $scheduled_at = $request->date.' '.$request->slot_start.':00'; // ✅
            $duration     = (int)($request->duration_minutes ?: 30);

            if (Carbon::parse($scheduled_at)->lt(now())) {
                throw new \Exception('لا يمكن الحجز لوقت ماضي.');
            }

            // داخل الدوام ومش إجازة
            $this->ensureWithinDoctorSchedule((int)$request->doctor_id, $scheduled_at, $duration);

            // منع التداخل
            $newStart = Carbon::parse($scheduled_at);
            $newEnd   = (clone $newStart)->addMinutes($duration);

            $conflict = Appointment::where('doctor_id', (int)$request->doctor_id)
                ->whereDate('scheduled_at', $newStart->toDateString())
                ->whereIn('status', ['scheduled','completed'])
                ->get()
                ->contains(function ($a) use ($newStart, $newEnd) {
                    $existStart = $a->scheduled_at instanceof Carbon ? $a->scheduled_at->copy() : Carbon::parse($a->scheduled_at);
                    $existEnd   = (clone $existStart)->addMinutes((int)($a->duration_minutes ?: 30));
                    return $existStart < $newEnd && $existEnd > $newStart;
                });

            if ($conflict) {
                throw new \Exception('لا يمكن حجز هذا الموعد، يوجد تداخل مع مواعيد أخرى لنفس الطبيب.');
            }

            return Appointment::create([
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

        // event(new AppointmentBooked($appointment)); // لو عندك

        Alert::success('تم حجز الموعد للمريض بنجاح');
        return redirect()->route('appointments.manageByPatient', ['q'=>$patient->phone ?? $patient->full_name]);

    } catch (\Exception $e) {
        Alert::warning($e->getMessage());
        return back()->withInput();
    }
}


    public function cancel(Request $request, $id)
    {
        try { $appointment_id = decrypt($id); }
        catch (\Throwable $e) { if (ctype_digit($id)) $appointment_id = (int)$id; else abort(404,'معرّف غير صالح.'); }

        $appointment = Appointment::findOrFail($appointment_id);
        $this->ensureDoctorOwnsAppointment($appointment);

        $request->validate(['cancel_reason'=>['nullable','string','max:255']]);

        try {
            DB::transaction(function () use ($appointment, $request) {
                $appointment->status         = 'cancelled';
                $appointment->cancel_reason  = $request->cancel_reason ?: 'تم الإلغاء من قبل المستخدم.';
                $appointment->no_show_reason = null;
                $appointment->cancelled_by   = Auth::id();
                $appointment->save();
            });

            // 🔔 إشعار إلغاء
            event(new AppointmentCancelled($appointment));

            Alert::success('تم إلغاء الموعد (ملغى)');
            ActivityLogger::activity($appointment->id.': إلغاء موعد');
            return back();

        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity($appointment->id.': فشل إلغاء موعد');
            return back()->withInput();
        }
    }

    public function quickStatus(Request $request, $id)
    {
        // فك التشفير بأمان + fallback للرقم المباشر
        try {
            $appointment_id = decrypt($id);
        } catch (\Throwable $e) {
            if (ctype_digit($id)) $appointment_id = (int) $id;
            else abort(404,'معرّف غير صالح.');
        }

        $appointment = Appointment::with('patient')->findOrFail($appointment_id);
        $this->ensureDoctorOwnsAppointment($appointment);

        $request->validate([
            'status' => ['required','in:completed,no_show'],
            'reason' => ['nullable','string','max:255'],
        ]);

        try {
            DB::transaction(function () use ($request, $appointment) {
                $newStatus = $request->status;

                if (! in_array($appointment->status, ['scheduled','confirmed','booked','pending'])) {
                    throw new \Exception('لا يمكن تغيير حالة هذا الموعد.');
                }

                if ($newStatus === 'completed') {
                    $hasRecord = MedicalRecord::where('appointment_id', $appointment->id)->exists();
                    if (! $hasRecord) {
                        throw new \Exception('لا يمكن التحويل إلى "مكتمل" بدون سجل طبي مرتبط.');
                    }
                    $appointment->status         = 'completed';
                    $appointment->cancel_reason  = null;
                    $appointment->no_show_reason = null;
                    $appointment->cancelled_by   = null;
                }

                if ($newStatus === 'no_show') {
                    $appointment->status         = 'no_show';
                    $appointment->no_show_reason = $request->reason ?: 'لم يحضر.';
                    $appointment->cancel_reason  = null;
                    $appointment->cancelled_by   = null;
                }

                // تتبّع
                $appointment->handled_by = auth()->id();
                $appointment->status_at  = now();

                $appointment->save();
            });

            // 🔔 إشعار “تحديث” (يوقف تأثير أي تذكيرات لاحقة لأن الجوبز تفحص الحالة قبل الإرسال)
            event(new AppointmentUpdated($appointment));

            Alert::success('تم تحديث حالة الموعد.');
            ActivityLogger::activity($appointment->id . ": تحديث سريع للحالة إلى {$request->status}");
            return back();

        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            return back()->withInput();
        }
    }


public function notifyNow(Request $r, string $enc)
{
    try { $id = decrypt($enc); }
    catch (\Throwable $e) { if (ctype_digit($enc)) $id = (int)$enc; else abort(404,'معرّف غير صالح.'); }

    $a = Appointment::with(['patient','doctor','service'])->findOrFail($id);
    $this->ensureDoctorOwnsAppointment($a);

    $data = $r->validate([
        'channel' => ['required','in:sms,email,both'],
        'subject' => ['nullable','string','max:120'],
        'message' => ['nullable','string','max:500'],
    ]);

    $dt      = optional($a->scheduled_at)->format('Y-m-d H:i');
    $service = $a->service->name ?? 'خدمة';
    $doctor  = $a->doctor->full_name ?? 'الطبيب';

    $subject = $data['subject'] ?: "تنبيه بخصوص موعدك - {$dt}";
    $message = $data['message'] ?: "تأكيد/تذكير بموعدك بتاريخ {$dt} • {$service} لدى {$doctor}.";

    $sentEmail = $sentSMS = false;

    // ⬅️ مرّري mode='manual'
    if (in_array($data['channel'], ['email','both']) && !empty($a->patient?->email)) {
        dispatch(new SendAppointmentEmail($a->id, 'quick', $subject, 'manual'))->onQueue('mail');
        $sentEmail = true;
    }

    if (in_array($data['channel'], ['sms','both']) && !empty($a->patient?->phone)) {
        dispatch(new SendAppointmentSMS($a->id, $message, 'manual'))->onQueue('sms');
        $sentSMS = true;
    }

    if (! $sentEmail && ! $sentSMS) {
        return response()->json(['ok'=>false,'msg'=>'لا يوجد بريد إلكتروني أو رقم هاتف صالح للمريض.'], 422);
    }

    ActivityLogger::activity($a->id . ": Quick Notify ({$data['channel']})");
    return response()->json(['ok'=>true,'msg'=>'تم جدولة الإرسال الفوري.','channels'=>['email'=>$sentEmail,'sms'=>$sentSMS]]);
}

    public function edit($id)
    {
        try { $appointment_id = decrypt($id); }
        catch (\Throwable $e) { if (ctype_digit($id)) $appointment_id = (int)$id; else abort(404,'معرّف غير صالح.'); }

        $appointment = Appointment::with(['doctor','patient','service'])->findOrFail($appointment_id);
        $this->ensureDoctorOwnsAppointment($appointment);

        $user     = Auth::user();
        $doctorsQ = Doctor::where('active',1)->orderBy('full_name');
        if ($user->hasRole('doctor') && $user->doctor?->id) $doctorsQ->where('id',$user->doctor->id);

        $doctors  = $doctorsQ->get();
        $services = Service::where('active',1)->orderBy('name')->get();

        ActivityLogger::activity($appointment_id.': عرض صفحة تعديل موعد');
        return view('dashboard.appointments.edit', compact('appointment','doctors','services'));
    }

    public function update(Request $request, $id)
    {
        try { $appointment_id = decrypt($id); }
        catch (\Throwable $e) { if (ctype_digit($id)) $appointment_id = (int)$id; else abort(404,'معرّف غير صالح.'); }

        $appointment = Appointment::findOrFail($appointment_id);
        $this->ensureDoctorOwnsAppointment($appointment);

        $this->validate($request, [
            'doctor_id'        => ['required','exists:doctors,id'],
            'service_id'       => ['nullable','exists:services,id'],
            'date'             => ['required','date'],
            'time'             => ['required','date_format:H:i'],
            'duration_minutes' => ['nullable','integer','min:10','max:480'],
            'status'           => ['required','in:scheduled,cancelled,completed,no_show'],
            'cancel_reason'    => ['nullable','string','max:255'],
            'notes'            => ['nullable','string'],
        ], [
            'doctor_id.required'=>'الرجاء اختيار الطبيب',
            'date.required'=>'الرجاء اختيار تاريخ الموعد',
            'time.required'=>'الرجاء اختيار وقت الموعد',
            'status.in'=>'حالة الموعد غير صحيحة',
        ]);

        try {
            DB::transaction(function () use ($request, $appointment) {
                $scheduled_at = $request->date.' '.$request->time.':00';
                $duration     = $request->duration_minutes ?: 30;

                if (Carbon::parse($scheduled_at)->lt(now())) {
                    throw new \Exception('لا يمكن التعديل لوقت ماضي.');
                }

                if ($request->status === 'scheduled') {
                    $this->ensureWithinDoctorSchedule((int)$request->doctor_id, $scheduled_at, (int)$duration);
                }

                if ($request->status === 'completed') {
                    $hasRecord = MedicalRecord::where('appointment_id',$appointment->id)->exists();
                    if (! $hasRecord) throw new \Exception('لا يمكن تحويل الموعد إلى "مكتمل" بدون وجود سجل طبي مرتبط.');
                }

                $newStart = Carbon::parse($scheduled_at);
                $newEnd   = (clone $newStart)->addMinutes($duration);
                $date     = $newStart->toDateString();
                $start    = $newStart->format('H:i');
                $end      = $newEnd->format('H:i');

                $overlap = Appointment::where('doctor_id', (int)$request->doctor_id)
                    ->whereDate('scheduled_at', $date)
                    ->where('id', '!=', $appointment->id)
                    ->whereIn('status', ['scheduled','completed'])
                    ->whereRaw('(scheduled_at < ?) AND (DATE_ADD(scheduled_at, INTERVAL duration_minutes MINUTE) > ?)',
                        ["{$date} {$end}:00", "{$date} {$start}:00"])
                    ->exists();

                if ($overlap) throw new \Exception('لا يمكن حفظ التعديل: يوجد تداخل مع مواعيد أخرى لنفس الطبيب.');

                if ($appointment->scheduled_at != $scheduled_at || $appointment->duration_minutes != $duration) {
                    $appointment->rescheduled_at = now();
                    $appointment->rescheduled_by = Auth::id();
                }

                $appointment->doctor_id        = $request->doctor_id;
                $appointment->service_id       = $request->service_id;
                $appointment->scheduled_at     = $scheduled_at;
                $appointment->duration_minutes = $duration;
                $appointment->status           = $request->status;
                $appointment->notes            = $request->notes;

                $appointment->cancel_reason  = null;
                $appointment->no_show_reason = null;
                $appointment->cancelled_by   = null;

                if ($request->status === 'cancelled') {
                    $appointment->cancel_reason = $request->cancel_reason ?: 'تم الإلغاء من قبل المستخدم.';
                    $appointment->cancelled_by  = Auth::id();
                }
                if ($request->status === 'no_show') {
                    $appointment->no_show_reason = $request->cancel_reason ?: 'لم يحضر.';
                }

                $appointment->save();
            });

            // 🔔 إشعار بحسب الحالة المختارة
            $appointment->refresh();
            if ($request->status === 'cancelled') {
                event(new AppointmentCancelled($appointment));
            } else {
                event(new AppointmentUpdated($appointment));
            }

            Alert::success('تم تعديل بيانات الموعد بنجاح');
            ActivityLogger::activity($appointment_id.': تعديل موعد');

            return redirect()->route('appointments.manageByPatient', [
                'q' => $appointment->patient?->phone ?? $appointment->patient?->full_name
            ]);

        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity($appointment_id.': فشل تعديل موعد');
            return back()->withInput();
        }
    }

    public function destroy($id)
    {
        try { $appointment_id = decrypt($id); }
        catch (\Throwable $e) { if (ctype_digit($id)) $appointment_id = (int)$id; else abort(404,'معرّف غير صالح.'); }

        $appointment = Appointment::findOrFail($appointment_id);
        $this->ensureDoctorOwnsAppointment($appointment);

        try {
            DB::transaction(function () use ($appointment) {
                $appointment->delete();
            });

            Alert::success('تم حذف الموعد');
            ActivityLogger::activity($appointment->id.': حذف موعد');
            return back();

        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity($appointment->id.': فشل حذف موعد');
            return back();
        }
    }

    public function show($id)
    {
        try { $appointment_id = decrypt($id); }
        catch (\Throwable $e) {
            if (ctype_digit($id)) { $appointment_id = (int)$id; }
            else { abort(404, 'معرّف غير صالح.'); }
        }

        $appointment = Appointment::with(['doctor','patient','service','creator','canceller','rescheduler'])
            ->findOrFail($appointment_id);

        $this->ensureDoctorOwnsAppointment($appointment);

        ActivityLogger::activity($appointment_id . ': عرض بيانات موعد');

        return view('dashboard.appointments.show', compact('appointment'));
    }

    /* =================== التقويم =================== */

      public function calendarView()
    {
        $doctors = Doctor::where('active',1)->orderBy('full_name')->get();
        return view('dashboard.appointments.calendar', compact('doctors'));
    }

    public function calendar(Request $r)
    {
        $r->validate([
            'from'      => ['required','date'],
            'to'        => ['required','date','after_or_equal:from'],
            'doctor_id' => ['nullable','exists:doctors,id'],
            'status'    => ['nullable','in:scheduled,completed,cancelled,no_show'],
        ], [
            'to.after_or_equal' => 'تاريخ النهاية لازم يكون بعد أو يساوي البداية',
        ]);

        $from = Carbon::parse($r->get('from'))->startOfDay();
        $to   = Carbon::parse($r->get('to'))->endOfDay();

        // ✅ LIMIT: أقصى فترة 60 يوم (باش ما يتقلش)
        $maxDays = 60;
        $days = $from->diffInDays($to) + 1; // inclusive

        if ($days > $maxDays) {
            return response()->json([
                'success'  => false,
                'message'  => "الفترة كبيرة ({$days} يوم). اختاري فترة أقل من أو تساوي {$maxDays} يوم.",
                'max_days' => $maxDays,
                'days'     => $days,
            ], 422);
        }

        $events = Appointment::with(['patient','doctor','service'])
            ->whereBetween('scheduled_at', [$from, $to])
            ->when($r->doctor_id, fn($q)=>$q->where('doctor_id', $r->doctor_id))
            ->when($r->status, fn($q)=>$q->where('status', $r->status))
            ->orderBy('scheduled_at')
            ->get()
            ->map(function($a){
                $start = $a->scheduled_at;
                $end   = (clone $start)->addMinutes($a->duration_minutes ?: 30);

                $statusMap = [
                    'scheduled' => ['label' => 'محجوز',  'color' => '#2563eb', 'icon' => '📘'],
                    'completed' => ['label' => 'مكتمل',  'color' => '#16a34a', 'icon' => '✅'],
                    'cancelled' => ['label' => 'ملغى',   'color' => '#dc2626', 'icon' => '⛔'],
                    'no_show'   => ['label' => 'لم يحضر','color' => '#6b7280', 'icon' => '🚫'],
                ];
                $st = $statusMap[$a->status] ?? ['label'=>$a->status,'color'=>'#475569','icon'=>'•'];

                $title = trim(($a->patient->full_name ?? '-') . ' • ' . ($a->service->name ?? 'بدون خدمة'));

                return [
                    'id'     => encrypt($a->id),
                    'title'  => $title,
                    'start'  => $start->toIso8601String(),
                    'end'    => $end->toIso8601String(),
                    'status' => $a->status,
                    'extendedProps' => [
                        'status_label' => $st['label'],
                        'status_color' => $st['color'],
                        'status_icon'  => $st['icon'],
                        'doctor'  => $a->doctor?->full_name ?? '',
                        'service' => $a->service?->name ?? '',
                        'patient' => $a->patient?->full_name ?? '',
                        'phone'   => $a->patient?->phone ?? '',
                    ],
                ];
            });

        return response()->json($events);
    }


}
