<?php

namespace App\Http\Controllers\Dashbored;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RealRashid\SweetAlert\Facades\Alert;
use jeremykenedy\LaravelLogger\App\Http\Traits\ActivityLogger;

class ServiceController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:service-list',   ['only' => ['index','show']]);
        $this->middleware('permission:service-create', ['only' => ['create','store']]);
        $this->middleware('permission:service-edit',   ['only' => ['edit','update','toggleStatus']]);
        $this->middleware('permission:service-delete', ['only' => ['destroy']]);
    }

    public function index(Request $request)
    {
        ActivityLogger::activity('عرض قائمة الخدمات');

        $services = Service::orderBy('id','DESC')->paginate(10);

        return view('dashboard.services.index', compact('services'))
            ->with('i', ($request->input('page', 1) - 1) * 10);
    }

    public function create()
    {
        return view('dashboard.services.create');
    }

    public function store(Request $request)
    {
        $messages = [
            'name.required'  => 'الرجاء إدخال اسم الخدمة',
            'name.unique'    => 'اسم الخدمة مستخدم مسبقاً',
            'default_duration_minutes.min' => 'المدة يجب أن تكون 10 دقائق على الأقل',
        ];

        $this->validate($request, [
            'name'                    => ['required','string','max:150','unique:services,name'],
            'category'                => ['nullable','string','max:100'],
            'default_duration_minutes'=> ['nullable','integer','min:10','max:480'],
            'default_price'           => ['nullable','numeric','min:0'],
            'description'             => ['nullable','string'],
        ], $messages);

        try {
            DB::transaction(function () use ($request) {
                Service::create([
                    'name'                     => $request->name,
                    'category'                 => $request->category,
                    'default_duration_minutes' => $request->default_duration_minutes ?: 30,
                    'default_price'            => $request->default_price,
                    'description'              => $request->description,
                    'active'                   => 1,
                ]);
            });

            Alert::success('تمت إضافة الخدمة بنجاح');
            ActivityLogger::activity($request->name . ': إضافة خدمة جديدة');
            return redirect()->route('services.index');
        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity('فشل إضافة خدمة جديدة');
            return back()->withInput();
        }
    }

    public function show($id)
    {
        $service_id = decrypt($id);
        $service    = Service::findOrFail($service_id);

        ActivityLogger::activity($service_id . ': عرض بيانات خدمة');

        return view('dashboard.services.show', compact('service'));
    }

    public function edit($id)
    {
        $service_id = decrypt($id);
        $service    = Service::findOrFail($service_id);

        ActivityLogger::activity($service_id . ': عرض صفحة تعديل خدمة');

        return view('dashboard.services.edit', compact('service'));
    }

    public function update(Request $request, $id)
    {
        $service_id = decrypt($id);
        $service    = Service::findOrFail($service_id);

        $messages = [
            'name.required'  => 'الرجاء إدخال اسم الخدمة',
            'name.unique'    => 'اسم الخدمة مستخدم مسبقاً',
        ];

        $this->validate($request, [
            'name'                    => ['required','string','max:150','unique:services,name,'.$service_id],
            'category'                => ['nullable','string','max:100'],
            'default_duration_minutes'=> ['nullable','integer','min:10','max:480'],
            'default_price'           => ['nullable','numeric','min:0'],
            'description'             => ['nullable','string'],
        ], $messages);

        try {
            DB::transaction(function () use ($request, $service) {
                $service->name                     = $request->name;
                $service->category                 = $request->category;
                $service->default_duration_minutes = $request->default_duration_minutes ?: 30;
                $service->default_price            = $request->default_price;
                $service->description              = $request->description;
                $service->save();
            });

            Alert::success('تم تعديل بيانات الخدمة بنجاح');
            ActivityLogger::activity($service->id . ': تعديل خدمة');
            return redirect()->route('services.index');
        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity($service->id . ': فشل تعديل خدمة');
            return back()->withInput();
        }
    }

    public function toggleStatus($id)
    {
        $service_id = decrypt($id);

        try {
            DB::transaction(function () use ($service_id) {
                $service = Service::findOrFail($service_id);
                $service->active = ! $service->active;
                $service->save();
            });

            Alert::success('تم تغيير حالة الخدمة بنجاح');
            ActivityLogger::activity($service_id . ': تغيير حالة خدمة');
            return back();
        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity($service_id . ': فشل تغيير حالة خدمة');
            return back();
        }
    }

    public function destroy($id)
    {
        $service_id = decrypt($id);

        try {
            DB::transaction(function () use ($service_id) {
                $service = Service::findOrFail($service_id);

                // اختياري: لو تبي تمنعي حذف خدمة عندها مواعيد
                if ($service->appointments()->exists()) {
                    throw new \Exception('لا يمكن حذف هذه الخدمة لارتباطها بمواعيد. يمكنك تعطيلها فقط.');
                }

                $service->delete();
            });

            Alert::success('تم حذف الخدمة بنجاح');
            ActivityLogger::activity($service_id . ': حذف خدمة');
            return redirect()->route('services.index');
        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity($service_id . ': فشل حذف خدمة');
            return back();
        }
    }
}
