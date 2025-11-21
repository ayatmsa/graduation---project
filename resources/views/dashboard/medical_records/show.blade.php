@extends('layouts.dashboard_app')
@section('title','عرض سجل طبي')

@section('content')
<div class="container-fluid">
    <div class="pull-right">

        {{-- رجوع لملف المريض --}}
        @if($medicalRecord->patient)
            <a class="btn btn-primary"
               href="{{ route('patients.show', encrypt($medicalRecord->patient->id)) }}">
                <i class="fa fa-arrow-right"></i> الرجوع لملف المريض
            </a>
        @endif
@can('medical-record-list')
    <a class="btn btn-warning"
       href="{{ route('medical-records.print', encrypt($medicalRecord->id)) }}"
       target="_blank">
        <i class="fa fa-print"></i> طباعة / PDF
    </a>
@endcan
        {{-- رجوع لقائمة السجلات (لو عندك index) --}}
        @can('medical-record-list')
            <a class="btn btn-default"
               href="{{ route('medical-records.index') }}">
                قائمة السجلات الطبية
            </a>
        @endcan

        {{-- تعديل السجل --}}
        @can('medical-record-edit')
            <a class="btn btn-info"
               href="{{ route('medical-records.edit', encrypt($medicalRecord->id)) }}">
                <i class="fa fa-pencil"></i> تعديل
            </a>
        @endcan
    </div>
</div>

<br><br>

<div class="row small-spacing">
    <div class="col-lg-10 col-xs-12">

        <div class="box-content card">
            <h3 class="box-title">
                <i class="fa fa-file-medical"></i> بيانات السجل الطبي
            </h3>
            <div class="card-content">

                {{-- Tabs --}}
                <ul class="nav nav-tabs" role="tablist">
                    <li class="active">
                        <a href="#tab-summary" role="tab" data-toggle="tab">ملخص السجل</a>
                    </li>
                    <li>
                        <a href="#tab-procedures" role="tab" data-toggle="tab">إجراءات الأسنان</a>
                    </li>
                    <li>
                        <a href="#tab-attachments" role="tab" data-toggle="tab">المرفقات</a>
                    </li>
                </ul>

                <div class="tab-content" style="margin-top:15px;">

                    {{-- 1) ملخص السجل --}}
                    <div role="tabpanel" class="tab-pane fade in active" id="tab-summary">
                        <div class="row">

                            {{-- المريض --}}
                            <div class="col-md-6">
                                <div class="row">
                                    <div class="col-xs-4"><strong>المريض:</strong></div>
                                    <div class="col-xs-8">
                                        @if($medicalRecord->patient)
                                            {{ $medicalRecord->patient->full_name }}
                                        @else
                                            -
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- الطبيب --}}
                            <div class="col-md-6">
                                <div class="row">
                                    <div class="col-xs-4"><strong>الطبيب:</strong></div>
                                    <div class="col-xs-8">
                                        {{ $medicalRecord->doctor?->full_name ?? '-' }}
                                    </div>
                                </div>
                            </div>

                            {{-- نوع السجل --}}
                            <div class="col-md-4" style="margin-top:10px;">
                                <div class="row">
                                    <div class="col-xs-5"><strong>نوع السجل:</strong></div>
                                    <div class="col-xs-7">
                                        @php
                                            $typeText = [
                                                'dental'      => 'سجل أسنان',
                                                'consult'     => 'استشارة',
                                                'follow_up'   => 'متابعة',
                                                'emergency'   => 'حالة طارئة',
                                            ][$medicalRecord->record_type] ?? $medicalRecord->record_type;
                                        @endphp
                                        {{ $typeText }}
                                    </div>
                                </div>
                            </div>

                            {{-- موعد مرتبط --}}
                            <div class="col-md-4" style="margin-top:10px;">
                                <div class="row">
                                    <div class="col-xs-5"><strong>موعد مرتبط:</strong></div>
                                    <div class="col-xs-7">
                                        @if($medicalRecord->appointment)
                                            {{ optional($medicalRecord->appointment->scheduled_at)->format('Y-m-d H:i') }}
                                            <br>
                                            <small>
                                                د. {{ $medicalRecord->appointment->doctor?->full_name ?? '-' }} /
                                                {{ $medicalRecord->appointment->service?->name ?? '-' }}
                                            </small>
                                        @else
                                            -
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- الزيارة القادمة --}}
                            <div class="col-md-4" style="margin-top:10px;">
                                <div class="row">
                                    <div class="col-xs-5"><strong>زيارة متابعة:</strong></div>
                                    <div class="col-xs-7">
                                        {{ $medicalRecord->next_visit_date ?? '-' }}
                                    </div>
                                </div>
                            </div>

                            {{-- التاريخ --}}
                            <div class="col-md-6" style="margin-top:10px;">
                                <div class="row">
                                    <div class="col-xs-5"><strong>تاريخ إنشاء السجل:</strong></div>
                                    <div class="col-xs-7">
                                        {{ $medicalRecord->created_at?->format('Y-m-d H:i') }}
                                    </div>
                                </div>
                            </div>

                            @if($medicalRecord->updated_at)
                                <div class="col-md-6" style="margin-top:10px;">
                                    <div class="row">
                                        <div class="col-xs-5"><strong>آخر تحديث:</strong></div>
                                        <div class="col-xs-7">
                                            {{ $medicalRecord->updated_at->format('Y-m-d H:i') }}
                                        </div>
                                    </div>
                                </div>
                            @endif

                            {{-- الشكوى --}}
                            <div class="col-md-12" style="margin-top:15px;">
                                <div class="row">
                                    <div class="col-xs-3"><strong>الشكوى الرئيسية:</strong></div>
                                    <div class="col-xs-9">
                                        {{ $medicalRecord->chief_complaint ?: 'لا توجد بيانات.' }}
                                    </div>
                                </div>
                            </div>

                            {{-- التشخيص --}}
                            <div class="col-md-12" style="margin-top:15px;">
                                <div class="row">
                                    <div class="col-xs-3"><strong>التشخيص:</strong></div>
                                    <div class="col-xs-9">
                                        {{ $medicalRecord->diagnosis ?: 'لا توجد بيانات.' }}
                                    </div>
                                </div>
                            </div>

                            {{-- خطة العلاج --}}
                            <div class="col-md-12" style="margin-top:15px;">
                                <div class="row">
                                    <div class="col-xs-3"><strong>خطة العلاج:</strong></div>
                                    <div class="col-xs-9">
                                        {{ $medicalRecord->treatment_plan ?: 'لا توجد خطة علاج مسجّلة.' }}
                                    </div>
                                </div>
                            </div>

                            {{-- ملاحظات --}}
                            <div class="col-md-12" style="margin-top:15px;">
                                <div class="row">
                                    <div class="col-xs-3"><strong>ملاحظات إضافية:</strong></div>
                                    <div class="col-xs-9">
                                        {{ $medicalRecord->notes ?: 'لا توجد ملاحظات.' }}
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    {{-- 2) إجراءات الأسنان --}}
                    <div role="tabpanel" class="tab-pane fade" id="tab-procedures">
                        <div class="card-content">
                            @if($medicalRecord->procedures->isEmpty())
                                <p class="text-muted text-center" style="margin:10px 0;">
                                    لا توجد إجراءات أسنان مسجّلة في هذا السجل.
                                </p>
                            @else
                                <div class="table-responsive">
                                    <table class="table table-striped table-bordered">
                                        <thead class="bg-info text-white">
                                            <tr>
                                                <th>#</th>
                                                <th>رقم السن</th>
                                                <th>السطح</th>
                                                <th>الخدمة/الإجراء</th>
                                                <th>الحالة</th>
                                                <th>المبلغ</th>
                                                <th>الخصم</th>
                                                <th>الإجمالي</th>
                                                <th>ملاحظات</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($medicalRecord->procedures as $index => $proc)
                                                @php
                                                    $statusText = [
                                                        'planned'      => 'مخطط',
                                                        'in_progress'  => 'قيد التنفيذ',
                                                        'done'         => 'منفّذ',
                                                        'cancelled'    => 'ملغى',
                                                    ][$proc->status] ?? $proc->status;
                                                @endphp
                                                <tr>
                                                    <td>{{ $index + 1 }}</td>
                                                    <td>{{ $proc->tooth_number }}</td>
                                                    <td>{{ $proc->tooth_surface ?? '-' }}</td>
                                                    <td>{{ $proc->service?->name ?? '-' }}</td>
                                                    <td>{{ $statusText ?? '-' }}</td>
                                                    <td>
                                                        @if(!is_null($proc->amount))
                                                            {{ number_format($proc->amount,2) }}
                                                        @else
                                                            -
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if(!is_null($proc->discount))
                                                            {{ number_format($proc->discount,2) }}
                                                        @else
                                                            -
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if(!is_null($proc->total))
                                                            {{ number_format($proc->total,2) }}
                                                        @else
                                                            -
                                                        @endif
                                                    </td>
                                                    <td>{{ $proc->notes ?? '-' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- 3) المرفقات --}}
                    <div role="tabpanel" class="tab-pane fade" id="tab-attachments">
                        <div class="card-content">
                            @if($medicalRecord->attachments->isEmpty())
                                <p class="text-muted">
                                    لا توجد مرفقات مرتبطة بهذا السجل.
                                </p>
                            @else
                                <ul class="list-unstyled">
                                    @foreach($medicalRecord->attachments as $att)
                                        <li style="margin-bottom:8px;">
                                            <strong>
                                                @switch($att->type)
                                                    @case('xray') أشعة @break
                                                    @case('photo') صورة @break
                                                    @case('report') تقرير @break
                                                    @case('lab') تحاليل @break
                                                    @default أخرى
                                                @endswitch
                                            :</strong>

                                            <a href="{{ asset('storage/'.$att->file_path) }}"
                                               target="_blank">
                                                {{ $att->original_name ?? 'عرض الملف' }}
                                            </a>

                                            @if($att->notes)
                                                - <small>{{ $att->notes }}</small>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>

                </div> {{-- /tab-content --}}

            </div>
        </div>

    </div>
</div>
@endsection
