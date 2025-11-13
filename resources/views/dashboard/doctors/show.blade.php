@extends('layouts.dashboard_app')
@section('title','عرض بيانات طبيب')

@section('content')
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
                            <div class="col-xs-8">{{ $doctor->user?->email ?? '-' }}</div>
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
@endsection
