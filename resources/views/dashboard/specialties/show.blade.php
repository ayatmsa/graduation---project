@extends('layouts.dashboard_app')
@section('title','عرض التخصص')

@section('content')
<div class="container-fluid">
    <div class="pull-right">
        <a class="btn btn-primary" href="{{ route('specialties.index') }}">
            <i class="fa fa-arrow-right"></i> الرجوع
        </a>
        @can('specialty-edit')
            <a class="btn btn-info" href="{{ route('specialties.edit', encrypt($specialty->id)) }}">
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
                <i class="fa fa-stethoscope"></i> تفاصيل التخصص
            </h3>
            <div class="card-content">
                <div class="row">
                    <div class="col-md-6">
                        <div class="row">
                            <div class="col-xs-4"><strong>اسم التخصص:</strong></div>
                            <div class="col-xs-8">{{ $specialty->name }}</div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="row">
                            <div class="col-xs-4"><strong>الحالة:</strong></div>
                            <div class="col-xs-8">
                                @if($specialty->active)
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
                                {{ $specialty->description ?: 'لا يوجد وصف مسجّل لهذا التخصص.' }}
                            </div>
                        </div>
                    </div>

                    <div class="col-md-12" style="margin-top:15px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>تاريخ الإنشاء:</strong></div>
                            <div class="col-xs-8">
                                {{ $specialty->created_at?->format('Y-m-d H:i') }}
                            </div>
                        </div>
                    </div>

                    @if($specialty->updated_at)
                    <div class="col-md-12" style="margin-top:5px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>آخر تحديث:</strong></div>
                            <div class="col-xs-8">
                                {{ $specialty->updated_at->format('Y-m-d H:i') }}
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
