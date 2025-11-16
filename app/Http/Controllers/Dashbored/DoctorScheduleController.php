<?php

namespace App\Http\Controllers\Dashbored;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\DoctorWorkingHour;
use App\Models\DoctorDayOff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RealRashid\SweetAlert\Facades\Alert;
use jeremykenedy\LaravelLogger\App\Http\Traits\ActivityLogger;

class DoctorScheduleController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:doctor-schedule-manage');
    }

    public function edit($id)
    {
        $doctor_id = decrypt($id);
        $doctor = Doctor::with(['workingHours','dayOffs'])->findOrFail($doctor_id);

        $workingHours = $doctor->workingHours()->orderBy('weekday')->get();
        $dayOffs      = $doctor->dayOffs()->orderBy('off_date','DESC')->get();

        $weekdays = [
            0 => 'الأحد',
            1 => 'الإثنين',
            2 => 'الثلاثاء',
            3 => 'الأربعاء',
            4 => 'الخميس',
            5 => 'الجمعة',
            6 => 'السبت',
        ];

        ActivityLogger::activity("عرض جدول دوام الطبيب ID={$doctor_id}");

        return view('dashboard.doctors.schedule', compact(
            'doctor',
            'workingHours',
            'dayOffs',
            'weekdays'
        ));
    }

    public function storeWorkingHour(Request $request, $id)
    {
        $doctor_id = decrypt($id);

        $messages = [
            'weekday.required'    => 'الرجاء اختيار اليوم',
            'start_time.required' => 'الرجاء إدخال وقت البداية',
            'end_time.required'   => 'الرجاء إدخال وقت النهاية',
        ];

        $this->validate($request, [
            'weekday'    => ['required','integer','min:0','max:6'],
            'start_time' => ['required','date_format:H:i'],
            'end_time'   => ['required','date_format:H:i','after:start_time'],
        ], $messages);

        try {
            DB::transaction(function () use ($request, $doctor_id) {

                $exists = DoctorWorkingHour::where('doctor_id', $doctor_id)
                    ->where('weekday', $request->weekday)
                    ->exists();

                if ($exists) {
                    throw new \Exception('يوجد دوام محدد لهذا اليوم مسبقاً، يمكنك تعديله بدلاً من الإضافة.');
                }

                DoctorWorkingHour::create([
                    'doctor_id'  => $doctor_id,
                    'weekday'    => $request->weekday,
                    'start_time' => $request->start_time,
                    'end_time'   => $request->end_time,
                    'active'     => 1,
                ]);
            });

            Alert::success('تمت إضافة وقت الدوام بنجاح');
            ActivityLogger::activity($doctor_id . ': إضافة وقت دوام لطبيب');
            return back();

        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity($doctor_id . ': فشل إضافة وقت دوام لطبيب');
            return back()->withInput();
        }
    }

    public function updateWorkingHour(Request $request, $doctorId, $scheduleId)
    {
        $doctor_id   = decrypt($doctorId);
        $schedule_id = decrypt($scheduleId);

        $messages = [
            'start_time.required' => 'الرجاء إدخال وقت البداية',
            'end_time.required'   => 'الرجاء إدخال وقت النهاية',
        ];

        $this->validate($request, [
            'start_time' => ['required','date_format:H:i'],
            'end_time'   => ['required','date_format:H:i','after:start_time'],
            'active'     => ['nullable','boolean'],
        ], $messages);

        try {
            DB::transaction(function () use ($request, $doctor_id, $schedule_id) {
                $hour = DoctorWorkingHour::where('doctor_id', $doctor_id)
                    ->findOrFail($schedule_id);

                $hour->start_time = $request->start_time;
                $hour->end_time   = $request->end_time;
                $hour->active     = $request->has('active') ? (bool)$request->active : $hour->active;
                $hour->save();
            });

            Alert::success('تم تعديل وقت الدوام بنجاح');
            ActivityLogger::activity($doctor_id . ': تعديل وقت دوام لطبيب');
            return back();

        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity($doctor_id . ': فشل تعديل وقت دوام لطبيب');
            return back()->withInput();
        }
    }

    public function destroyWorkingHour($doctorId, $scheduleId)
    {
        $doctor_id   = decrypt($doctorId);
        $schedule_id = decrypt($scheduleId);

        try {
            DB::transaction(function () use ($doctor_id, $schedule_id) {
                $hour = DoctorWorkingHour::where('doctor_id', $doctor_id)
                    ->findOrFail($schedule_id);
                $hour->delete();
            });

            Alert::success('تم حذف وقت الدوام بنجاح');
            ActivityLogger::activity($doctor_id . ': حذف وقت دوام لطبيب');
            return back();

        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity($doctor_id . ': فشل حذف وقت دوام لطبيب');
            return back();
        }
    }

    public function storeDayOff(Request $request, $id)
    {
        $doctor_id = decrypt($id);

        $messages = [
            'off_date.required' => 'الرجاء اختيار تاريخ الإجازة',
        ];

        $this->validate($request, [
            'off_date' => ['required','date'],
            'reason'   => ['nullable','string','max:255'],
        ], $messages);

        try {
            DB::transaction(function () use ($request, $doctor_id) {
                $exists = DoctorDayOff::where('doctor_id', $doctor_id)
                    ->where('off_date', $request->off_date)
                    ->exists();

                if ($exists) {
                    throw new \Exception('هذه الإجازة مسجّلة مسبقاً لهذا الطبيب.');
                }

                DoctorDayOff::create([
                    'doctor_id' => $doctor_id,
                    'off_date'  => $request->off_date,
                    'reason'    => $request->reason,
                ]);
            });

            Alert::success('تمت إضافة الإجازة للطبيب بنجاح');
            ActivityLogger::activity($doctor_id . ': إضافة يوم إجازة لطبيب');
            return back();

        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity($doctor_id . ': فشل إضافة يوم إجازة لطبيب');
            return back()->withInput();
        }
    }

    public function destroyDayOff($doctorId, $dayOffId)
    {
        $doctor_id = decrypt($doctorId);
        $dayoff_id = decrypt($dayOffId);

        try {
            DB::transaction(function () use ($doctor_id, $dayoff_id) {
                $dayOff = DoctorDayOff::where('doctor_id', $doctor_id)
                    ->findOrFail($dayoff_id);
                $dayOff->delete();
            });

            Alert::success('تم حذف يوم الإجازة بنجاح');
            ActivityLogger::activity($doctor_id . ': حذف يوم إجازة لطبيب');
            return back();

        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity($doctor_id . ': فشل حذف يوم إجازة لطبيب');
            return back();
        }
    }
}
