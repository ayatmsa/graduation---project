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
        @can('medical-record-list')
<a class="btn btn-outline-primary"
   href="{{ route('patients.dentalChart', encrypt($patient->id)) }}">
   🦷 مخطط الأسنان
</a>
@endcan
@can('visit-create')
<form method="POST" action="{{ route('visits.walkin') }}" class="d-flex gap-2">
  @csrf
  <input type="hidden" name="patient_id" value="{{ $patient->id }}">
  <select name="doctor_id" class="form-control form-control-sm" required>
    <option value="">اختر الطبيب</option>
    @foreach(\App\Models\Doctor::where('active',1)->orderBy('full_name')->get(['id','full_name']) as $d)
      <option value="{{ $d->id }}">{{ $d->full_name }}</option>
    @endforeach
  </select>
  <input type="text" name="notes" class="form-control form-control-sm" placeholder="ملاحظة (اختياري)">
  <button class="btn btn-primary btn-sm">زيارة طارئة</button>
</form>
@endcan
    </div>
</div>

<br><br>

<div class="row small-spacing">
    <div class="col-lg-9 col-xs-12">
        <div class="box-content card">
            <h3 class="box-title"><i class="fa fa-user"></i> بيانات المريض</h3>
            <div class="card-content">

                {{-- Tabs --}}
                <ul class="nav nav-tabs" role="tablist">
                    <li class="active">
                        <a href="#tab-basic" role="tab" data-toggle="tab">البيانات الأساسية</a>
                    </li>
                    <li>
                        <a href="#tab-appointments" role="tab" data-toggle="tab">المواعيد</a>
                    </li>
                    <li>
                        <a href="#tab-medical-records" role="tab" data-toggle="tab">السجلات الطبية</a>
                    </li>
                    <li>
                        <a href="#tab-attachments" role="tab" data-toggle="tab">المرفقات</a>
                    </li>
                </ul>

                <div class="tab-content" style="margin-top:15px;">

                    {{-- 1) البيانات الأساسية (نفس القديم تقريباً) --}}
                    <div role="tabpanel" class="tab-pane fade in active" id="tab-basic">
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

                    {{-- 2) المواعيد (نفس اللي كان تحت قبل بس جوّا تاب) --}}
                    <div role="tabpanel" class="tab-pane fade" id="tab-appointments">
                        <div class="box-content">
                            <h4 class="box-title"><i class="fa fa-calendar"></i> مواعيد هذا المريض</h4>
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

                                                            @can('medical-record-create')
                                                                <a href="{{ route('medical-records.create', ['appointment_id' => $appointment->id]) }}"
                                                                   class="btn btn-xs btn-success">
                                                                    سجل طبي للموعد
                                                                </a>
                                                            @endcan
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

                    {{-- 3) السجلات الطبية --}}
                    <div role="tabpanel" class="tab-pane fade" id="tab-medical-records">
                        <div class="box-content">
                            <div class="clearfix" style="margin-bottom:10px;">
                                @can('medical-record-create')
                                    <a class="btn btn-success"
                                       href="{{ route('medical-records.create', ['patient_id' => $patient->id]) }}">
                                        <i class="fa fa-plus"></i> إضافة سجل طبي جديد
                                    </a>
                                @endcan
                            </div>

                            <div class="card-content">
                                @if($medicalRecords->isEmpty())
                                    <p class="text-muted text-center" style="margin:10px 0;">
                                        لا توجد سجلات طبية لهذا المريض حالياً.
                                    </p>
                                @else
                                    <div class="table-responsive">
                                        <table class="table table-bordered">
                                            <thead class="bg-info text-white">
                                                <tr>
                                                    <th>#</th>
                                                    <th>التاريخ</th>
                                                    <th>الطبيب</th>
                                                    <th>الشكوى</th>
                                                    <th>التشخيص</th>
                                                    <th>موعد مرتبط</th>
                                                    <th>إجراءات</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                            @foreach($medicalRecords as $index => $record)
                                                <tr>
                                                    <td>{{ $index + 1 }}</td>
                                                    <td>{{ optional($record->created_at)->format('Y-m-d H:i') }}</td>
                                                    <td>{{  $record->doctor?->full_name  }}</td>
                                                    <td>{{ \Illuminate\Support\Str::limit($record->chief_complaint, 25) }}</td>
                                                    <td>{{ \Illuminate\Support\Str::limit($record->diagnosis, 25) }}</td>
                                                    <td>
                                                        @if($record->appointment)
                                                            {{ $record->appointment->scheduled_at }}
                                                        @else
                                                            -
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <a href="{{ route('medical-records.show', encrypt($record->id)) }}"
                                                           class="btn btn-xs btn-info">
                                                            عرض
                                                        </a>
                                                        @can('medical-record-edit')
                                                            <a href="{{ route('medical-records.edit', encrypt($record->id)) }}"
                                                               class="btn btn-xs btn-primary">
                                                                تعديل
                                                            </a>
                                                        @endcan
                                                    </td>
                                                </tr>
                                            @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- 4) المرفقات --}}
                    <div role="tabpanel" class="tab-pane fade" id="tab-attachments">
                        <div class="box-content">
                            <h4 class="box-title"><i class="fa fa-paperclip"></i> مرفقات المريض</h4>
                            <div class="card-content">
                                @if($patient->attachments->isEmpty())
                                    <p class="text-muted">لا توجد مرفقات لهذا المريض.</p>
                                @else
                                    <ul>
                                        @foreach($patient->attachments as $att)
                                            <li style="margin-bottom:5px;">
                                                <strong>
                                                    @switch($att->type)
                                                        @case('xray') أشعة @break
                                                        @case('photo') صورة @break
                                                        @case('report') تقرير @break
                                                        @case('lab') تحاليل @break
                                                        @default أخرى
                                                    @endswitch
                                                :</strong>
                                                <a href="{{ asset('storage/'.$att->file_path) }}" target="_blank">
                                                    {{ $att->original_name ?? 'عرض الملف' }}
                                                </a>
                                                @if($att->notes) - {{ $att->notes }} @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>
                    </div>

                </div> {{-- /tab-content --}}
            </div>
        </div>
    </div>
</div>
@endsection
