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
        $this->middleware('permission:specialty-edit', ['only' => ['edit','update','toggleStatus']]);
        $this->middleware('permission:specialty-delete', ['only' => ['destroy']]);
    }

    public function index(Request $request)
    {
        ActivityLogger::activity('عرض قائمة التخصصات');

        $specialties = Specialty::orderBy('id','DESC')->paginate(10);

        return view('dashboard.specialties.index', compact('specialties'))
            ->with('i', ($request->input('page',1)-1)*10);
    }

    public function create()
    {
        return view('dashboard.specialties.create');
    }

    public function store(Request $request)
    {
        $messages = [
            'name.required' => 'الرجاء ادخال اسم التخصص',
            'name.unique'   => 'اسم التخصص موجود مسبقًا',
        ];

        $this->validate($request, [
            'name'  => ['required','string','max:120','unique:specialties,name'],
            'notes' => ['nullable','string'],
        ], $messages);

        try {
            DB::transaction(function () use ($request) {
                Specialty::create([
                    'name'  => $request->name,
                    'notes' => $request->notes,
                    'active'=> 1,
                ]);
            });

            Alert::success('تم إضافة تخصص بنجاح');
            ActivityLogger::activity('إضافة تخصص جديد');

            return redirect()->route('specialties.index');
        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            return back()->withInput();
        }
    }

    public function show($id)
    {
        $spec_id = decrypt($id);
        $specialty = Specialty::findOrFail($spec_id);

        return view('dashboard.specialties.show', compact('specialty'));
    }

    public function edit($id)
    {
        $spec_id = decrypt($id);
        $specialty = Specialty::findOrFail($spec_id);

        return view('dashboard.specialties.edit', compact('specialty'));
    }

    public function update(Request $request, $id)
    {
        $spec_id = decrypt($id);

        $messages = [
            'name.required' => 'الرجاء ادخال اسم التخصص',
            'name.unique'   => 'اسم التخصص موجود مسبقًا',
        ];

        $this->validate($request, [
            'name'  => ['required','string','max:120','unique:specialties,name,'.$spec_id],
            'notes' => ['nullable','string'],
        ], $messages);

        try {
            DB::transaction(function () use ($request, $spec_id) {
                $specialty = Specialty::findOrFail($spec_id);
                $specialty->name  = $request->name;
                $specialty->notes = $request->notes;
                $specialty->save();
            });

            Alert::success('تم تعديل التخصص بنجاح');
            ActivityLogger::activity("$spec_id : تعديل تخصص");

            return redirect()->route('specialties.index');

        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            return back()->withInput();
        }
    }

    public function destroy($id)
    {
        $spec_id = decrypt($id);

        try {
            DB::transaction(function () use ($spec_id) {
                Specialty::findOrFail($spec_id)->delete();
            });

            Alert::success('تم حذف التخصص بنجاح');
            ActivityLogger::activity("$spec_id : حذف تخصص");

            return redirect()->route('specialties.index');
        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            return back();
        }
    }

    public function toggleStatus($id)
    {
        $spec_id = decrypt($id);

        try {
            DB::transaction(function () use ($spec_id) {
                $spec = Specialty::findOrFail($spec_id);
                $spec->active = ! $spec->active;
                $spec->save();
            });

            Alert::success('تم تغيير حالة التخصص');
            ActivityLogger::activity("$spec_id : تغيير حالة تخصص");

            return redirect()->route('specialties.index');

        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            return back();
        }
    }
}
