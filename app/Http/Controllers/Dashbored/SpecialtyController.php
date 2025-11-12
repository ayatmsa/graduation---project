<?php

namespace App\Http\Controllers\Dashbored;

use App\Http\Controllers\Controller;
use App\Models\Specialty;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RealRashid\SweetAlert\Facades\Alert;
use jeremykenedy\LaravelLogger\App\Http\Traits\ActivityLogger;

class SpecialtyController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:specialty-list', ['only' => ['index','show']]);
        $this->middleware('permission:specialty-create', ['only' => ['create','store']]);
        $this->middleware('permission:specialty-edit', ['only' => ['edit','update']]);
        $this->middleware('permission:specialty-delete', ['only' => ['destroy']]);
        $this->middleware('permission:specialty-changestatus', ['only' => ['toggleStatus']]);
    }

    public function index(Request $request)
    {
        ActivityLogger::activity('عرض صفحة كافة التخصصات');
        $specialties = Specialty::orderBy('id', 'DESC')->paginate(10);

        return view('dashboard.specialties.index', compact('specialties'))
            ->with('i', ($request->input('page', 1) - 1) * 10);
    }

    public function create()
    {
        return view('dashboard.specialties.create');
    }

    public function store(Request $request)
    {
        $messages = [
            'name.required' => 'الرجاء إدخال اسم التخصص',
            'name.unique'   => 'اسم التخصص مستخدم مسبقاً',
        ];

        $validated = $request->validate([
            'name'        => ['required','string','max:255','unique:specialties,name'],
            'description' => ['nullable','string'],
        ], $messages);

        try {
            DB::transaction(function () use ($validated) {
                Specialty::create([
                    'name'        => $validated['name'],
                    'description' => $validated['description'] ?? null,
                    'active'      => 1,
                ]);
            });

            Alert::success('تمت إضافة التخصص بنجاح');
            ActivityLogger::activity($validated['name'].': إضافة تخصص جديد');

            return redirect()->route('specialties.index');
        } catch (\Exception $e) {
            Alert::warning('حدث خطأ أثناء إضافة التخصص');
            return back()->withInput();
        }
    }

    public function show($id)
    {
        $specialty = Specialty::findOrFail(decrypt($id));
        return view('dashboard.specialties.show', compact('specialty'));
    }

    public function edit($id)
    {
        $specialty = Specialty::findOrFail(decrypt($id));
        return view('dashboard.specialties.edit', compact('specialty'));
    }

    public function update(Request $request, $id)
    {
        $specialtyId = decrypt($id);

        $messages = [
            'name.required' => 'الرجاء إدخال اسم التخصص',
            'name.unique'   => 'اسم التخصص مستخدم مسبقاً',
        ];

        $validated = $request->validate([
            'name'        => ['required','string','max:255','unique:specialties,name,'.$specialtyId],
            'description' => ['nullable','string'],
        ], $messages);

        try {
            DB::transaction(function () use ($validated, $specialtyId) {
                $specialty = Specialty::findOrFail($specialtyId);
                $specialty->update([
                    'name'        => $validated['name'],
                    'description' => $validated['description'] ?? null,
                ]);
            });

            Alert::success('تم تعديل التخصص بنجاح');
            ActivityLogger::activity($specialtyId.': تعديل تخصص');

            return redirect()->route('specialties.index');
        } catch (\Exception $e) {
            Alert::warning('حدث خطأ أثناء تعديل التخصص');
            return back()->withInput();
        }
    }

    public function destroy($id)
    {
        $specialtyId = decrypt($id);

        try {
            DB::transaction(function () use ($specialtyId) {
                Specialty::where('id', $specialtyId)->delete();
            });

            Alert::success('تم حذف التخصص بنجاح');
            ActivityLogger::activity($specialtyId.': حذف تخصص');

            return redirect()->route('specialties.index');
        } catch (\Exception $e) {
            Alert::warning('لا يمكن حذف هذا التخصص حالياً');
            return back();
        }
    }

    public function toggleStatus($id)
    {
        $specialtyId = decrypt($id);

        try {
            $specialty = Specialty::findOrFail($specialtyId);
            $specialty->active = ! $specialty->active;
            $specialty->save();

            Alert::success('تم تحديث حالة التخصص');
            ActivityLogger::activity($specialtyId.': تغيير حالة تخصص إلى '.($specialty->active ? 'مفعل' : 'معطل'));

            return redirect()->route('specialties.index');
        } catch (\Exception $e) {
            Alert::warning('حدث خطأ أثناء تغيير حالة التخصص');
            return back();
        }
    }
}
