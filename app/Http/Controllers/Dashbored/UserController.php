<?php

namespace App\Http\Controllers\Dashbored;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RealRashid\SweetAlert\Facades\Alert;
use Spatie\Permission\Models\Role;
use jeremykenedy\LaravelLogger\App\Http\Traits\ActivityLogger;

class UserController extends Controller
{
    use ActivityLogger;

    public function __construct()
    {
        $this->middleware('permission:user-list|user-create|user-edit|user-delete|user-changestatus', ['only' => ['index']]);
        $this->middleware('permission:user-create', ['only' => ['create','store']]);
        $this->middleware('permission:user-edit',   ['only' => ['edit','update']]);
        $this->middleware('permission:user-delete', ['only' => ['destroy']]);
        $this->middleware('permission:user-changestatus', ['only' => ['changeStatus']]);

        // ✅ لو تبي تقيّدي عرض البروفايل:
        // $this->middleware('permission:user-list', ['only' => ['profile']]);
    }

    /* ================= Helpers ================= */

    private function decryptId(string $enc): int
    {
        try {
            return (int) decrypt($enc);
        } catch (\Throwable $e) {
            if (ctype_digit($enc)) return (int) $enc;
            abort(404, 'معرّف غير صالح.');
        }
    }

    /* ================= Profile ================= */

    public function profile($id)
    {
        $userId = $this->decryptId((string)$id);

        $user = User::with([
            'roles',
            'doctor.specialty',
            'doctor.workingHours',
            'doctor.dayOffs',
        ])->findOrFail($userId);

        $doctorAppointments = collect();
        if ($user->doctor) {
            $doctorAppointments = $user->doctor->appointments()
                ->with(['patient:id,full_name,phone', 'service:id,name'])
                ->latest('scheduled_at')
                ->take(10)
                ->get();
        }

        ActivityLogger::activity($userId . ': عرض الملف الشخصي');
        return view('dashboard.users.profile', compact('user','doctorAppointments'));
    }

    /* ================= Upload Profile Image ================= */

    public function ImageUploadStore(Request $request)
    {
        $request->validate([
            'personal_image' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        try {
            DB::transaction(function () use ($request) {
                $user = User::findOrFail(Auth::id());

                $path = $request->file('personal_image')
                    ->store('users/'.Auth::user()->username, 'public');

                if ($user->image && Storage::disk('public')->exists($user->image)) {
                    Storage::disk('public')->delete($user->image);
                }

                $user->image = $path;
                $user->save();
            });

            Alert::success('تمت عملية تحميل الصورة بنجاح');
            ActivityLogger::activity(Auth::id().": تم تحميل الصورة الشخصية");
            return back();
        } catch (\Throwable $e) {
            report($e);
            Alert::warning('فشل رفع الصورة: '.$e->getMessage());
            ActivityLogger::activity(Auth::id().": فشل تحميل الصورة الشخصية");
            return back();
        }
    }

    /* ================= CRUD Users ================= */

    public function index(Request $request)
    {
        ActivityLogger::activity('عرض صفحة كافة المستخدمين');
        $data = User::where('id','!=',auth()->id())->orderBy('id','DESC')->paginate(10);
        return view('dashboard.users.index', compact('data'))
            ->with('i', ($request->input('page', 1) - 1) * 10);
    }

    public function create()
    {
        $roles = Role::pluck('name','name')->all();
        return view('dashboard.users.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $messages = [
            'username.required' => 'الرجاء ادخل اسم المستخدم',
            'email.required'    => 'الرجاء ادخل البريد الإلكتروني',
            'email.unique'      => 'البريد الإلكتروني مستخدم مسبقا',
            'password.required' => 'الرجاء ادخل كلمة المرور',
            'password.same'     => 'كلمة المرور وتاكيد كلمة المرور غير متطابقتين',
            'roles.required'    => 'الرجاء تحديد صلاحيات المستخدم',
        ];

        $this->validate($request, [
            'username' => ['required','string','max:50','unique:users,username'],
            'email'    => ['required','string','email','max:50','unique:users,email'],
            'password' => ['required','string','min:6','same:confirm-password'],
            'roles'    => ['required'],
        ], $messages);

        try {
            DB::transaction(function () use ($request) {
                $user = new User();
                $user->username = $request->username;
                $user->email    = $request->email;
                $user->password = Hash::make($request->password);
                $user->active   = 1;
                $user->save();

                $user->assignRole($request->input('roles'));
            });

            Alert::success('تمت عملية إضافة مستخدم بنجاح');
            ActivityLogger::activity($request->username . ': إضافة مستخدم جديد');
            return redirect()->route('users.index');
        } catch (\Throwable $e) {
            report($e);
            Alert::warning('فشل الإضافة: '.$e->getMessage());
            ActivityLogger::activity($request->username . ': فشل إضافة مستخدم جديد');
            return back()->withInput();
        }
    }

    public function show($id)
    {
        $user_id = $this->decryptId((string)$id);
        $user = User::findOrFail($user_id);
        return view('dashboard.users.show', compact('user'));
    }

    public function edit($id)
    {
        $user_id = $this->decryptId((string)$id);
        $user = User::findOrFail($user_id);
        $roles = Role::pluck('name','name')->all();
        $userRole = $user->roles->pluck('name','name')->all();
        return view('dashboard.users.edit', compact('user','roles','userRole'));
    }

    public function update(Request $request, $id)
    {
        $user_id = $this->decryptId((string)$id);

        $messages = [
            'username.required' => 'الرجاء ادخل اسم المستخدم',
            'email.required'    => 'الرجاء ادخل البريد الإلكتروني',
            'email.unique'      => 'البريد الإلكتروني مستخدم مسبقا',
            'roles.required'    => 'الرجاء تحديد صلاحيات المستخدم',
        ];

        $this->validate($request, [
            'username' => ['required','string','max:50','unique:users,username,'.$user_id],
            'email'    => ['required','string','email','max:50','unique:users,email,'.$user_id],
            'password' => ['nullable','string','min:6','same:confirm-password'],
            'roles'    => ['required'],
        ], $messages);

        try {
            DB::transaction(function () use ($request, $user_id) {
                $user = User::findOrFail($user_id);

                $user->username = $request->username;
                $user->email    = $request->email;
                if ($request->filled('password')) {
                    $user->password = Hash::make($request->password);
                }
                $user->save();

                $user->syncRoles($request->input('roles'));
            });

            Alert::success('تمت عملية تعديل بيانات مستخدم بنجاح');
            ActivityLogger::activity($user_id . ': تعديل مستخدم');
            return redirect()->route('users.index');
        } catch (\Throwable $e) {
            report($e);
            Alert::warning('فشل التعديل: '.$e->getMessage());
            ActivityLogger::activity($user_id . ': فشل تعديل مستخدم');
            return back()->withInput();
        }
    }

    public function destroy($id)
    {
        $user_id = $this->decryptId((string)$id);

        if ($user_id == auth()->id()) {
            Alert::warning('لا يمكنك حذف حسابك.');
            return back();
        }

        try {
            DB::transaction(function () use ($user_id) {
                $user = User::findOrFail($user_id);
                $user->syncRoles([]);
                $user->delete();
            });

            Alert::success('تمت عملية الغاء مستخدم بنجاح');
            ActivityLogger::activity($user_id . ': الغاء مستخدم');
            return redirect()->route('users.index');
        } catch (\Throwable $e) {
            report($e);
            Alert::warning('فشل الحذف: '.$e->getMessage());
            ActivityLogger::activity($user_id . ': فشل الغاء مستخدم');
            return back();
        }
    }

    public function changePassword()
    {
        return view('dashboard.users.changepassword');
    }

    public function updatePassword(Request $request)
    {
        $messages = [
            'old_password.required' => 'الرجاء ادخل كلمة المرور القديمة',
            'new_password.required' => 'الرجاء ادخل كلمة المرور الجديدة',
            'new_password.same'     => 'كلمة المرور الجديدة وتاكيد كلمة المرور الجديدة غير متطابقين',
        ];

        $this->validate($request, [
            'old_password' => 'required',
            'new_password' => 'required|same:new_password_confirmation',
        ], $messages);

        try {
            if (!Hash::check($request->old_password, auth()->user()->password)) {
                Alert::error('كلمة المرور القديمة غير متطابقة');
                return back();
            }

            User::whereId(auth()->id())->update([
                'password' => Hash::make($request->new_password)
            ]);

            Alert::success('تمت عملية تغير كلمة المرور بنجاح');
            ActivityLogger::activity(auth()->id() . ': تغير كلمة مرور للمستخدم');
            return redirect()->route('home');
        } catch (\Throwable $e) {
            report($e);
            Alert::warning('فشل العملية: '.$e->getMessage());
            ActivityLogger::activity(auth()->id() . ': فشل تغير كلمة مرور للمستخدم');
            return back();
        }
    }

    public function changeStatus(Request $request, $id)
    {
        $user_id = $this->decryptId((string)$id);

        if ($user_id == auth()->id()) {
            Alert::warning('لا يمكنك تغيير حالة حسابك.');
            return back();
        }

        try {
            DB::transaction(function () use ($user_id) {
                $user = User::findOrFail($user_id);
                $user->active = $user->active ? 0 : 1;
                $user->save();
            });

            ActivityLogger::activity($user_id . ': تغيير حالة مستخدم');
            Alert::success('تمت عملية تغيير حالة المستخدم بنجاح');
            return redirect()->route('users.index');
        } catch (\Throwable $e) {
            report($e);
            Alert::warning('فشل تغيير الحالة: '.$e->getMessage());
            ActivityLogger::activity($user_id . ': فشل تغيير حالة مستخدم');
            return back();
        }
    }
}
