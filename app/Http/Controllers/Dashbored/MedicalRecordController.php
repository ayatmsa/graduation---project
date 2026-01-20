<?php

namespace App\Http\Controllers\Dashbored;

use App\Http\Controllers\Controller;
use App\Models\MedicalRecord;
use App\Models\DentalProcedure;
use App\Models\PatientAttachment;
use App\Models\Patient;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\Doctor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RealRashid\SweetAlert\Facades\Alert;
use jeremykenedy\LaravelLogger\App\Http\Traits\ActivityLogger;
use Barryvdh\DomPDF\Facade\Pdf; // ← مهم للطباعة PDF

class MedicalRecordController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:medical-record-list',   ['only' => ['index','show','print']]);
        $this->middleware('permission:medical-record-create', ['only' => ['create','store']]);
        $this->middleware('permission:medical-record-edit',   ['only' => ['edit','update']]);
        $this->middleware('permission:medical-record-delete', ['only' => ['destroy']]);
    }

    /**
     * قائمة السجلات الطبية + فلترة
     */
public function index(Request $request)
{
    $user = Auth::user();

    $query = MedicalRecord::with([
        'patient',
        'doctor',
        'appointment',
    ])->orderBy('created_at','DESC');

    // 👨‍⚕️ لو دكتور → يشوف غير سجلاته
    if ($user->hasRole('doctor') && $user->doctor) {
        $query->where('doctor_id', $user->doctor->id);
    }

    // 🔍 بحث باسم المريض (جزء من الاسم)
    if ($request->filled('patient_name')) {
        $name = trim($request->patient_name);

        $query->whereHas('patient', function ($q) use ($name) {
            $q->where('full_name', 'like', "%{$name}%");
            // لو عندك first_name / last_name:
            // ->orWhere('first_name', 'like', "%{$name}%")
            // ->orWhere('last_name', 'like', "%{$name}%");
        });
    }

    // 🔍 فلتر الدكتور (يطلع غير لغير الأطباء، لكن هنا نخليها عادي)
    if ($request->filled('doctor_id')) {
        $query->where('doctor_id', $request->doctor_id);
    }

    // 🔍 فلتر نوع السجل
    if ($request->filled('record_type')) {
        $query->where('record_type', $request->record_type);
    }

    // 🔍 من تاريخ
    if ($request->filled('date_from')) {
        $query->whereDate('created_at', '>=', $request->date_from);
    }

    // 🔍 إلى تاريخ
    if ($request->filled('date_to')) {
        $query->whereDate('created_at', '<=', $request->date_to);
    }

    $records = $query->paginate(15)->appends($request->query());

    // عشان فلتر الدكاترة في الـ view
    $doctors = Doctor::orderBy('full_name')->get();

    ActivityLogger::activity('عرض قائمة السجلات الطبية مع فلترة');

    return view('dashboard.medical_records.index', [
        'records' => $records,
        'doctors' => $doctors,
        'i'       => ($request->input('page', 1) - 1) * 15,
    ]);
}



    /**
     * فورم إضافة سجل طبي جديد
     */
   public function create(Request $request)
    {
        $patient     = null;
        $appointment = null;

        if ($request->filled('patient_id')) {
            $patient = Patient::findOrFail($request->patient_id);
        }

        if ($request->filled('appointment_id')) {
            $appointment = Appointment::with('patient','doctor')->findOrFail($request->appointment_id);
            $patient     = $patient ?: $appointment->patient;
        }

        $services = Service::where('active', 1)->orderBy('name')->get();
        $doctors  = Doctor::orderBy('full_name')->get();

        // ✅ JSON جاهز للـ View (يحل مشكلة Unclosed '[')
        $servicesJson = $services->map(function ($s) {
            return [
                'id'    => $s->id,
                'name'  => $s->name,
                'price' => (float)($s->default_price  ?? 0),
            ];
        })->values()->toArray();

        ActivityLogger::activity('عرض صفحة إضافة سجل طبي جديد');

        return view('dashboard.medical_records.create', compact(
            'patient',
            'appointment',
            'services',
            'servicesJson',
            'doctors'
        ));
    }

    public function store(Request $request)
    {
        $messages = [
            'patient_id.required' => 'الرجاء اختيار المريض',
            'patient_id.exists'   => 'المريض المحدد غير موجود',

            'doctor_id.required'  => 'الرجاء اختيار الطبيب المسؤول',
            'doctor_id.exists'    => 'الطبيب المحدد غير موجود',

            'appointment_id.exists'=> 'الموعد المحدد غير موجود',

            'procedures.*.tooth_number.required' => 'الرجاء إدخال رقم السن لكل إجراء',
        ];

        $this->validate($request, [
            'patient_id'      => ['required','exists:patients,id'],
            'doctor_id'       => ['required','exists:doctors,id'],
            'appointment_id'  => ['nullable','exists:appointments,id'],
            'record_type'     => ['nullable','string','max:50'],
            'chief_complaint' => ['nullable','string'],
            'diagnosis'       => ['nullable','string'],
            'treatment_plan'  => ['nullable','string'],
            'notes'           => ['nullable','string'],
            'next_visit_date' => ['nullable','date'],

            'procedures'                         => ['nullable','array'],
            'procedures.*.tooth_number'          => ['required_with:procedures.*','string','max:10'],
            'procedures.*.tooth_surface'         => ['nullable','string','max:20'],
            'procedures.*.service_id'            => ['nullable','exists:services,id'],
            'procedures.*.status'                => ['nullable','in:planned,in_progress,done,cancelled'],
            'procedures.*.amount'                => ['nullable','numeric','min:0'],
            'procedures.*.discount'              => ['nullable','numeric','min:0'],
            'procedures.*.total'                 => ['nullable','numeric','min:0'],
            'procedures.*.notes'                 => ['nullable','string'],

            'attachments'                        => ['nullable','array'],
            'attachments.*.file'                 => ['nullable','file','mimes:jpg,jpeg,png,pdf,doc,docx','max:5120'],
            'attachments.*.type'                 => ['nullable','in:xray,photo,report,lab,other'],
            'attachments.*.notes'                => ['nullable','string'],
        ], $messages);

        try {
            DB::transaction(function () use ($request) {

                $user      = Auth::user();
                $patientId = (int)$request->patient_id;

                // ✅ doctor_id priority
                $doctorId = (int)$request->doctor_id;

                if ($user->hasRole('doctor') && $user->doctor) {
                    $doctorId = (int)$user->doctor->id;
                }

                $appointment = null;
                if ($request->filled('appointment_id')) {
                    $appointment = Appointment::with('doctor')->find($request->appointment_id);
                    if ($appointment && $appointment->doctor_id) {
                        $doctorId = (int)$appointment->doctor_id;
                    }
                }

                if (!$doctorId) {
                    throw new \Exception('لا يمكن حفظ السجل الطبي بدون تحديد طبيب مسؤول.');
                }

                $record = MedicalRecord::create([
                    'patient_id'      => $patientId,
                    'doctor_id'       => $doctorId,
                    'appointment_id'  => $request->appointment_id,
                    'record_type'     => $request->record_type ?: 'dental',
                    'chief_complaint' => $request->chief_complaint,
                    'diagnosis'       => $request->diagnosis,
                    'treatment_plan'  => $request->treatment_plan,
                    'notes'           => $request->notes,
                    'next_visit_date' => $request->next_visit_date,
                    'created_by'      => $user->id,
                ]);

                // ✅ appointment completed (if not cancelled)
                if ($record->appointment_id) {
                    $appointment = $appointment ?: Appointment::find($record->appointment_id);
                    if ($appointment && $appointment->status !== 'cancelled') {
                        $appointment->status = 'completed';
                        $appointment->save();
                    }
                }

                // ✅ preload service prices (server-side)
                $serviceIds = collect($request->procedures ?: [])
                    ->pluck('service_id')->filter()->unique()->values();

                $servicePrices = Service::whereIn('id', $serviceIds)->pluck('default_price', 'id');

                // ✅ Dental procedures
                if (is_array($request->procedures)) {
                    foreach ($request->procedures as $proc) {
                        $tooth = trim((string)($proc['tooth_number'] ?? ''));
                        if ($tooth === '') continue;

                        $serviceId = !empty($proc['service_id']) ? (int)$proc['service_id'] : null;
                        $dbPrice   = $serviceId ? (float)($servicePrices[$serviceId] ?? 0) : 0.0;

                        $amount = (isset($proc['amount']) && $proc['amount'] !== '' && $proc['amount'] !== null)
                            ? (float)$proc['amount']
                            : $dbPrice;

                        $discount = (isset($proc['discount']) && $proc['discount'] !== '' && $proc['discount'] !== null)
                            ? (float)$proc['discount']
                            : 0.0;

                        // tax is UI-only => server total = amount - discount
                        $total = (isset($proc['total']) && $proc['total'] !== '' && $proc['total'] !== null)
                            ? (float)$proc['total']
                            : max(0, ($amount - $discount));

                        DentalProcedure::create([
                            'medical_record_id' => $record->id,
                            'tooth_number'      => $tooth,
                            'tooth_surface'     => $proc['tooth_surface'] ?? null,
                            'service_id'        => $serviceId,
                            'status'            => $proc['status'] ?? 'done',
                            'amount'            => $amount,
                            'discount'          => $discount,
                            'total'             => $total,
                            'notes'             => $proc['notes'] ?? null,
                        ]);
                    }
                }

                // ✅ attachments
                if (is_array($request->attachments)) {
                    foreach ($request->attachments as $att) {
                        if (!isset($att['file']) || !$att['file']) continue;

                        $file = $att['file'];
                        $path = $file->store('patient_attachments', 'public');

                        PatientAttachment::create([
                            'patient_id'        => $patientId,
                            'medical_record_id' => $record->id,
                            'appointment_id'    => $record->appointment_id,
                            'type'              => $att['type'] ?? 'xray',
                            'file_path'         => $path,
                            'original_name'     => $file->getClientOriginalName(),
                            'mime_type'         => $file->getClientMimeType(),
                            'size_in_bytes'     => $file->getSize(),
                            'notes'             => $att['notes'] ?? null,
                            'uploaded_by'       => $user->id,
                        ]);
                    }
                }

                ActivityLogger::activity($record->id . ': إضافة سجل طبي جديد');
            });

            Alert::success('تم حفظ السجل الطبي بنجاح');
            return redirect()->route('patients.show', encrypt($request->patient_id));

        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity('فشل إضافة سجل طبي جديد');
            return back()->withInput();
        }
    }


    /**
     * عرض سجل طبي
     */
    public function show($id)
    {
        $recordId = decrypt($id);

        $record = MedicalRecord::with([
            'patient',
            'doctor',
            'appointment',
            'procedures.service',
            'attachments',
        ])->findOrFail($recordId);

        $this->ensureDoctorCanAccessRecord($record);

        ActivityLogger::activity($recordId . ': عرض سجل طبي');

        return view('dashboard.medical_records.show', [
            'medicalRecord' => $record,
        ]);
    }

    /**
     * طباعة / PDF لسجل طبي
     */
       /**
     */
    public function print($id)
    {
        $recordId = decrypt($id);

        $record = MedicalRecord::with([
            'patient',
            'doctor',
            'appointment',
            'procedures.service',
            'attachments',
        ])->findOrFail($recordId);

        $this->ensureDoctorCanAccessRecord($record);

        ActivityLogger::activity($recordId . ': عرض صفحة طباعة سجل طبي');

        return view('dashboard.medical_records.print', [
            'record' => $record,
        ]);
    }


    /**
     * تعديل سجل طبي
     */
    public function edit($id)
    {
        $recordId = decrypt($id);

        $record = MedicalRecord::with([
            'patient',
            'doctor',
            'appointment',
            'procedures.service',
            'attachments',
        ])->findOrFail($recordId);

        $this->ensureDoctorCanAccessRecord($record);

        $services = Service::where('active',1)->orderBy('name')->get();
        $doctors  = Doctor::orderBy('full_name')->get();

        ActivityLogger::activity($recordId . ': عرض صفحة تعديل سجل طبي');

        return view('dashboard.medical_records.edit', [
            'medicalRecord' => $record,
            'services'      => $services,
            'doctors'       => $doctors,
        ]);
    }

    /**
     * تحديث سجل طبي
     */
    public function update(Request $request, $id)
    {
        $recordId = decrypt($id);

        $record = MedicalRecord::with(['procedures','attachments'])->findOrFail($recordId);
        $this->ensureDoctorCanAccessRecord($record);

        $messages = [
            'patient_id.required' => 'الرجاء اختيار المريض',
            'patient_id.exists'   => 'المريض المحدد غير موجود',

            'doctor_id.required'  => 'الرجاء اختيار الطبيب المسؤول',
            'doctor_id.exists'    => 'الطبيب المحدد غير موجود',
        ];

        $this->validate($request, [
            'patient_id'      => ['required','exists:patients,id'],
            'doctor_id'       => ['required','exists:doctors,id'],
            'appointment_id'  => ['nullable','exists:appointments,id'],
            'record_type'     => ['nullable','string','max:50'],
            'chief_complaint' => ['nullable','string'],
            'diagnosis'       => ['nullable','string'],
            'treatment_plan'  => ['nullable','string'],
            'notes'           => ['nullable','string'],
            'next_visit_date' => ['nullable','date'],

            'procedures'                         => ['nullable','array'],
            'procedures.*.tooth_number'         => ['required_with:procedures.*','string','max:10'],
            'procedures.*.tooth_surface'        => ['nullable','string','max:20'],
            'procedures.*.service_id'           => ['nullable','exists:services,id'],
            'procedures.*.status'               => ['nullable','in:planned,in_progress,done,cancelled'],
            'procedures.*.amount'               => ['nullable','numeric','min:0'],
            'procedures.*.discount'             => ['nullable','numeric','min:0'],
            'procedures.*.total'                => ['nullable','numeric','min:0'],

            'attachments'                       => ['nullable','array'],
            'attachments.*.file'                => ['nullable','file','mimes:jpg,jpeg,png,pdf,doc,docx','max:5120'],
            'attachments.*.type'                => ['nullable','in:xray,photo,report,lab,other'],
            'attachments.*.notes'               => ['nullable','string'],
        ], $messages);

        try {
            DB::transaction(function () use ($request, $record, $recordId) {

                $user = Auth::user();

                // تحديد الطبيب المسؤول
                $doctorId = $request->doctor_id;

                if ($user->hasRole('doctor') && $user->doctor) {
                    $doctorId = $user->doctor->id;
                }

                if ($request->filled('appointment_id')) {
                    $appointment = Appointment::find($request->appointment_id);
                    if ($appointment && $appointment->doctor_id) {
                        $doctorId = $appointment->doctor_id;
                    }
                }

                if (!$doctorId) {
                    throw new \Exception('لا يمكن حفظ السجل الطبي بدون تحديد طبيب مسؤول.');
                }

                // تحديث السجل الرئيسي
                $record->patient_id      = $request->patient_id;
                $record->doctor_id       = $doctorId;
                $record->appointment_id  = $request->appointment_id;
                $record->record_type     = $request->record_type ?: 'dental';
                $record->chief_complaint = $request->chief_complaint;
                $record->diagnosis       = $request->diagnosis;
                $record->treatment_plan  = $request->treatment_plan;
                $record->notes           = $request->notes;
                $record->next_visit_date = $request->next_visit_date;
                $record->save();

                // حذف كل الإجراءات القديمة وإعادة إدخال الجديدة
                $record->procedures()->delete();

                if (is_array($request->procedures)) {
                    foreach ($request->procedures as $proc) {
                        if (empty($proc['tooth_number'])) {
                            continue;
                        }

                        DentalProcedure::create([
                            'medical_record_id' => $record->id,
                            'tooth_number'      => $proc['tooth_number'],
                            'tooth_surface'     => $proc['tooth_surface'] ?? null,
                            'service_id'        => $proc['service_id'] ?? null,
                            'status'            => $proc['status'] ?? 'done',
                            'amount'            => $proc['amount'] ?? null,
                            'discount'          => $proc['discount'] ?? 0,
                            'total'             => $proc['total'] ?? null,
                            'notes'             => $proc['notes'] ?? null,
                        ]);
                    }
                }

                // مرفقات جديدة فقط
                if ($request->has('attachments')) {
                    foreach ($request->attachments as $att) {
                        if (!isset($att['file']) || !$att['file']) {
                            continue;
                        }

                        $file = $att['file'];
                        $path = $file->store('patient_attachments', 'public');

                        PatientAttachment::create([
                            'patient_id'        => $record->patient_id,
                            'medical_record_id' => $record->id,
                            'appointment_id'    => $record->appointment_id,
                            'type'              => $att['type'] ?? 'xray',
                            'file_path'         => $path,
                            'original_name'     => $file->getClientOriginalName(),
                            'mime_type'         => $file->getClientMimeType(),
                            'size_in_bytes'     => $file->getSize(),
                            'notes'             => $att['notes'] ?? null,
                            'uploaded_by'       => $user->id,
                        ]);
                    }
                }

                ActivityLogger::activity($recordId . ': تعديل سجل طبي');
            });

            Alert::success('تم تعديل السجل الطبي بنجاح');

            return redirect()->route('medical-records.show', encrypt($record->id));

        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity($recordId . ': فشل تعديل سجل طبي');
            return back()->withInput();
        }
    }

    /**
     * حذف سجل طبي
     */
    public function destroy($id)
    {
        $recordId = decrypt($id);

        try {
            DB::transaction(function () use ($recordId) {
                $record    = MedicalRecord::with(['procedures','attachments'])->findOrFail($recordId);
                $patientId = $record->patient_id;

                $this->ensureDoctorCanAccessRecord($record);

                $record->procedures()->delete();
                $record->attachments()->delete();
                $record->delete();

                ActivityLogger::activity($recordId . ': حذف سجل طبي');

                session()->flash('medical_record_deleted_patient_id', $patientId);
            });

            Alert::success('تم حذف السجل الطبي بنجاح');

            if ($pid = session('medical_record_deleted_patient_id')) {
                return redirect()->route('patients.show', encrypt($pid));
            }

            return redirect()->route('medical-records.index');

        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity($recordId . ': فشل حذف سجل طبي');
            return back();
        }
    }

    /**
     * حماية إضافية: الدكتور يشوف غير سجلاته
     */
    private function ensureDoctorCanAccessRecord(MedicalRecord $record): void
    {
        $user = Auth::user();

        if ($user->hasRole('doctor') && $user->doctor) {
            if ($record->doctor_id !== $user->doctor->id) {
                abort(403, 'غير مسموح لك بالوصول إلى هذا السجل الطبي');
            }
        }
    }
}
