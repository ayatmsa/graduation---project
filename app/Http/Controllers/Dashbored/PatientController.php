<?php

namespace App\Http\Controllers\Dashbored;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RealRashid\SweetAlert\Facades\Alert;
use jeremykenedy\LaravelLogger\App\Http\Traits\ActivityLogger;

class PatientController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:patient-list',   ['only' => ['index','show']]);
        $this->middleware('permission:patient-create', ['only' => ['create','store']]);
        $this->middleware('permission:patient-edit',   ['only' => ['edit','update','toggleStatus']]);
        $this->middleware('permission:patient-delete', ['only' => ['destroy']]);
    }

    public function index(Request $request)
    {
        ActivityLogger::activity('عرض صفحة كافة المرضى');

        $patients = Patient::orderBy('id','DESC')->paginate(10);

        return view('dashboard.patients.index', compact('patients'))
            ->with('i', ($request->input('page', 1) - 1) * 10);
    }

    public function create()
    {
        ActivityLogger::activity('عرض صفحة إضافة مريض جديد');
        return view('dashboard.patients.create');
    }

    public function store(Request $request)
    {
        $messages = [
            'full_name.required' => 'الرجاء إدخال اسم المريض',
            'email.email'        => 'صيغة البريد الإلكتروني غير صحيحة',
            'gender.in'          => 'قيمة الجنس غير صحيحة',
        ];

        $this->validate($request, [
            'full_name'          => ['required','string','max:150'],
            'gender'             => ['nullable','in:male,female'],
            'birth_date'         => ['nullable','date'],
            'phone'              => ['nullable','string','max:30'],
            'email'              => ['nullable','string','email','max:120'],
            'medical_history'    => ['nullable','string'],
            'current_medications'=> ['nullable','string'],
            'allergies'          => ['nullable','string'],
            'general_notes'      => ['nullable','string'],
        ], $messages);

        try {
            DB::transaction(function () use ($request) {
                Patient::create([
                    'full_name'           => $request->full_name,
                    'gender'              => $request->gender,
                    'birth_date'          => $request->birth_date,
                    'phone'               => $request->phone,
                    'email'               => $request->email,
                    'medical_history'     => $request->medical_history,
                    'current_medications' => $request->current_medications,
                    'allergies'           => $request->allergies,
                    'general_notes'       => $request->general_notes,
                    'active'              => 1,
                ]);
            });

            Alert::success('تمت إضافة مريض جديد بنجاح');
            ActivityLogger::activity($request->full_name . ': إضافة مريض جديد');
            return redirect()->route('patients.index');
        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity('فشل إضافة مريض جديد');
            return back()->withInput();
        }
    }

    public function show($id)
    {
        $patient_id = decrypt($id);

        $patient = Patient::findOrFail($patient_id);

        ActivityLogger::activity($patient_id . ': عرض بيانات مريض');
        return view('dashboard.patients.show', compact('patient'));
    }

    public function edit($id)
    {
        $patient_id = decrypt($id);

        $patient = Patient::findOrFail($patient_id);

        ActivityLogger::activity($patient_id . ': عرض صفحة تعديل مريض');
        return view('dashboard.patients.edit', compact('patient'));
    }

    public function update(Request $request, $id)
    {
        $patient_id = decrypt($id);
        $patient    = Patient::findOrFail($patient_id);

        $messages = [
            'full_name.required' => 'الرجاء إدخال اسم المريض',
            'email.email'        => 'صيغة البريد الإلكتروني غير صحيحة',
            'gender.in'          => 'قيمة الجنس غير صحيحة',
        ];

        $this->validate($request, [
            'full_name'          => ['required','string','max:150'],
            'gender'             => ['nullable','in:male,female'],
            'birth_date'         => ['nullable','date'],
            'phone'              => ['nullable','string','max:30'],
            'email'              => ['nullable','string','email','max:120'],
            'medical_history'    => ['nullable','string'],
            'current_medications'=> ['nullable','string'],
            'allergies'          => ['nullable','string'],
            'general_notes'      => ['nullable','string'],
        ], $messages);

        try {
            DB::transaction(function () use ($request, $patient) {
                $patient->full_name           = $request->full_name;
                $patient->gender              = $request->gender;
                $patient->birth_date          = $request->birth_date;
                $patient->phone               = $request->phone;
                $patient->email               = $request->email;
                $patient->medical_history     = $request->medical_history;
                $patient->current_medications = $request->current_medications;
                $patient->allergies           = $request->allergies;
                $patient->general_notes       = $request->general_notes;
                $patient->save();
            });

            Alert::success('تم تعديل بيانات المريض بنجاح');
            ActivityLogger::activity($patient_id . ': تعديل بيانات مريض');
            return redirect()->route('patients.index');
        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity($patient_id . ': فشل تعديل مريض');
            return back()->withInput();
        }
    }

    public function destroy($id)
    {
        $patient_id = decrypt($id);

        try {
            DB::transaction(function () use ($patient_id) {
                $patient = Patient::findOrFail($patient_id);
                $patient->delete();
            });

            Alert::success('تم حذف المريض بنجاح');
            ActivityLogger::activity($patient_id . ': حذف مريض');
            return redirect()->route('patients.index');
        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity($patient_id . ': فشل حذف مريض');
            return back();
        }
    }

    public function toggleStatus($id)
    {
        $patient_id = decrypt($id);

        try {
            DB::transaction(function () use ($patient_id) {
                $patient = Patient::findOrFail($patient_id);
                $patient->active = ! $patient->active;
                $patient->save();
            });

            Alert::success('تم تغيير حالة المريض بنجاح');
            ActivityLogger::activity($patient_id . ': تغيير حالة مريض');
            return redirect()->route('patients.index');
        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity($patient_id . ': فشل تغيير حالة مريض');
            return back();
        }
    }
}
