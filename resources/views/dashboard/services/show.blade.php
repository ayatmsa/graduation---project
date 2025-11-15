@extends('layouts.dashboard_app')
@section('title','عرض تفاصيل خدمة')

@section('content')
<div class="container-fluid">
    <div class="pull-right">
        <a class="btn btn-primary" href="{{ route('services.index') }}">
            <i class="fa fa-arrow-right"></i> الرجوع
        </a>
        @can('service-edit')
            <a class="btn btn-info" href="{{ route('services.edit', encrypt($service->id)) }}">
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
                <i class="fa fa-medkit"></i> تفاصيل الخدمة
            </h3>
            <div class="card-content">
                <div class="row">
                    <div class="col-md-6">
                        <div class="row">
                            <div class="col-xs-4"><strong>الاسم:</strong></div>
                            <div class="col-xs-8">{{ $service->name }}</div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="row">
                            <div class="col-xs-4"><strong>الفئة:</strong></div>
                            <div class="col-xs-8">{{ $service->category ?? '-' }}</div>
                        </div>
                    </div>

                    <div class="col-md-6" style="margin-top:10px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>المدة الافتراضية:</strong></div>
                            <div class="col-xs-8">{{ $service->default_duration_minutes }} دقيقة</div>
                        </div>
                    </div>

                    <div class="col-md-6" style="margin-top:10px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>السعر:</strong></div>
                            <div class="col-xs-8">
                                @if(!is_null($service->default_price))
                                    {{ number_format($service->default_price,2) }} د.ل
                                @else
                                    -
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6" style="margin-top:10px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>الحالة:</strong></div>
                            <div class="col-xs-8">
                                @if($service->active)
                                    <span class="notice" style="background: green;color:white">مفعل</span>
                                @else
                                    <span class="notice notice-danger">معطل</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="col-md-12" style="margin-top:15px;">
                        <div class="row">
                            <div class="col-xs-2"><strong>الوصف:</strong></div>
                            <div class="col-xs-10">
                                {{ $service->description ?: 'لا يوجد وصف مسجّل لهذه الخدمة.' }}
                            </div>
                        </div>
                    </div>

                    <div class="col-md-12" style="margin-top:15px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>تاريخ الإنشاء:</strong></div>
                            <div class="col-xs-8">{{ $service->created_at?->format('Y-m-d H:i') }}</div>
                        </div>
                    </div>

                    @if($service->updated_at)
                    <div class="col-md-12" style="margin-top:5px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>آخر تحديث:</strong></div>
                            <div class="col-xs-8">{{ $service->updated_at->format('Y-m-d H:i') }}</div>
                        </div>
                    </div>
                    @endif

                </div>
            </div>
        </div>
    </div>
</div>
@endsection
