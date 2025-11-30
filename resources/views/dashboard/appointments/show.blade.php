@extends('layouts.dashboard_app')
@section('title','عرض بيانات موعد')

@section('content')
<style>
    .kv {display:flex; gap:6px; align-items:center; margin-bottom:6px}
    .kv .k {min-width:110px; font-weight:600}
    .badge {display:inline-block; padding:4px 8px; border-radius:8px; font-weight:700; font-size:12px}
    .badge-scheduled {background:#e8f1ff}
    .badge-completed {background:#e7f9ef}
    .badge-cancelled {background:#ffecec}
    .badge-noshow {background:#f2f2f2}
</style>

<div class="container-fluid">
    <div class="pull-right">
        <a class="btn btn-primary" href="{{ route('appointments.index') }}">
            الرجوع لقائمة المواعيد
        </a>
@can('medical-record-list')
<a class="btn btn-outline-primary"
   href="{{ route('patients.dentalChart', encrypt($appointment->patient->id)) }}">
   🦷 مخطط الأسنان
</a>
@endcan
@can('visit-create')
<form method="POST" action="{{ route('visits.startFromAppointment', $appointment->id) }}" class="d-inline">
  @csrf
  <button class="btn btn-success btn-sm">بدء الزيارة</button>
</form>
@endcan

        @can('appointment-edit')
            <a class="btn btn-info" href="{{ route('appointments.edit', encrypt($appointment->id)) }}">
                تعديل
            </a>
        @endcan

        @can('medical-record-create')
            <a class="btn btn-success"
               href="{{ route('medical-records.create', ['appointment_id' => $appointment->id]) }}">
                <i class="fa fa-file-medical"></i> إضافة سجل طبي لهذا الموعد
            </a>
        @endcan
    </div>
</div>

<br><br>

<div class="row small-spacing">
    <div class="col-lg-10 col-xs-12">
        {{-- بيانات المريض --}}
        <div class="box-content card">
            <h3 class="box-title"><i class="fa fa-user"></i> بيانات المريض</h3>
            <div class="card-content">
                <div class="row">
                    <div class="col-md-6">
                        <div class="kv">
                            <div class="k">الاسم:</div>
                            <div class="v">{{ $appointment->patient?->full_name ?? '-' }}</div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="kv">
                            <div class="k">الهاتف:</div>
                            <div class="v">{{ $appointment->patient?->phone ?? '-' }}</div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="kv">
                            <div class="k">حالة الملف:</div>
                            <div class="v">
                                @if(optional($appointment->patient)->active)
                                    <span class="badge" style="background:#e7f9ef">مفعل</span>
                                @else
                                    <span class="badge" style="background:#ffecec">معطل</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div> {{-- /row --}}
            </div>
        </div>

        {{-- تفاصيل الموعد --}}
        <div class="box-content card">
            <h3 class="box-title"><i class="fa fa-calendar"></i> تفاصيل الموعد</h3>
            <div class="card-content">
                @php
                    $statusMap = [
                        'scheduled' => ['نص' => 'محجوز',  'badge' => 'badge-scheduled'],
                        'completed' => ['نص' => 'مكتمل',  'badge' => 'badge-completed'],
                        'cancelled' => ['نص' => 'ملغى',   'badge' => 'badge-cancelled'],
                        'no_show'   => ['نص' => 'لم يحضر','badge' => 'badge-noshow'],
                    ];
                    $sTxt   = $statusMap[$appointment->status]['نص']   ?? $appointment->status;
                    $sBadge = $statusMap[$appointment->status]['badge'] ?? 'badge-scheduled';
                @endphp

                <div class="row">
                    <div class="col-md-6">
                        <div class="kv">
                            <div class="k">الطبيب:</div>
                            <div class="v">{{ $appointment->doctor?->full_name ?? '-' }}</div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="kv">
                            <div class="k">الخدمة:</div>
                            <div class="v">{{ $appointment->service?->name ?? '-' }}</div>
                        </div>
                    </div>

                    <div class="col-md-4" style="margin-top:10px;">
                        <div class="kv">
                            <div class="k">التاريخ:</div>
                            <div class="v">{{ $appointment->scheduled_at?->format('Y-m-d') }}</div>
                        </div>
                    </div>

                    <div class="col-md-4" style="margin-top:10px;">
                        <div class="kv">
                            <div class="k">الوقت:</div>
                            <div class="v">{{ $appointment->scheduled_at?->format('H:i') }}</div>
                        </div>
                    </div>

                    <div class="col-md-4" style="margin-top:10px;">
                        <div class="kv">
                            <div class="k">المدة:</div>
                            <div class="v">{{ $appointment->duration_minutes }} دقيقة</div>
                        </div>
                    </div>

                    <div class="col-md-4" style="margin-top:10px;">
                        <div class="kv">
                            <div class="k">الحالة:</div>
                            <div class="v">
                                <span class="badge {{ $sBadge }}">{{ $sTxt }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- سبب الإلغاء / عدم الحضور --}}
                    @if(in_array($appointment->status, ['cancelled','no_show']) && $appointment->cancel_reason)
                        <div class="col-md-8" style="margin-top:10px;">
                            <div class="kv">
                                <div class="k">
                                    {{ $appointment->status === 'no_show' ? 'سبب عدم الحضور:' : 'سبب الإلغاء:' }}
                                </div>
                                <div class="v">{{ $appointment->cancel_reason }}</div>
                            </div>
                        </div>
                    @endif

                    {{-- ملاحظات --}}
                    <div class="col-md-12" style="margin-top:10px;">
                        <div class="kv">
                            <div class="k">ملاحظات:</div>
                            <div class="v">{{ $appointment->notes ?: 'لا توجد ملاحظات مسجّلة.' }}</div>
                        </div>
                    </div>

                    {{-- من أنشأ / من ألغى --}}
                    <div class="col-md-6" style="margin-top:10px;">
                        <div class="kv">
                            <div class="k">تمّ الحجز بواسطة:</div>
                            <div class="v">{{ $appointment->creator?->username ?? $appointment->creator?->name ?? '-' }}</div>
                        </div>
                    </div>

                    @if($appointment->canceller)
                        <div class="col-md-6" style="margin-top:10px;">
                            <div class="kv">
                                <div class="k">ألغاه:</div>
                                <div class="v">{{ $appointment->canceller->username ?? $appointment->canceller->name ?? '-' }}</div>
                            </div>
                        </div>
                    @endif

                    {{-- أختام الوقت --}}
                    <div class="col-md-6" style="margin-top:10px;">
                        <div class="kv">
                            <div class="k">تاريخ الإنشاء:</div>
                            <div class="v">{{ $appointment->created_at?->format('Y-m-d H:i') }}</div>
                        </div>
                    </div>

                    @if($appointment->updated_at)
                        <div class="col-md-6" style="margin-top:10px;">
                            <div class="kv">
                                <div class="k">آخر تحديث:</div>
                                <div class="v">{{ $appointment->updated_at->format('Y-m-d H:i') }}</div>
                            </div>
                        </div>
                    @endif
                </div> {{-- /row --}}
            </div>
        </div>
    </div>
</div>
@endsection
