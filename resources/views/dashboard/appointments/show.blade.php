@extends('layouts.dashboard_app')
@section('title','عرض بيانات موعد')

@section('content')
<div class="container-fluid">
    <div class="pull-right">
        <a class="btn btn-primary"
           href="{{ route('appointments.manageByPatient', ['q' => $appointment->patient?->phone ?? $appointment->patient?->full_name]) }}">
            الرجوع لإدارة مواعيد المريض
        </a>
    </div>
</div>

<br><br>

<div class="row small-spacing">
    <div class="col-lg-10 col-xs-12">
        <div class="box-content card white">
            <h3 class="box-title"><i class="fa fa-calendar"></i> تفاصيل الموعد</h3>
            <div class="card-content">
                <div class="row">

                    <div class="col-md-6">
                        <div class="row">
                            <div class="col-xs-4"><strong>الطبيب:</strong></div>
                            <div class="col-xs-8">{{ $appointment->doctor?->full_name ?? '-' }}</div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="row">
                            <div class="col-xs-4"><strong>المريض:</strong></div>
                            <div class="col-xs-8">{{ $appointment->patient?->full_name ?? '-' }}</div>
                        </div>
                    </div>

                    <div class="col-md-6" style="margin-top:10px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>الخدمة:</strong></div>
                            <div class="col-xs-8">{{ $appointment->service?->name ?? '-' }}</div>
                        </div>
                    </div>

                    <div class="col-md-6" style="margin-top:10px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>التاريخ:</strong></div>
                            <div class="col-xs-8">{{ $appointment->scheduled_at?->format('Y-m-d') }}</div>
                        </div>
                    </div>

                    <div class="col-md-6" style="margin-top:10px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>الوقت:</strong></div>
                            <div class="col-xs-8">{{ $appointment->scheduled_at?->format('H:i') }}</div>
                        </div>
                    </div>

                    <div class="col-md-6" style="margin-top:10px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>المدة:</strong></div>
                            <div class="col-xs-8">{{ $appointment->duration_minutes }} دقيقة</div>
                        </div>
                    </div>

                    @php
                        $statusText = [
                            'scheduled' => 'محجوز',
                            'cancelled' => 'ملغى',
                            'completed' => 'مكتمل',
                            'no_show'   => 'لم يحضر',
                        ][$appointment->status] ?? $appointment->status;
                    @endphp

                    <div class="col-md-6" style="margin-top:10px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>الحالة:</strong></div>
                            <div class="col-xs-8">{{ $statusText }}</div>
                        </div>
                    </div>

                    @if($appointment->cancel_reason)
                        <div class="col-md-12" style="margin-top:10px;">
                            <div class="row">
                                <div class="col-xs-3"><strong>سبب الإلغاء:</strong></div>
                                <div class="col-xs-9">{{ $appointment->cancel_reason }}</div>
                            </div>
                        </div>
                    @endif

                    <div class="col-md-12" style="margin-top:10px;">
                        <div class="row">
                            <div class="col-xs-3"><strong>ملاحظات:</strong></div>
                            <div class="col-xs-9">{{ $appointment->notes ?: '-' }}</div>
                        </div>
                    </div>

                    <div class="col-md-12" style="margin-top:10px;">
                        <div class="row">
                            <div class="col-xs-3"><strong>تم الحجز بواسطة:</strong></div>
                            <div class="col-xs-9">{{ $appointment->creator?->username ?? '-' }}</div>
                        </div>
                    </div>

                    <div class="col-md-12" style="margin-top:10px;">
                        <div class="row">
                            <div class="col-xs-3"><strong>تاريخ الإنشاء:</strong></div>
                            <div class="col-xs-9">{{ $appointment->created_at?->format('Y-m-d H:i') }}</div>
                        </div>
                    </div>

                    @if($appointment->updated_at)
                        <div class="col-md-12" style="margin-top:5px;">
                            <div class="row">
                                <div class="col-xs-3"><strong>آخر تحديث:</strong></div>
                                <div class="col-xs-9">{{ $appointment->updated_at->format('Y-m-d H:i') }}</div>
                            </div>
                        </div>
                    @endif

                </div>
            </div>
        </div>
    </div>
</div>
@endsection
