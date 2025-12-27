{{-- resources/views/dashboard/patients/show.blade.php --}}
@extends('layouts.dashboard_app')
@section('title','عرض بيانات مريض')

@section('content')
<style>
  .page-head{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:12px}
  .head-actions{display:flex;gap:8px;flex-wrap:wrap}
  .btn-ghost{background:#fff;border:1px solid #e9ecef;color:#0b5db3}
  .btn-ghost:hover{background:#f6f9fe;border-color:#d8e7ff}

  .card-clean{background:#fff;border:1px solid #e9ecef;border-radius:12px;overflow:hidden}
  .card-head{padding:12px 14px;border-bottom:1px solid #eef2f7;display:flex;align-items:center;gap:8px}
  .card-body{padding:14px}

  .tabs-wrap{position:sticky;top:64px;z-index:5;background:#fff;border:1px solid #e9ecef;border-radius:10px;padding:6px}
  .nav-tabs{border-bottom:none;display:flex;gap:6px;flex-wrap:wrap;margin:0}
  .nav-tabs>li>a{border:1px solid #e9ecef;border-radius:8px;padding:8px 12px;color:#334155;font-weight:700}
  .nav-tabs>li.active>a,.nav-tabs>li>a:hover{background:#0b5db3;color:#fff;border-color:#0b5db3}

  .table-shell{background:#fff;border:1px solid #e9ecef;border-radius:12px;overflow:hidden}
  thead th{background:linear-gradient(0deg,#0b5db3 0%,#0b67c5 100%);color:#fff;position:sticky;top:0;z-index:1}
  .table-responsive{overflow-x:auto;white-space:nowrap}
  table th,table td{vertical-align:middle!important;text-align:center}

  .field-row{display:flex;gap:8px;margin-bottom:10px}
  .field-name{width:140px;color:#64748b;font-weight:700}
  .badge-soft-success{background:#eafaf0;color:#10783e;border:1px solid #c9efd7;padding:2px 8px;border-radius:999px;font-weight:700}
  .badge-soft-danger{background:#feeeee;color:#b91c1c;border:1px solid #f8c9c9;padding:2px 8px;border-radius:999px;font-weight:700}

  .profile-mini{display:flex;align-items:center;gap:12px;padding:12px 14px;background:#fff;border:1px solid #e9ecef;border-radius:12px}
  .avatar{width:56px;height:56px;border-radius:50%;background:#0b5db3;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;letter-spacing:.5px;box-shadow:0 6px 14px rgba(11,93,179,.18)}
  .dl-inline{display:grid;grid-template-columns:100px 1fr;gap:8px;width:100%}
  .muted{color:#94a3b8;font-size:12px}

  /* Fix z-index للمودال */
  .modal-backdrop{z-index:5000!important}
  .modal{z-index:5010!important}

  /* مودال أوسع */
  #walkinModal .modal-dialog{width:720px;max-width:95%}
  #walkinModal .modal-header{border-bottom:1px solid #eef2f7}
  #walkinModal .modal-footer{border-top:1px solid #eef2f7}
  #walkinModal .help{font-size:12px;color:#6b7280;margin-top:4px}
</style>

<div class="container-fluid">

  {{-- رأس الصفحة --}}
  <div class="page-head">
    <h3 class="m-0"><i class="fa fa-address-card-o"></i> @yield('title')</h3>
    <div class="head-actions">
      <a class="btn btn-ghost" href="{{ route('patients.index') }}"><i class="fa fa-arrow-right"></i> الرجوع</a>

      @can('patient-edit')
      <a class="btn btn-info" href="{{ route('patients.edit', encrypt($patient->id)) }}"><i class="fa fa-pencil"></i> تعديل</a>
      @endcan

      @can('medical-record-list')
      <a class="btn btn-outline-primary" href="{{ route('patients.dentalChart', encrypt($patient->id)) }}">🦷 مخطط الأسنان</a>
      @endcan

      @can('visit-create')
      <button class="btn btn-primary" data-toggle="modal" data-target="#walkinModal">
        <i class="fa fa-bolt"></i> زيارة طارئة
      </button>
      @endcan
    </div>
  </div>

  <div class="row small-spacing">
    {{-- يسار --}}
    <div class="col-lg-3 col-md-4 col-xs-12">
      <div class="profile-mini">
        <div class="avatar">
          {{ \Illuminate\Support\Str::of($patient->full_name)->trim()->explode(' ')->map(fn($p)=>mb_substr($p,0,1))->take(2)->implode('') }}
        </div>
        <div style="flex:1">
          <div style="font-weight:800">{{ $patient->full_name }}</div>
          <div class="muted">
            @if($patient->gender==='male') ذكر @elseif($patient->gender==='female') أنثى @else - @endif
            • {{ $patient->birth_date ? $patient->birth_date->format('Y-m-d') : '—' }}
          </div>
          <div class="dl-inline" style="margin-top:8px">
            <div class="muted">الهاتف</div><div>{{ $patient->phone ?: '—' }}</div>
            <div class="muted">البريد</div><div>{{ $patient->email ?: '—' }}</div>
          </div>
        </div>
      </div>
    </div>

    {{-- يمين --}}
    <div class="col-lg-9 col-md-8 col-xs-12">
      {{-- تبويبات --}}
      <div class="tabs-wrap">
        <ul class="nav nav-tabs" role="tablist">
          <li class="active"><a href="#tab-basic" role="tab" data-toggle="tab">البيانات الأساسية</a></li>
          <li><a href="#tab-appointments" role="tab" data-toggle="tab">المواعيد</a></li>
          <li><a href="#tab-visits" role="tab" data-toggle="tab">الزيارات</a></li> {{-- ✅ NEW --}}
          <li><a href="#tab-medical-records" role="tab" data-toggle="tab">السجلات الطبية</a></li>
          <li><a href="#tab-attachments" role="tab" data-toggle="tab">المرفقات</a></li>
        </ul>
      </div>

      <div class="card-clean" style="margin-top:12px">
        <div class="card-body">
          <div class="tab-content">

            {{-- 1) الأساسية --}}
            <div role="tabpanel" class="tab-pane fade in active" id="tab-basic">
              <div class="row">
                <div class="col-md-6"><div class="field-row"><div class="field-name">اسم المريض:</div><div>{{ $patient->full_name }}</div></div></div>
                <div class="col-md-3"><div class="field-row"><div class="field-name">الجنس:</div><div>@if($patient->gender==='male') ذكر @elseif($patient->gender==='female') أنثى @else - @endif</div></div></div>
                <div class="col-md-3"><div class="field-row"><div class="field-name">تاريخ الميلاد:</div><div>{{ $patient->birth_date? $patient->birth_date->format('Y-m-d') : '—' }}</div></div></div>
                <div class="col-md-6"><div class="field-row"><div class="field-name">الهاتف:</div><div>{{ $patient->phone ?: '—' }}</div></div></div>
                <div class="col-md-6"><div class="field-row"><div class="field-name">البريد الإلكتروني:</div><div>{{ $patient->email ?: '—' }}</div></div></div>
                <div class="col-md-6"><div class="field-row"><div class="field-name">الحالة:</div><div>@if($patient->active)<span class="badge-soft-success">مفعّل</span>@else<span class="badge-soft-danger">معطّل</span>@endif</div></div></div>

                <div class="col-md-12"><hr></div>

                <div class="col-md-12"><div class="field-row"><div class="field-name">السوابق المرضية:</div><div>{{ $patient->medical_history ?: 'لا توجد بيانات.' }}</div></div></div>
                <div class="col-md-12"><div class="field-row"><div class="field-name">الأدوية الحالية:</div><div>{{ $patient->current_medications ?: 'لا توجد بيانات.' }}</div></div></div>
                <div class="col-md-12"><div class="field-row"><div class="field-name">الحساسية:</div><div>{{ $patient->allergies ?: 'لا توجد بيانات.' }}</div></div></div>
                <div class="col-md-12"><div class="field-row"><div class="field-name">ملاحظات عامة:</div><div>{{ $patient->general_notes ?: 'لا توجد ملاحظات إضافية.' }}</div></div></div>
                <div class="col-md-6"><div class="field-row"><div class="field-name">تاريخ الإنشاء:</div><div>{{ $patient->created_at?->format('Y-m-d H:i') }}</div></div></div>
                @if($patient->updated_at)
                <div class="col-md-6"><div class="field-row"><div class="field-name">آخر تحديث:</div><div>{{ $patient->updated_at->format('Y-m-d H:i') }}</div></div></div>
                @endif
              </div>
            </div>

            {{-- 2) المواعيد --}}
            <div role="tabpanel" class="tab-pane fade" id="tab-appointments">
              <div class="table-shell">
                @if(isset($appointments) && $appointments->isNotEmpty())
                <div class="table-responsive">
                  <table class="table table-striped table-bordered m-0">
                    <thead>
                      <tr><th>#</th><th>الطبيب</th><th>الخدمة</th><th>التاريخ</th><th>الوقت</th><th>المدة</th><th>الحالة</th><th>إجراءات</th></tr>
                    </thead>
                    <tbody>
                      @foreach($appointments as $index => $appointment)
                        @php $statusText = ['scheduled'=>'محجوز','cancelled'=>'ملغى','completed'=>'مكتمل','no_show'=>'لم يحضر'][$appointment->status] ?? $appointment->status; @endphp
                        <tr>
                          <td>{{ $index + 1 }}</td>
                          <td>{{ $appointment->doctor?->full_name ?? '—' }}</td>
                          <td>{{ $appointment->service?->name ?? '—' }}</td>
                          <td>{{ optional($appointment->scheduled_at)->format('Y-m-d') }}</td>
                          <td>{{ optional($appointment->scheduled_at)->format('H:i') }}</td>
                          <td>{{ $appointment->duration_minutes }} دقيقة</td>
                          <td>{{ $statusText }}</td>
                          <td>
                            <a class="btn btn-xs btn-info" href="{{ route('appointments.show', encrypt($appointment->id)) }}">عرض الموعد</a>
                            @can('medical-record-create')
                            <a class="btn btn-xs btn-success" href="{{ route('medical-records.create', ['appointment_id' => $appointment->id]) }}">سجل طبي للموعد</a>
                            @endcan
                          </td>
                        </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>
                @else
                  <p class="text-center text-muted m-0" style="padding:14px">لا توجد مواعيد مسجّلة لهذا المريض.</p>
                @endif
              </div>
            </div>

            {{-- ✅ NEW: 3) الزيارات --}}
            <div role="tabpanel" class="tab-pane fade" id="tab-visits">
              <div class="table-shell">
                <div class="card-head" style="justify-content:space-between">
                  <div><i class="fa fa-stethoscope"></i> زيارات المريض</div>
                  @can('visit-create')
                    <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#walkinModal">
                      <i class="fa fa-bolt"></i> زيارة طارئة
                    </button>
                  @endcan
                </div>

                @if(isset($visits) && $visits->isNotEmpty())
                  <div class="table-responsive">
                    <table class="table table-striped table-bordered m-0">
                      <thead>
                        <tr>
                          <th>#</th>
                          <th>تاريخ الزيارة</th>
                          <th>الطبيب</th>
                          <th>الخدمة</th>
                          <th>موعد مرتبط</th>
                          <th>الحالة</th>
                          <th>إجراءات</th>
                        </tr>
                      </thead>
                      <tbody>
                        @foreach($visits as $index => $visit)
                          @php
                            $vStatus = $visit->status ?? null;
                            $vMap = [
                              'open'      => 'مفتوحة',
                              'closed'    => 'مقفولة',
                              'cancelled' => 'ملغاة',
                            ];
                          @endphp
                          <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ optional($visit->created_at)->format('Y-m-d H:i') }}</td>
                            <td>{{ $visit->doctor?->full_name ?? '—' }}</td>
                            <td>{{ $visit->service?->name ?? '—' }}</td>
                            <td>{{ optional($visit->appointment?->scheduled_at)->format('Y-m-d H:i') ?? '—' }}</td>
                            <td>
                              @if($vStatus)
                                <span class="badge">{{ $vMap[$vStatus] ?? $vStatus }}</span>
                              @else
                                <span class="text-muted">—</span>
                              @endif
                            </td>
                            <td>
                              @can('visit-list')
                                <a class="btn btn-xs btn-info" href="{{ route('visits.show', encrypt($visit->id)) }}">عرض</a>
                              @endcan
                              @can('visit-print')
                                <a class="btn btn-xs btn-primary" href="{{ route('visits.print', encrypt($visit->id)) }}">طباعة</a>
                              @endcan
                            </td>
                          </tr>
                        @endforeach
                      </tbody>
                    </table>
                  </div>
                @else
                  <p class="text-center text-muted m-0" style="padding:14px">لا توجد زيارات مسجّلة لهذا المريض.</p>
                @endif
              </div>
            </div>

            {{-- 4) السجلات الطبية --}}
            <div role="tabpanel" class="tab-pane fade" id="tab-medical-records">
              <div class="table-shell">
                <div class="card-head" style="justify-content:space-between">
                  <div><i class="fa fa-file-medical-o"></i> السجلات الطبية</div>
                  @can('medical-record-create')
                  <a class="btn btn-success btn-sm" href="{{ route('medical-records.create', ['patient_id' => $patient->id]) }}">
                    <i class="fa fa-plus"></i> إضافة سجل
                  </a>
                  @endcan
                </div>
                @if($medicalRecords->isEmpty())
                  <p class="text-center text-muted m-0" style="padding:14px">لا توجد سجلات طبية حالياً.</p>
                @else
                  <div class="table-responsive">
                    <table class="table table-bordered m-0">
                      <thead><tr><th>#</th><th>التاريخ</th><th>الطبيب</th><th>الشكوى</th><th>التشخيص</th><th>موعد مرتبط</th><th>إجراءات</th></tr></thead>
                      <tbody>
                        @foreach($medicalRecords as $index => $record)
                          <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ optional($record->created_at)->format('Y-m-d H:i') }}</td>
                            <td>{{ $record->doctor?->full_name }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($record->chief_complaint, 25) }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($record->diagnosis, 25) }}</td>
                            <td>{{ optional($record->appointment?->scheduled_at)->format('Y-m-d H:i') ?? '—' }}</td>
                            <td>
                              <a class="btn btn-xs btn-info" href="{{ route('medical-records.show', encrypt($record->id)) }}">عرض</a>
                              @can('medical-record-edit')
                              <a class="btn btn-xs btn-primary" href="{{ route('medical-records.edit', encrypt($record->id)) }}">تعديل</a>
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

            {{-- 5) المرفقات --}}
            <div role="tabpanel" class="tab-pane fade" id="tab-attachments">
              <div class="card-clean">
                <div class="card-head"><i class="fa fa-paperclip"></i> مرفقات المريض</div>
                <div class="card-body">
                  @if($patient->attachments->isEmpty())
                    <p class="text-muted m-0">لا توجد مرفقات لهذا المريض.</p>
                  @else
                    <ul class="m-0" style="list-style:inside disc">
                      @foreach($patient->attachments as $att)
                        <li style="margin-bottom:6px">
                          <strong>
                            @switch($att->type)
                              @case('xray') أشعة @break
                              @case('photo') صورة @break
                              @case('report') تقرير @break
                              @case('lab') تحاليل @break
                              @default أخرى
                            @endswitch
                          :</strong>
                          <a href="{{ asset('storage/'.$att->file_path) }}" target="_blank">{{ $att->original_name ?? 'عرض الملف' }}</a>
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
</div>

{{-- مودال الزيارة الطارئة --}}
@can('visit-create')
<div class="modal fade" id="walkinModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">

    <form id="walkinForm" method="POST" action="{{ route('visits.walkin') }}" class="modal-content">
      @csrf
      <input type="hidden" name="patient_id" value="{{ $patient->id }}">

      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        <h4 class="modal-title"><i class="fa fa-bolt"></i> إنشاء زيارة طارئة</h4>
      </div>

      <div class="modal-body">

        {{-- نوع الزيارة --}}
        <div class="form-group">
          <label>نوع الزيارة</label><br>
          <label class="radio-inline"><input type="radio" name="visit_type" value="normal" checked> عادية</label>
          <label class="radio-inline"><input type="radio" name="visit_type" value="followup"> متابعة</label>
          <label class="radio-inline"><input type="radio" name="visit_type" value="emergency"> طارئة</label>
        </div>

        {{-- الأولوية --}}
        <div class="form-group">
          <label>الأولوية</label>
          <select name="priority" class="form-control">
            <option value="medium" selected>متوسطة</option>
            <option value="high">عاجلة</option>
            <option value="low">منخفضة</option>
          </select>
          <small class="text-muted">الأولوية تساعد في فرز غرفة الانتظار.</small>
        </div>

        {{-- الطبيب (مع تعبئة للطبيب الحالي إن وُجد) --}}
        @php
          $auth = auth()->user();
          $prefilledDocId = $auth?->doctor?->id ?? \App\Models\Doctor::where('user_id',$auth->id)->value('id');
        @endphp
        <div class="form-group">
          <label>الطبيب <span class="text-danger">*</span></label>
          <select name="doctor_id" class="form-control" {{ $prefilledDocId ? 'disabled' : '' }} required>
            <option value="">اختر الطبيب</option>
            @foreach(\App\Models\Doctor::where('active',1)->orderBy('full_name')->get(['id','full_name']) as $doc)
              <option value="{{ $doc->id }}" @selected($prefilledDocId==$doc->id)>{{ $doc->full_name }}</option>
            @endforeach
          </select>
          @if($prefilledDocId)
            <input type="hidden" name="doctor_id" value="{{ $prefilledDocId }}">
          @endif
        </div>

        {{-- الخدمة (اختياري) --}}
        <div class="form-group">
          <label>الخدمة (اختياري)</label>
          <select name="service_id" class="form-control">
            <option value="">— بدون —</option>
            @foreach(\App\Models\Service::where('active',1)->orderBy('name')->get(['id','name']) as $svc)
              <option value="{{ $svc->id }}">{{ $svc->name }}</option>
            @endforeach
          </select>
        </div>

        {{-- ملاحظة --}}
        <div class="form-group">
          <label>ملاحظة (اختياري)</label>
          <input type="text" name="notes" class="form-control" placeholder="مثال: ألم شديد منذ أمس">
        </div>

        {{-- إنشاء سجل طبي تلقائي --}}
        <div class="form-group">
          <label>إنشاء سجل طبي تلقائي؟</label>
          <select name="auto_create_record" class="form-control" required>
            <option value="1" selected>نعم — إنشاء تلقائي</option>
            <option value="0">لا — بدون إنشاء</option>
          </select>
        </div>

      </div>

      <div class="modal-footer">
        <button id="walkinSubmit" type="submit" class="btn btn-primary">
          <i class="fa fa-check"></i> حفظ
        </button>
        <button type="button" class="btn btn-default" data-dismiss="modal">إلغاء</button>
      </div>

    </form>

  </div>
</div>
@endcan
@endsection

@push('scripts')
<script>
(function(){
  $('#walkinModal').appendTo('body');

  var $modal = $('#walkinModal');
  var $form  = $('#walkinForm');
  var $btn   = $('#walkinSubmit');

  $modal.on('shown.bs.modal', function(){
    $form.find('select[name="doctor_id"], select, input, textarea')
         .filter(':visible:first').focus();
  });

  $modal.on('hidden.bs.modal', function(){
    if ($form.length && $form[0]) $form[0].reset();
    if ($btn.length){
      $btn.prop('disabled', false);
      if ($btn.data('_old')) $btn.html($btn.data('_old'));
    }
  });

  $form.on('submit', function(){
    if ($btn.length){
      $btn.data('_old', $btn.html());
      $btn.html('<i class="fa fa-spinner fa-spin"></i> جارٍ الحفظ...');
      $btn.prop('disabled', true);
    }
  });
})();
</script>
@endpush
