<?php

namespace App\Http\Controllers\Dashbored;

use App\Http\Controllers\Controller;
use App\Models\{Visit, Patient, Doctor, Appointment, MedicalRecord};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Auth};
use RealRashid\SweetAlert\Facades\Alert;
use jeremykenedy\LaravelLogger\App\Http\Traits\ActivityLogger;
use Throwable;

class VisitController extends Controller
{
    use ActivityLogger;

    public function __construct()
    {
        $this->middleware('permission:visit-list',   ['only' => ['index','show']]);
        $this->middleware('permission:visit-create', ['only' => ['startFromAppointment','storeWalkIn']]);
        $this->middleware('permission:visit-close',  ['only' => ['close','cancel','reopen']]);
    }

    /* ============= Helpers ============= */

    private function decryptId(string $enc): int
    {
        try { return (int) decrypt($enc);
        } catch (\Throwable $e) {
            if (ctype_digit($enc)) return (int) $enc;
            abort(404, 'معرّف غير صالح.');
        }
    }

    private function currentDoctorIdOrNull(): ?int
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole('doctor')) return null;
        return $user->doctor?->id ?? Doctor::where('user_id',$user->id)->value('id');
    }

    private function ensureDoctorOwnsVisit(Visit $visit): void
    {
        $did = $this->currentDoctorIdOrNull();
        if ($did && $visit->doctor_id != $did) abort(403, 'غير مسموح.');
    }

    private function ensureDoctorOwnsAppointment(Appointment $a): void
    {
        $did = $this->currentDoctorIdOrNull();
        if ($did && $a->doctor_id != $did) abort(403, 'غير مسموح.');
    }

    /* ============= Index ============= */

  public function index(Request $r)
{
    try {
        $doctorId = $this->currentDoctorIdOrNull();

        // نقاط زمنية
        $today      = now()->toDateString();
        $startWeek  = now()->startOfWeek();  // الإثنين افتراضاً
        $startMonth = now()->startOfMonth();

        // 1) إحصائيات عامة "اليوم/الأسبوع/الشهر"
        $stats = [
            'open_today'      => Visit::whereDate('started_at',$today)->where('status','open')->count(),
            'closed_today'    => Visit::whereDate('ended_at',$today)->where('status','closed')->count(),
            'cancelled_today' => Visit::whereDate('updated_at',$today)->where('status','cancelled')->count(),

            'total_today'     => Visit::whereDate('started_at',$today)->count(),
            'total_week'      => Visit::where('started_at','>=',$startWeek)->count(),
            'total_month'     => Visit::where('started_at','>=',$startMonth)->count(),
        ];

        // 2) توزيع الحالات (Overall + اليوم)
        $statusDistribution = Visit::select('status', DB::raw('COUNT(*) as c'))
            ->groupBy('status')->pluck('c','status')->toArray();

        $statusDistributionToday = Visit::select('status', DB::raw('COUNT(*) as c'))
            ->whereDate('started_at',$today)->groupBy('status')->pluck('c','status')->toArray();

        // 3) مفتوحة حسب الأولوية (الآن)
        $openByPriority = Visit::select('priority', DB::raw('COUNT(*) as c'))
            ->where('status','open')->groupBy('priority')->pluck('c','priority')->toArray();

        // 4) مدة الزيارة (المقفلة فقط) — المتوسط/الوسيط بالدقائق
        //   ملاحظة: لو DB MySQL، TIMESTAMPDIFF بالدقائق مناسب
        $closedTodayDurations = Visit::where('status','closed')
            ->whereDate('ended_at',$today)
            ->whereNotNull('started_at')
            ->whereNotNull('ended_at')
            ->select(DB::raw('TIMESTAMPDIFF(MINUTE, started_at, ended_at) as mins'))
            ->pluck('mins')->filter()->values();

        $avgDurationToday   = $closedTodayDurations->avg() ? round($closedTodayDurations->avg(),1) : 0;
        $medianDurationToday= $closedTodayDurations->median() ?? 0;

        // 5) حسب الطبيب (اليوم)
        $perDoctorToday = Visit::with('doctor:id,full_name')
            ->whereDate('started_at',$today)
            ->select('doctor_id', DB::raw('COUNT(*) as visits'))
            ->groupBy('doctor_id')->get()
            ->map(function($row){ return [
                'doctor_id'   => $row->doctor_id,
                'doctor_name' => optional($row->doctor)->full_name ?: '—',
                'count'       => (int)$row->visits,
            ];})->values();

        // 6) حسب الخدمة (اليوم)
        $perServiceToday = Visit::with('service:id,name')
            ->whereDate('started_at',$today)
            ->select('service_id', DB::raw('COUNT(*) as visits'))
            ->groupBy('service_id')->get()
            ->map(function($row){ return [
                'service_id'   => $row->service_id,
                'service_name' => optional($row->service)->name ?: '—',
                'count'        => (int)$row->visits,
            ];})->values();

        // 7) ترند آخر 7 أيام (عدد الزيارات يومياً)
        $last7 = Visit::select(DB::raw('DATE(started_at) as d'), DB::raw('COUNT(*) as c'))
            ->where('started_at','>=', now()->subDays(6)->startOfDay())
            ->groupBy(DB::raw('DATE(started_at)'))
            ->orderBy('d')
            ->get()
            ->pluck('c','d')->toArray();

        // تأكد من وجود كل الأيام حتى لو صفر
        $trendLabels = [];
        $trendCounts = [];
        for($i=6; $i>=0; $i--){
            $day = now()->subDays($i)->toDateString();
            $trendLabels[] = $day;
            $trendCounts[] = (int)($last7[$day] ?? 0);
        }

        // ====== القائمة مع الفلاتر و(اختياري) الطبيب الحالي ======
        $base = Visit::with(['patient','doctor','appointment'])
            ->when($doctorId, fn($q)=>$q->where('doctor_id',$doctorId));

        if ($r->boolean('trashed')) $base->onlyTrashed();

        $visits = $base
            ->when(
                $r->filled('status') && in_array($r->status, ['open','closed','cancelled'], true),
                fn($q)=>$q->where('status',$r->status)
            )
            ->when($r->filled('q'), function($q) use ($r){
                $term = trim($r->q);
                $q->whereHas('patient', fn($qq)=>$qq->where('full_name','like',"%{$term}%"));
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        ActivityLogger::activity('عرض قائمة الزيارات');

        // مررنا كل شيء للواجهة
        return view('dashboard.visits.index', compact(
            'visits','stats',
            'statusDistribution','statusDistributionToday',
            'openByPriority','avgDurationToday','medianDurationToday',
            'perDoctorToday','perServiceToday',
            'trendLabels','trendCounts'
        ));

    } catch (Throwable $e) {
        report($e);
        Alert::warning('تعذّر تحميل الزيارات: '.$e->getMessage());
        return back();
    }
}


    /* ============= Show ============= */

    public function show($id)
    {
        try {
            $id = $this->decryptId((string)$id);
            $visit = Visit::with(['patient','doctor','appointment','medicalRecords'=>fn($q)=>$q->latest()])
                     ->withTrashed()->findOrFail($id);

            $this->ensureDoctorOwnsVisit($visit);

            ActivityLogger::activity($visit->id . ': عرض زيارة');
            return view('dashboard.visits.show', compact('visit'));

        } catch (Throwable $e) {
            report($e);
            Alert::warning('تعذّر عرض الزيارة: '.$e->getMessage());
            return redirect()->route('visits.index');
        }
    }

    /* ============= Start from Appointment ============= */

    public function startFromAppointment(Request $r, $appointmentId)
    {
        $appointmentId = $this->decryptId((string)$appointmentId);

        try {
            $visit = DB::transaction(function () use ($r, $appointmentId) {
                $appt = Appointment::with(['patient','doctor'])->findOrFail($appointmentId);
                $this->ensureDoctorOwnsAppointment($appt);

                $existing = Visit::where('appointment_id',$appt->id)->where('status','open')
                                ->lockForUpdate()->first();
                if ($existing) return $existing;

                return Visit::create([
                    'patient_id'     => $appt->patient_id,
                    'doctor_id'      => $appt->doctor_id,
                    'appointment_id' => $appt->id,
                    'status'         => 'open',
                    'visit_type'     => 'normal',
                    'priority'       => 'medium',
                    'started_at'     => now(),
                    'notes'          => $r->input('notes'),
                    'created_by'     => Auth::id(),
                ]);
            });

            Alert::success('تم بدء الزيارة.');
            ActivityLogger::activity($visit->id . ': بدء زيارة من موعد');
            return redirect()->route('visits.show', $visit->id);

        } catch (Throwable $e) {
            report($e);
            Alert::warning('فشل بدء الزيارة: '.$e->getMessage());
            return back();
        }
    }

    /* ============= Walk-in ============= */

    public function storeWalkIn(Request $r)
    {
        $data = $r->validate([
            'patient_id'         => ['required','exists:patients,id'],
            'doctor_id'          => ['required','exists:doctors,id'],
            'service_id'         => ['nullable','exists:services,id'],
            'visit_type'         => ['required','in:normal,followup,emergency'],
            'priority'           => ['required','in:low,medium,high'],
            'notes'              => ['nullable','string','max:2000'],
            'auto_create_record' => ['required','in:0,1'],
        ]);

        try {
            $visit = DB::transaction(function () use ($data) {

                $visit = Visit::create([
                    'patient_id' => $data['patient_id'],
                    'doctor_id'  => $data['doctor_id'],
                    'service_id' => $data['service_id'] ?? null,
                    'visit_type' => $data['visit_type'],
                    'priority'   => $data['priority'],
                    'status'     => 'open',
                    'started_at' => now(),
                    'notes'      => $data['notes'] ?? null,
                    'created_by' => Auth::id(),
                ]);

                if ((string)$data['auto_create_record'] === "1") {
                    MedicalRecord::create([
                        'patient_id'      => $data['patient_id'],
                        'doctor_id'       => $data['doctor_id'],
                        'visit_id'        => $visit->id,
                        'record_type'     => 'dental',
                        'chief_complaint' => $data['notes'] ?? null,
                        'notes'           => 'سجل طبي منشأ تلقائياً مع زيارة Walk-in',
                        'created_by'      => Auth::id(),
                    ]);
                }

                return $visit;
            });

            Alert::success('تم إنشاء الزيارة.');
            ActivityLogger::activity($visit->id . ': إنشاء زيارة Walk-in');
            return redirect()->route('visits.show', $visit->id);

        } catch (Throwable $e) {
            report($e);
            Alert::warning('فشل إنشاء الزيارة: '.$e->getMessage());
            return back()->withInput();
        }
    }

    /* ============= Close / Cancel / Reopen ============= */

    public function close(Request $r, $id)
    {
        $id = $this->decryptId((string)$id);
        $r->validate(['notes'=>['nullable','string','max:2000']]);

        try {
            DB::transaction(function () use ($r, $id) {
                $visit = Visit::where('id',$id)->where('status','open')
                              ->with(['appointment','medicalRecords'])
                              ->lockForUpdate()->firstOrFail();

                $this->ensureDoctorOwnsVisit($visit);

                $visit->update([
                    'status'     => 'closed',
                    'ended_at'   => now(),
                    'notes'      => $r->input('notes', $visit->notes),
                    'updated_by' => Auth::id(),
                ]);

                if ($visit->appointment && $visit->appointment->status === 'scheduled') {
                    if ($visit->medicalRecords()->exists()) {
                        $visit->appointment->status = 'completed';
                        $visit->appointment->save();
                    }
                }
            });

            Alert::success('تم إقفال الزيارة.');
            ActivityLogger::activity($id . ': إقفال زيارة');
            return back();

        } catch (Throwable $e) {
            report($e);
            Alert::warning('فشل الإقفال: '.$e->getMessage());
            return back();
        }
    }

    public function cancel(Request $r, $id)
    {
        $id = $this->decryptId((string)$id);
        $r->validate(['reason'=>['nullable','string','max:255']]);

        try {
            DB::transaction(function () use ($r, $id) {
                $visit = Visit::where('id',$id)->whereIn('status',['open','closed'])
                              ->lockForUpdate()->firstOrFail();

                $this->ensureDoctorOwnsVisit($visit);

                $visit->update([
                    'status'        => 'cancelled',
                    'cancel_reason' => (string)$r->input('reason'),
                    'updated_by'    => Auth::id(),
                    'ended_at'      => $visit->ended_at ?: now(),
                ]);
            });

            Alert::success('تم إلغاء الزيارة.');
            ActivityLogger::activity($id . ': إلغاء زيارة');
            return back();

        } catch (Throwable $e) {
            report($e);
            Alert::warning('فشل الإلغاء: '.$e->getMessage());
            return back();
        }
    }

    public function reopen(Request $r, $id)
    {
        $id = $this->decryptId((string)$id);
        $r->validate(['reason'=>['nullable','string','max:255']]);

        try {
            DB::transaction(function () use ($r, $id) {
                $visit = Visit::where('id',$id)->whereIn('status',['closed','cancelled'])
                              ->lockForUpdate()->firstOrFail();

                $this->ensureDoctorOwnsVisit($visit);

                // (سياسة بسيطة) اسمحي بإعادة الفتح فقط لو مازال اليوم نفسه
                if (optional($visit->ended_at)->isBefore(now()->startOfDay())) {
                    abort(422,'لا يمكن إعادة الفتح بعد يوم الإقفال/الإلغاء.');
                }

                $visit->update([
                    'status'        => 'open',
                    'ended_at'      => null,
                    'cancel_reason' => null,
                    'updated_by'    => Auth::id(),
                    'notes'         => trim($visit->notes."\n[إعادة فتح] ".$r->input('reason','')),
                ]);
            });

            Alert::success('تمت إعادة فتح الزيارة.');
            ActivityLogger::activity($id . ': إعادة فتح زيارة');
            return back();

        } catch (Throwable $e) {
            report($e);
            Alert::warning('فشل إعادة الفتح: '.$e->getMessage());
            return back();
        }
    }

    /* ============= Soft Delete / Restore / Force ============= */

    public function destroy($id)
    {
        $id = $this->decryptId((string)$id);
        try {
            DB::transaction(function () use ($id) {
                $visit = Visit::findOrFail($id);
                $this->ensureDoctorOwnsVisit($visit);
                $visit->delete();
            });
            Alert::success('تمت أرشفة الزيارة.');
            ActivityLogger::activity($id . ': أرشفة زيارة');
            return back();

        } catch (Throwable $e) {
            report($e);
            Alert::warning('فشل الأرشفة: '.$e->getMessage());
            return back();
        }
    }

    public function restore($id)
    {
        $id = $this->decryptId((string)$id);
        try {
            DB::transaction(function () use ($id) {
                $visit = Visit::onlyTrashed()->findOrFail($id);
                $this->ensureDoctorOwnsVisit($visit);
                $visit->restore();
            });
            Alert::success('تم الاسترجاع.');
            ActivityLogger::activity($id . ': استرجاع زيارة');
            return back();

        } catch (Throwable $e) {
            report($e);
            Alert::warning('فشل الاسترجاع: '.$e->getMessage());
            return back();
        }
    }

    public function forceDelete($id)
    {
        $id = $this->decryptId((string)$id);
        try {
            DB::transaction(function () use ($id) {
                $visit = Visit::onlyTrashed()->findOrFail($id);
                $this->ensureDoctorOwnsVisit($visit);
                $visit->forceDelete();
            });
            Alert::success('تم الحذف النهائي.');
            ActivityLogger::activity($id . ': حذف نهائي لزيارة');
            return back();

        } catch (Throwable $e) {
            report($e);
            Alert::warning('فشل الحذف النهائي: '.$e->getMessage());
            return back();
        }
    }
}
