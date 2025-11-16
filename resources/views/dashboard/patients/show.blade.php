@extends('layouts.dashboard_app')
@section('title','عرض بيانات مريض')

@section('content')
<div class="container-fluid">
    <div class="pull-right">
        <a class="btn btn-primary" href="{{ route('patients.index') }}">الرجوع</a>
        @can('patient-edit')
            <a class="btn btn-info" href="{{ route('patients.edit', encrypt($patient->id)) }}">
                <i class="fa fa-pencil"></i> تعديل
            </a>
        @endcan
    </div>
</div>

<br><br>

<div class="row small-spacing">
    <div class="col-lg-9 col-xs-12">
        {{-- بطاقة بيانات المريض --}}
        <div class="box-content card">
            <h3 class="box-title"><i class="fa fa-user"></i> بيانات المريض</h3>
            <div class="card-content">

                <div class="row">
                    <div class="col-md-6">
                        <div class="row">
                            <div class="col-xs-4"><strong>اسم المريض:</strong></div>
                            <div class="col-xs-8">{{ $patient->full_name }}</div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="row">
                            <div class="col-xs-5"><strong>الجنس:</strong></div>
                            <div class="col-xs-7">
                                @if($patient->gender === 'male')
                                    ذكر
                                @elseif($patient->gender === 'female')
                                    أنثى
                                @else
                                    -
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="row">
                            <div class="col-xs-5"><strong>تاريخ الميلاد:</strong></div>
                            <div class="col-xs-7">
                                {{ $patient->birth_date ? $patient->birth_date->format('Y-m-d') : '-' }}
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6" style="margin-top:10px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>الهاتف:</strong></div>
                            <div class="col-xs-8">{{ $patient->phone ?? '-' }}</div>
                        </div>
                    </div>

                    <div class="col-md-6" style="margin-top:10px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>البريد الإلكتروني:</strong></div>
                            <div class="col-xs-8">{{ $patient->email ?? '-' }}</div>
                        </div>
                    </div>

                    <div class="col-md-6" style="margin-top:10px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>الحالة:</strong></div>
                            <div class="col-xs-8">
                                @if($patient->active)
                                    <span class="notice" style="background: green;color:white">مفعل</span>
                                @else
                                    <span class="notice notice-danger">معطل</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="col-md-12" style="margin-top:20px;">
                        <div class="row">
                            <div class="col-xs-3"><strong>السوابق المرضية:</strong></div>
                            <div class="col-xs-9">
                                {{ $patient->medical_history ?: 'لا توجد بيانات.' }}
                            </div>
                        </div>
                    </div>

                    <div class="col-md-12" style="margin-top:15px;">
                        <div class="row">
                            <div class="col-xs-3"><strong>الأدوية الحالية:</strong></div>
                            <div class="col-xs-9">
                                {{ $patient->current_medications ?: 'لا توجد بيانات.' }}
                            </div>
                        </div>
                    </div>

                    <div class="col-md-12" style="margin-top:15px;">
                        <div class="row">
                            <div class="col-xs-3"><strong>الحساسية من الأدوية:</strong></div>
                            <div class="col-xs-9">
                                {{ $patient->allergies ?: 'لا توجد بيانات.' }}
                            </div>
                        </div>
                    </div>

                    <div class="col-md-12" style="margin-top:15px;">
                        <div class="row">
                            <div class="col-xs-3"><strong>ملاحظات عامة:</strong></div>
                            <div class="col-xs-9">
                                {{ $patient->general_notes ?: 'لا توجد ملاحظات إضافية.' }}
                            </div>
                        </div>
                    </div>

                    <div class="col-md-12" style="margin-top:15px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>تاريخ الإنشاء:</strong></div>
                            <div class="col-xs-8">
                                {{ $patient->created_at?->format('Y-m-d H:i') }}
                            </div>
                        </div>
                    </div>

                    @if($patient->updated_at)
                    <div class="col-md-12" style="margin-top:5px;">
                        <div class="row">
                            <div class="col-xs-4"><strong>آخر تحديث:</strong></div>
                            <div class="col-xs-8">
                                {{ $patient->updated_at->format('Y-m-d H:i') }}
                            </div>
                        </div>
                    </div>
                    @endif

                </div>

            </div>
        </div>

        {{-- بطاقة مواعيد المريض --}}
        <div class="box-content card">
            <h3 class="box-title"><i class="fa fa-calendar"></i> مواعيد هذا المريض</h3>
            <div class="card-content">
                @if(isset($appointments) && $appointments->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead class="bg-primary text-white">
                                <tr>
                                    <th>#</th>
                                    <th>الطبيب</th>
                                    <th>الخدمة</th>
                                    <th>التاريخ</th>
                                    <th>الوقت</th>
                                    <th>المدة</th>
                                    <th>الحالة</th>
                                    <th>إجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($appointments as $index => $appointment)
                                    @php
                                        $statusText = [
                                            'scheduled' => 'محجوز',
                                            'cancelled' => 'ملغى',
                                            'completed' => 'مكتمل',
                                            'no_show'   => 'لم يحضر',
                                        ][$appointment->status] ?? $appointment->status;
                                    @endphp
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>{{ $appointment->doctor?->full_name ?? '-' }}</td>
                                        <td>{{ $appointment->service?->name ?? '-' }}</td>
                                        <td>{{ $appointment->scheduled_at?->format('Y-m-d') }}</td>
                                        <td>{{ $appointment->scheduled_at?->format('H:i') }}</td>
                                        <td>{{ $appointment->duration_minutes }} دقيقة</td>
                                        <td>{{ $statusText }}</td>
                                        <td>
                                            <a href="{{ route('appointments.show', encrypt($appointment->id)) }}"
                                               class="btn btn-xs btn-info">
                                                عرض الموعد
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-muted text-center" style="margin:10px 0;">
                        لا توجد مواعيد مسجّلة لهذا المريض.
                    </p>
                @endif
            </div>
        </div>

    </div>
</div>
@endsection
