<?php

namespace App\Http\Controllers\Dashbored;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\User;
use App\Models\Specialty;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RealRashid\SweetAlert\Facades\Alert;
use jeremykenedy\LaravelLogger\App\Http\Traits\ActivityLogger;

class DoctorController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:doctor-list',   ['only' => ['index','show']]);
        $this->middleware('permission:doctor-create', ['only' => ['create','store']]);
        $this->middleware('permission:doctor-edit',   ['only' => ['edit','update','toggleStatus']]);
        $this->middleware('permission:doctor-delete', ['only' => ['destroy']]);
    }

    public function index(Request $request)
    {
        ActivityLogger::activity('عرض صفحة كافة الأطباء');

        $doctors = Doctor::with(['user','specialty'])
            ->orderBy('id','DESC')
            ->paginate(10);

        return view('dashboard.doctors.index', compact('doctors'))
            ->with('i', ($request->input('page', 1) - 1) * 10);
    }

    /**
     * فورم إنشاء طبيب + يوزر جديد
     */
    public function create()
    {
        $specialties = Specialty::where('active',1)
            ->orderBy('name')
            ->get();

        return view('dashboard.doctors.create', compact('specialties'));
    }

    /**
     * تخزين Doctor + User جديد من نفس الفورم
     */
    public function store(Request $request)
    {
        $messages = [
            // User
            'username.required'         => 'الرجاء ادخال اسم المستخدم',
            'username.unique'           => 'اسم المستخدم مستخدم مسبقاً',
            'email.required'            => 'الرجاء ادخال البريد الإلكتروني',
            'email.email'               => 'صيغة البريد الإلكتروني غير صحيحة',
            'email.unique'              => 'البريد الإلكتروني مستخدم مسبقاً',
            'password.required'         => 'الرجاء ادخال كلمة المرور',
            'password.same'             => 'كلمة المرور وتأكيدها غير متطابقين',
            'confirm-password.required' => 'الرجاء تأكيد كلمة المرور',

            // Doctor
            'specialty_id.required' => 'الرجاء اختيار التخصص',
            'specialty_id.exists'   => 'التخصص المختار غير صحيح',
            'full_name.required'    => 'الرجاء ادخال اسم الطبيب',
        ];

        $this->validate($request, [
            // User
            'username'         => ['required','string','max:50','unique:users,username'],
            'email'            => ['required','string','email','max:50','unique:users,email'],
            'password'         => ['required','string','min:6','same:confirm-password'],
            'confirm-password' => ['required','string','min:6'],

            // Doctor
            'specialty_id'   => ['required','exists:specialties,id'],
            'full_name'      => ['required','string','max:120'],
            'license_number' => ['nullable','string','max:50'],
            'phone'          => ['nullable','string','max:30'],
            'notes'          => ['nullable','string'],
        ], $messages);

        try {
            DB::transaction(function () use ($request) {

                // 1) إنشاء المستخدم
                $user = new User();
                $user->username = $request->username;
                $user->email    = $request->email;
                $user->password = Hash::make($request->password);
                $user->active   = 1;
                $user->save();

                // 2) اسناد صلاحية doctor للمستخدم الجديد
                if (! $user->hasRole('doctor')) {
                    $user->assignRole('doctor');
                }

                // 3) إنشاء سجل الطبيب وربطه باليوزر
                Doctor::create([
                    'user_id'        => $user->id,
                    'specialty_id'   => $request->specialty_id,
                    'full_name'      => $request->full_name,
                    'license_number' => $request->license_number,
                    'phone'          => $request->phone,
                    'notes'          => $request->notes,
                    'active'         => 1,
                ]);
            });

            Alert::success('تم إنشاء حساب المستخدم والطبيب بنجاح');
            ActivityLogger::activity($request->full_name . ': إضافة طبيب جديد مع حساب مستخدم');
            return redirect()->route('doctors.index');

        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity('فشل إضافة طبيب جديد مع حساب مستخدم');
            return back()->withInput();
        }
    }

   public function show($id)
{
    $doctor_id = decrypt($id);

    $doctor = Doctor::with([
        'user',
        'specialty',
        'workingHours' => function ($q) {
            $q->orderBy('weekday')->orderBy('start_time');
        },
        'dayOffs' => function ($q) {
            $q->orderBy('off_date', 'desc');
        },
    ])->findOrFail($doctor_id);

    return view('dashboard.doctors.show', compact('doctor'));
}


    /**
     * عرض فورم تعديل الطبيب + عرض بيانات اليوزر (مع قابلية تعديل الإيميل فقط)
     */
    public function edit($id)
    {
        $doctor_id = decrypt($id);

        $doctor = Doctor::with(['user','specialty'])->findOrFail($doctor_id);
        $specialties = Specialty::where('active',1)->orderBy('name')->get();

        return view('dashboard.doctors.edit', compact('doctor','specialties'));
    }

    /**
     * تحديث الطبيب:
     *  - يعدّل بيانات الطبيب كاملة
     *  - يعدّل إيميل اليوزر المرتبط فقط (username/password يبقوا كما هم)
     */
    public function update(Request $request, $id)
    {
        $doctor_id = decrypt($id);

        // أولاً نجيب الدكتور + اليوزر باش نستخدم user_id في الفاليديشن
        $doctor = Doctor::with('user')->findOrFail($doctor_id);
        $user   = $doctor->user;

        $messages = [
            // User email
            'email.required' => 'الرجاء ادخال البريد الإلكتروني',
            'email.email'    => 'صيغة البريد الإلكتروني غير صحيحة',
            'email.unique'   => 'البريد الإلكتروني مستخدم مسبقاً',

            // Doctor
            'specialty_id.required' => 'الرجاء اختيار التخصص',
            'specialty_id.exists'   => 'التخصص المختار غير صحيح',
            'full_name.required'    => 'الرجاء ادخال اسم الطبيب',
        ];

        $this->validate($request, [
            // نسمح بتعديل الإيميل فقط، ونتجاهل اليوزر الحالي في الـ unique
            'email'          => ['required','string','email','max:50','unique:users,email,' . ($user?->id ?? 'NULL')],
            'specialty_id'   => ['required','exists:specialties,id'],
            'full_name'      => ['required','string','max:120'],
            'license_number' => ['nullable','string','max:50'],
            'phone'          => ['nullable','string','max:30'],
            'notes'          => ['nullable','string'],
        ], $messages);

        try {
            DB::transaction(function () use ($request, $doctor, $user) {

                // 1) تحديث الإيميل في جدول اليوزر (فقط)
                if ($user) {
                    $user->email = $request->email;
                    $user->save();
                }

                // 2) تحديث بيانات الطبيب
                $doctor->specialty_id   = $request->specialty_id;
                $doctor->full_name      = $request->full_name;
                $doctor->license_number = $request->license_number;
                $doctor->phone          = $request->phone;
                $doctor->notes          = $request->notes;
                $doctor->save();
            });

            Alert::success('تم تعديل بيانات الطبيب والبريد الإلكتروني للحساب بنجاح');
            ActivityLogger::activity($doctor_id . ': تعديل طبيب وتعديل بريد المستخدم المرتبط');
            return redirect()->route('doctors.index');

        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity($doctor_id . ': فشل تعديل طبيب');
            return back()->withInput();
        }
    }

    /**
     * حذف الطبيب + إزالة role doctor من اليوزر المرتبط
     */
    public function destroy($id)
{
    $doctor_id = decrypt($id);

    try {
        DB::transaction(function () use ($doctor_id) {
            // نجيب الدكتور مع اليوزر المرتبط به
            $doctor = Doctor::with('user')->findOrFail($doctor_id);
            $user   = $doctor->user;

            // 1) نحذف الطبيب أولاً (عشان الـ FK user_id لو فيه)
            $doctor->delete();

            // 2) لو فيه يوزر مرتبط به الطبيب → نحذفه هو وصلاحياته
            if ($user) {
                // نمسح كل الأدوار (roles) اللي عنده
                $user->syncRoles([]);
                // نحذف اليوزر نهائياً
                $user->delete();
            }
        });

        Alert::success('تم حذف الطبيب وحسابه المرتبط به بنجاح');
        ActivityLogger::activity($doctor_id . ': حذف طبيب وحساب مستخدم مرتبط به');
        return redirect()->route('doctors.index');

    } catch (\Exception $e) {
        Alert::warning($e->getMessage());
        ActivityLogger::activity($doctor_id . ': فشل حذف طبيب وحساب مستخدم');
        return back();
    }
}

    /**
     * تفعيل / تعطيل الطبيب + عكس الحالة على اليوزر
     */
    public function toggleStatus($id)
    {
        $doctor_id = decrypt($id);

        try {
            DB::transaction(function () use ($doctor_id) {
                $doctor = Doctor::with('user')->findOrFail($doctor_id);

                $doctor->active = ! $doctor->active;
                $doctor->save();

                if ($doctor->user) {
                    $doctor->user->active = $doctor->active;
                    $doctor->user->save();
                }
            });

            Alert::success('تم تغيير حالة الطبيب وحساب المستخدم المرتبط به بنجاح');
            ActivityLogger::activity($doctor_id . ': تغيير حالة طبيب وحساب مرتبط');
            return redirect()->route('doctors.index');
        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity($doctor_id . ': فشل تغيير حالة طبيب');
            return back();
        }
    }
}
