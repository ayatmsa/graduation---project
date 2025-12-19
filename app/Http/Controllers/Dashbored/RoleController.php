<?php

namespace App\Http\Controllers\Dashbored;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RealRashid\SweetAlert\Facades\Alert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use jeremykenedy\LaravelLogger\App\Http\Traits\ActivityLogger;

class RoleController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:role-list|role-create|role-edit|role-delete', ['only' => ['index']]);
        $this->middleware('permission:role-create', ['only' => ['create','store']]);
        $this->middleware('permission:role-edit', ['only' => ['edit','update']]);
        $this->middleware('permission:role-delete', ['only' => ['destroy']]);
    }

    public function index(Request $request)
    {
        ActivityLogger::activity('عرض صفحة كافة الصلاحيات');
        $roles = Role::orderBy('id','DESC')->paginate(10);
        return view('dashboard.roles.index', compact('roles'))
            ->with('i', ($request->input('page', 1) - 1) * 10);
    }

    public function create()
    {
        $permission = Permission::orderBy('name')->get();
        return view('dashboard.roles.create', compact('permission'));
    }

    public function store(Request $request)
    {
        $messages = [
            'name.required' => 'الرجاء ادخل الاسم',
            'name.unique' => 'الاسم مستخدم مسبقاً',
            'permission.required' => 'الرجاء تحديد الأذونات',
        ];

        $this->validate($request, [
            'name'       => ['required','unique:roles,name'],
            'permission' => ['required','array','min:1'],
        ], $messages);

        try {
            DB::transaction(function () use ($request) {

                // ✅ مهم: خلي guard_name web
                $role = Role::create([
                    'name' => $request->input('name'),
                    'guard_name' => 'web',
                ]);

                // ✅ الفورم يرسل IDs → نجيب Models
                $permIds = $request->input('permission', []);
                $perms = Permission::whereIn('id', $permIds)
                    ->where('guard_name', 'web')
                    ->get();

                $role->syncPermissions($perms);
            });

            Alert::success('تمت إضافة الصلاحية بنجاح');
            ActivityLogger::activity($request->name . ': إضافة صلاحية جديدة');
            return redirect()->route('roles.index');

        } catch (\Throwable $e) {
            report($e);
            Alert::warning('خطأ: '.$e->getMessage());
            ActivityLogger::activity($request->name . ': فشل إضافة صلاحية');
            return back()->withInput();
        }
    }

    public function show($id)
    {
        $role_id = decrypt($id);

        $role = Role::findOrFail($role_id);
        $rolePermissions = Permission::join('role_has_permissions', 'role_has_permissions.permission_id', '=', 'permissions.id')
            ->where('role_has_permissions.role_id', $role_id)
            ->get();

        return view('dashboard.roles.show', compact('role','rolePermissions'));
    }

    public function edit($id)
    {
        $role_id = decrypt($id);
        $role = Role::findOrFail($role_id);

        $permission = Permission::orderBy('name')->get();

        $rolePermissions = DB::table('role_has_permissions')
            ->where('role_id', $role_id)
            ->pluck('permission_id','permission_id')
            ->all();

        return view('dashboard.roles.edit', compact('role','permission','rolePermissions'));
    }

    public function update(Request $request, $id)
    {
        $role_id = decrypt($id);

        $messages = [
            'name.required' => 'الرجاء ادخل الاسم',
            'name.unique' => 'الاسم مستخدم مسبقاً',
            'permission.required' => 'الرجاء تحديد الأذونات',
        ];

        $this->validate($request, [
            'name'       => ['required','unique:roles,name,'.$role_id],
            'permission' => ['required','array','min:1'],
        ], $messages);

        try {
            DB::transaction(function () use ($request, $role_id) {

                $role = Role::findOrFail($role_id);

                // ✅ لو كان role قديم guard_name فاضي
                if (!$role->guard_name) {
                    $role->guard_name = 'web';
                }

                $role->name = $request->input('name');
                $role->save();

                // ✅ IDs → Models
                $permIds = $request->input('permission', []);
                $perms = Permission::whereIn('id', $permIds)
                    ->where('guard_name', 'web')
                    ->get();

                $role->syncPermissions($perms);
            });

            Alert::success('تم تعديل الصلاحية بنجاح');
            ActivityLogger::activity($role_id . ': تعديل صلاحية');
            return redirect()->route('roles.index');

        } catch (\Throwable $e) {
            report($e);
            Alert::warning('خطأ: '.$e->getMessage());
            ActivityLogger::activity($role_id . ': فشل تعديل صلاحية');
            return back()->withInput();
        }
    }

    public function destroy($id)
    {
        $role_id = decrypt($id);

        $roleRelationWithUser = DB::table('model_has_roles')
            ->where('role_id', $role_id)
            ->where('model_type', '=', \App\Models\User::class)
            ->where('model_id', '=', auth()->id())
            ->get();

        if ($roleRelationWithUser->count() != 0) {
            ActivityLogger::activity($role_id . ': محاولة الغاء صلاحية مرتبطة بالمستخدم الحالي');
            Alert::warning('لايمكنك الغاء هذه الصلاحية لأنها مرتبطة بك.');
            return back();
        }

        try {
            DB::transaction(function () use ($role_id) {
                DB::table('roles')->where('id', $role_id)->delete();
            });

            Alert::success('تم الغاء الصلاحية بنجاح');
            ActivityLogger::activity($role_id . ': الغاء صلاحية');
            return redirect()->route('roles.index');

        } catch (\Throwable $e) {
            report($e);
            Alert::warning('خطأ: '.$e->getMessage());
            ActivityLogger::activity($role_id . ': فشل الغاء صلاحية');
            return back();
        }
    }
}
