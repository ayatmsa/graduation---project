@extends('layouts.dashboard_app')
@section('title','عرض بيانات طبيب')

@section('content')
@php
    // أسماء أيام الأسبوع حسب الـ weekday المخزن (0-6)
    $weekdaysMap = [
        0 => 'الأحد',
        1 => 'الإثنين',
        2 => 'الثلاثاء',
        3 => 'الأربعاء',
        4 => 'الخميس',
        5 => 'الجمعة',
        6 => 'السبت',
    ];
@endphp

<div class="container-fluid">
    <div class="pull-right">
        <a class="btn btn-primary" href="{{ route('doctors.index') }}">
            <i class="fa fa-arrow-right"></i> الرجوع
        </a>

        @can('doctor-edit')
            <a class="btn btn-info" href="{{ route('doctors.edit', encrypt($doctor->id)) }}">
                <i class="fa fa-pencil"></i> تعديل
            </a>
        @endcan

        @can('doctor-schedule-manage')
            <a class="btn btn-warning" href="{{ route('doctors.schedule.edit', encrypt($doctor->id)) }}">
                <i class="fa fa-clock-o"></i> إدارة دوام الطبيب
            </a>
        @endcan
    </div>
</div>

<br><br>

<div class="row small-spacing">
    <div class="col-lg-8 col-xs-12">
        <div class="box-content card">
            <h3 class="box-title">
                <i class="fa fa-user-md"></i> تفاصيل الطبيب
            </h3>
            <div class="card-content">
                <div class="row">

                    {{-- بيانات أساسية --}}
                    <div class="col-md-6">
                        <div class="row">
                            <div class="col-xs-4"><strong>الاسم الكامل:</strong></div>
                            <div class="col-xs-8">{{ $doctor->full_name }}</div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="row">
                            <div class="col-xs-4"><strong>التخصص:</strong></div>
                            <div class="col-xs-8">{{ $doctor->specialty?->name ?? '-' }}</div>
                        </div>
                    </div>

                    <div class="col-md-6" style="margin-top:10px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>الحساب المرتبط:</strong></div>
                            <div class="col-xs-8">
                                {{ $doctor->user?->email ?? '-' }}
                                @if($doctor->user)
                                    <span class="text-muted">({{ $doctor->user->username }})</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6" style="margin-top:10px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>رقم الرخصة:</strong></div>
                            <div class="col-xs-8">{{ $doctor->license_number ?? '-' }}</div>
                        </div>
                    </div>

                    <div class="col-md-6" style="margin-top:10px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>رقم الهاتف:</strong></div>
                            <div class="col-xs-8">{{ $doctor->phone ?? '-' }}</div>
                        </div>
                    </div>

                    <div class="col-md-6" style="margin-top:10px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>الحالة:</strong></div>
                            <div class="col-xs-8">
                                @if($doctor->active)
                                    <span class="notice" style="background: green;color:white">مفعل</span>
                                @else
                                    <span class="notice notice-danger">معطل</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="col-md-12" style="margin-top:15px;">
                        <div class="row">
                            <div class="col-xs-2"><strong>ملاحظات:</strong></div>
                            <div class="col-xs-10">
                                {{ $doctor->notes ?: 'لا توجد ملاحظات مسجلة لهذا الطبيب.' }}
                            </div>
                        </div>
                    </div>

                    <div class="col-md-12" style="margin-top:15px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>تاريخ الإنشاء:</strong></div>
                            <div class="col-xs-8">{{ $doctor->created_at?->format('Y-m-d H:i') }}</div>
                        </div>
                    </div>

                    @if($doctor->updated_at)
                    <div class="col-md-12" style="margin-top:5px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>آخر تحديث:</strong></div>
                            <div class="col-xs-8">{{ $doctor->updated_at->format('Y-m-d H:i') }}</div>
                        </div>
                    </div>
                    @endif

                </div>
            </div>
        </div>
    </div>
</div>

{{-- جدول أوقات الدوام --}}
<div class="row small-spacing">
    <div class="col-lg-8 col-xs-12">
        <div class="box-content card white">
            <h3 class="box-title">
                <i class="fa fa-clock-o"></i> أوقات دوام الطبيب
            </h3>
            <div class="card-content">
                @if($doctor->workingHours->isEmpty())
                    <p class="text-muted text-center">
                        لا توجد أوقات دوام مسجّلة لهذا الطبيب حالياً.
                    </p>
                @else
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead class="bg-primary text-white">
                                <tr>
                                    <th>اليوم</th>
                                    <th>من</th>
                                    <th>إلى</th>
                                    <th>الحالة</th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach($doctor->workingHours as $wh)
                                <tr>
                                    <td>{{ $weekdaysMap[$wh->weekday] ?? $wh->weekday }}</td>
                                    <td>{{ \Illuminate\Support\Str::limit($wh->start_time, 5, '') }}</td>
                                    <td>{{ \Illuminate\Support\Str::limit($wh->end_time, 5, '') }}</td>
                                    <td>
                                        @if($wh->active)
                                            <span class="notice" style="background: green;color:white">مفعل</span>
                                        @else
                                            <span class="notice notice-danger">معطل</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @can('doctor-schedule-manage')
                    <a href="{{ route('doctors.schedule.edit', encrypt($doctor->id)) }}"
                       class="btn btn-warning btn-sm" style="margin-top:10px;">
                        <i class="fa fa-edit"></i> تعديل أوقات الدوام والإجازات
                    </a>
                @endcan
            </div>
        </div>
    </div>
</div>

{{-- أيام الإجازات --}}
<div class="row small-spacing">
    <div class="col-lg-8 col-xs-12">
        <div class="box-content card white">
            <h3 class="box-title">
                <i class="fa fa-bed"></i> أيام الإجازات
            </h3>
            <div class="card-content">
                @if($doctor->dayOffs->isEmpty())
                    <p class="text-muted text-center">
                        لا توجد أيام إجازة مسجّلة لهذا الطبيب.
                    </p>
                @else
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead class="bg-primary text-white">
                                <tr>
                                    <th>التاريخ</th>
                                    <th>السبب</th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach($doctor->dayOffs as $off)
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($off->off_date)->format('Y-m-d') }}</td>
                                    <td>{{ $off->reason ?: '-' }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @can('doctor-schedule-manage')
                    <a href="{{ route('doctors.schedule.edit', encrypt($doctor->id)) }}"
                       class="btn btn-warning btn-sm" style="margin-top:10px;">
                        <i class="fa fa-edit"></i> إدارة الإجازات من شاشة الدوام
                    </a>
                @endcan
            </div>
        </div>
    </div>
</div>
@endsection
