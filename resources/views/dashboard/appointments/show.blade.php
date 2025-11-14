@extends('layouts.dashboard_app')
@section('title','عرض بيانات موعد')

@section('content')
<div class="container-fluid">
    <div class="pull-right">
        <a class="btn btn-primary"
           href="{{ route('appointments.manageByPatient', ['q' => $appointment->patient?->phone ?? $appointment->patient?->full_name]) }}">
            <i class="fa fa-arrow-right"></i> الرجوع لإدارة مواعيد المريض
        </a>

        @can('appointment-edit')
            <a class="btn btn-info" href="{{ route('appointments.edit', encrypt($appointment->id)) }}">
                <i class="fa fa-pencil"></i> تعديل
            </a>
        @endcan
    </div>
</div>

<br><br>

<div class="row small-spacing">
    <div class="col-lg-9 col-xs-12">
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
                        <div class="row">
                            <div class="col-xs-4"><strong>المريض:</strong></div>
                            <div class="col-xs-8">{{ $appointment->patient?->full_name ?? '-' }}</div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="row">
                            <div class="col-xs-4"><strong>الطبيب:</strong></div>
                            <div class="col-xs-8">{{ $appointment->doctor?->full_name ?? '-' }}</div>
                        </div>
                    </div>

                    <div class="col-md-6" style="margin-top:10px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>التاريخ:</strong></div>
                            <div class="col-xs-8">
                                {{ $appointment->scheduled_at?->format('Y-m-d') }}
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6" style="margin-top:10px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>الوقت:</strong></div>
                            <div class="col-xs-8">
                                {{ $appointment->scheduled_at?->format('H:i') }}
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6" style="margin-top:10px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>المدة:</strong></div>
                            <div class="col-xs-8">{{ $appointment->duration_minutes }} دقيقة</div>
                        </div>
                    </div>

                    <div class="col-md-6" style="margin-top:10px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>الحالة:</strong></div>
                            <div class="col-xs-8">{{ $statusText }}</div>
                        </div>
                    </div>

                    @if($appointment->status === 'cancelled')
                        <div class="col-md-12" style="margin-top:10px;">
                            <div class="row">
                                <div class="col-xs-3"><strong>سبب الإلغاء:</strong></div>
                                <div class="col-xs-9">{{ $appointment->cancel_reason ?: '-' }}</div>
                            </div>
                        </div>
                    @endif

                    <div class="col-md-12" style="margin-top:15px;">
                        <div class="row">
                            <div class="col-xs-3"><strong>ملاحظات:</strong></div>
                            <div class="col-xs-9">
                                {{ $appointment->notes ?: 'لا توجد ملاحظات.' }}
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6" style="margin-top:15px;">
                        <div class="row">
                            <div class="col-xs-5"><strong>أنشئ بواسطة:</strong></div>
                            <div class="col-xs-7">
                                {{ $appointment->creator?->username ?? '-' }}
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6" style="margin-top:15px;">
                        <div class="row">
                            <div class="col-xs-5"><strong>تاريخ الإنشاء:</strong></div>
                            <div class="col-xs-7">
                                {{ $appointment->created_at?->format('Y-m-d H:i') }}
                            </div>
                        </div>
                    </div>

                    @if($appointment->updated_at)
                    <div class="col-md-12" style="margin-top:5px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>آخر تحديث:</strong></div>
                            <div class="col-xs-8">
                                {{ $appointment->updated_at->format('Y-m-d H:i') }}
                            </div>
                        </div>
                    </div>
                    @endif

                </div>
            </div>
        </div>
    </div>
</div>
@endsection
