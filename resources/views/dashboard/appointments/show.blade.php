@extends('layouts.dashboard_app')
@section('title','عرض بيانات موعد')

@section('content')
<div class="container-fluid">
    <div class="pull-right">
        <a class="btn btn-primary" href="{{ route('appointments.index') }}">الرجوع لقائمة المواعيد</a>

        @can('appointment-edit')
            <a class="btn btn-info" href="{{ route('appointments.edit', encrypt($appointment->id)) }}">تعديل</a>
        @endcan

        @can('medical-record-create')
            <a class="btn btn-success" href="{{ route('medical-records.create', ['appointment_id' => $appointment->id]) }}">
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
                        <div class="row"><div class="col-xs-4"><strong>الاسم:</strong></div>
                        <div class="col-xs-8">{{ $appointment->patient?->full_name ?? '-' }}</div></div>
                    </div>
                    <div class="col-md-3">
                        <div class="row"><div class="col-xs-5"><strong>الهاتف:</strong></div>
                        <div class="col-xs-7">{{ $appointment->patient?->phone ?? '-' }}</div></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- تفاصيل الموعد --}}
        <div class="box-content card">
            <h3 class="box-title"><i class="fa fa-calendar"></i> تفاصيل الموعد</h3>
            <div class="card-content">
                @php
                    $statusText = [
                        'scheduled' => 'محجوز',
                        'cancelled' => 'ملغى',
                        'completed' => 'مكتمل',
                        'no_show'   => 'لم يحضر',
                    ][$appointment->status] ?? $appointment->status;
                @endphp

                <div class="row">
                    <div class="col-md-6">
                        <div class="row"><div class="col-xs-4"><strong>الطبيب:</strong></div>
                        <div class="col-xs-8">{{ $appointment->doctor?->full_name ?? '-' }}</div></div>
                    </div>

                    <div class="col-md-6">
                        <div class="row"><div class="col-xs-4"><strong>الخدمة:</strong></div>
                        <div class="col-xs-8">{{ $appointment->service?->name ?? '-' }}</div></div>
                    </div>

                    <div class="col-md-4" style="margin-top:15px;">
                        <div class="row"><div class="col-xs-5"><strong>التاريخ:</strong></div>
                        <div class="col-xs-7">{{ $appointment->scheduled_at?->format('Y-m-d') }}</div></div>
                    </div>

                    <div class="col-md-4" style="margin-top:15px;">
                        <div class="row"><div class="col-xs-5"><strong>الوقت:</strong></div>
                        <div class="col-xs-7">{{ $appointment->scheduled_at?->format('H:i') }}</div></div>
                    </div>

                    <div class="col-md-4" style="margin-top:15px;">
                        <div class="row"><div class="col-xs-5"><strong>المدة:</strong></div>
                        <div class="col-xs-7">{{ $appointment->duration_minutes }} دقيقة</div></div>
                    </div>

                    <div class="col-md-4" style="margin-top:15px;">
                        <div class="row"><div class="col-xs-5"><strong>الحالة:</strong></div>
                        <div class="col-xs-7">{{ $statusText }}</div></div>
                    </div>

                    @if(in_array($appointment->status, ['cancelled','no_show']) && $appointment->cancel_reason)
                        <div class="col-md-8" style="margin-top:15px;">
                            <div class="row">
                                <div class="col-xs-4">
                                    <strong>{{ $appointment->status === 'no_show' ? 'سبب عدم الحضور:' : 'سبب الإلغاء:' }}</strong>
                                </div>
                                <div class="col-xs-8">{{ $appointment->cancel_reason }}</div>
                            </div>
                        </div>
                    @endif

                    <div class="col-md-12" style="margin-top:15px;">
                        <div class="row">
                            <div class="col-xs-2"><strong>ملاحظات:</strong></div>
                            <div class="col-xs-10">{{ $appointment->notes ?: 'لا توجد ملاحظات مسجّلة.' }}</div>
                        </div>
                    </div>

                    <div class="col-md-6" style="margin-top:15px;">
                        <div class="row"><div class="col-xs-5"><strong>تمّ الحجز بواسطة:</strong></div>
                        <div class="col-xs-7">{{ $appointment->creator?->username ?? $appointment->creator?->name ?? '-' }}</div></div>
                    </div>

                    @if($appointment->canceller)
                        <div class="col-md-6" style="margin-top:15px;">
                            <div class="row"><div class="col-xs-5"><strong>آخر من غيّر الحالة:</strong></div>
                            <div class="col-xs-7">{{ $appointment->canceller->username ?? $appointment->canceller->name ?? '-' }}</div></div>
                        </div>
                    @endif

                    <div class="col-md-6" style="margin-top:15px;">
                        <div class="row"><div class="col-xs-5"><strong>تاريخ الإنشاء:</strong></div>
                        <div class="col-xs-7">{{ $appointment->created_at?->format('Y-m-d H:i') }}</div></div>
                    </div>

                    @if($appointment->updated_at)
                        <div class="col-md-6" style="margin-top:5px;">
                            <div class="row"><div class="col-xs-5"><strong>آخر تحديث:</strong></div>
                            <div class="col-xs-7">{{ $appointment->updated_at->format('Y-m-d H:i') }}</div></div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
