@extends('layouts.dashboard_app')
@section('title','زيارة #'.$visit->id)

@section('content')
<style>
  /* ========== نفس لغة التصميم السابقة ========== */
  .page-head{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:12px}
  .head-actions{display:flex;gap:8px;flex-wrap:wrap}
  .btn-ghost{background:#fff;border:1px solid #e9ecef;color:#0b5db3}
  .btn-ghost:hover{background:#f6f9fe;border-color:#d8e7ff}

  .card-clean{background:#fff;border:1px solid #e9ecef;border-radius:12px;overflow:hidden}
  .card-head{padding:12px 14px;border-bottom:1px solid #eef2f7;display:flex;align-items:center;gap:8px;justify-content:space-between}
  .card-body{padding:14px}

  .badge-soft-success{background:#eafaf0;color:#10783e;border:1px solid #c9efd7;padding:2px 8px;border-radius:999px;font-weight:700}
  .badge-soft-danger{background:#feeeee;color:#b91c1c;border:1px solid #f8c9c9;padding:2px 8px;border-radius:999px;font-weight:700}
  .badge-soft-secondary{background:#eef2f7;color:#334155;border:1px solid #dbe4f1;padding:2px 8px;border-radius:999px;font-weight:700}

  .dl-inline{display:grid;grid-template-columns:160px 1fr;gap:8px}
  .muted{color:#94a3b8;font-size:12px}

  .list-clean{list-style:none;margin:0;padding:0}
  .list-clean li{display:flex;gap:8px;margin-bottom:8px}
  .list-clean b{min-width:140px;color:#64748b}

  .timeline{list-style:none;padding:0;margin:0}
  .timeline li{position:relative;padding:10px 12px 10px 12px;border:1px solid #eef2f7;border-radius:10px;margin-bottom:8px;background:#fff}
  .timeline small{color:#6b7280}

  .pill{display:inline-block;padding:2px 8px;border-radius:999px;font-weight:700;border:1px solid #e9ecef;background:#f8fafc;color:#334155}

  .btn-xs{padding:4px 8px;font-size:12px;border-radius:6px}
</style>

<div class="container-fluid">
  {{-- رأس الصفحة --}}
  <div class="page-head">
    <h3 class="m-0">
      <i class="fa fa-stethoscope"></i>
      @yield('title')
      @php
        $statusBadge = $visit->status==='open' ? 'badge-soft-success' : ($visit->status==='closed' ? 'badge-soft-secondary' : 'badge-soft-danger');
        $statusText  = ['open'=>'مفتوحة','closed'=>'مقفلة','cancelled'=>'ملغاة'][$visit->status] ?? $visit->status;
      @endphp
      <span class="{{ $statusBadge }}" style="margin-right:6px">{{ $statusText }}</span>
    </h3>

    <div class="head-actions">
      <a href="{{ route('visits.index') }}" class="btn btn-ghost">
        <i class="fa fa-arrow-right"></i> رجوع للزيارات
      </a>
      <a href="{{ route('patients.show', encrypt($visit->patient_id)) }}" class="btn btn-info">
        <i class="fa fa-user"></i> ملف المريض
      </a>
      <a href="{{ route('patients.dentalChart', encrypt($visit->patient_id)) }}?visit_id={{ $visit->id }}" class="btn btn-primary">
        🦷 مخطط الأسنان (مرتبط)
      </a>
      @if($visit->status==='open')
        @can('visit-close')
        <button class="btn btn-danger" data-toggle="modal" data-target="#closeVisitModal">
          <i class="fa fa-lock"></i> إقفال الزيارة
        </button>
        @endcan
      @endif
    </div>
  </div>

  <div class="row small-spacing">
    {{-- بطاقة معلومات الزيارة --}}
    <div class="col-lg-6 col-md-6 col-xs-12">
      <div class="card-clean">
        <div class="card-head">
          <div><i class="fa fa-info-circle"></i> البيانات</div>
          <div class="muted">
            النوع:
            <span class="pill">
              {{ ['normal'=>'عادية','followup'=>'متابعة','emergency'=>'طارئة'][$visit->visit_type] ?? $visit->visit_type }}
            </span>
            &nbsp; • &nbsp;
            الأولوية:
            <span class="pill">
              {{ ['low'=>'منخفضة','medium'=>'متوسطة','high'=>'عاجلة'][$visit->priority] ?? $visit->priority }}
            </span>
          </div>
        </div>
        <div class="card-body">
          <ul class="list-clean">
            <li><b>المريض:</b> <span>{{ $visit->patient->full_name }}</span></li>
            <li><b>الطبيب:</b> <span>{{ $visit->doctor->full_name }}</span></li>
            <li><b>الخدمة:</b> <span>{{ $visit->service?->name ?? '—' }}</span></li>
            @if($visit->appointment)
              <li><b>الموعد:</b> <span>{{ $visit->appointment->start_at }}</span></li>
            @endif
            <li><b>بداية الزيارة:</b> <span>{{ optional($visit->started_at)->format('Y-m-d H:i') }}</span></li>
            <li><b>نهاية الزيارة:</b> <span>{{ optional($visit->ended_at)?->format('Y-m-d H:i') ?? '—' }}</span></li>
            <li><b>ملاحظات:</b> <span>{{ $visit->notes ?: '—' }}</span></li>
          </ul>
        </div>
      </div>
    </div>

    {{-- بطاقة السجلات الطبية داخل الزيارة --}}
    <div class="col-lg-6 col-md-6 col-xs-12">
      <div class="card-clean">
        <div class="card-head">
          <div><i class="fa fa-file-medical-o"></i> السجلات الطبية</div>
          <div>
            @can('medical-record-create')
              <a href="{{ route('medical-records.create', ['patient_id'=>$visit->patient_id, 'visit_id'=>$visit->id]) }}"
                 class="btn btn-success btn-xs">
                <i class="fa fa-plus"></i> سجل طبي جديد
              </a>
            @endcan
          </div>
        </div>
        <div class="card-body">
          @if($visit->medicalRecords->isEmpty())
            <p class="text-center muted">لا توجد سجلات بعد.</p>
          @else
            <ul class="timeline">
              @foreach($visit->medicalRecords as $mr)
                <li>
                  <div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap">
                    <div>
                      <span class="pill">{{ $mr->record_type }}</span>
                      @if($mr->appointment_id)
                        <span class="pill">مرتبط بموعد #{{ $mr->appointment_id }}</span>
                      @endif
                    </div>
                    <small>{{ $mr->created_at->format('Y-m-d H:i') }}</small>
                  </div>
                  @if($mr->chief_complaint)
                    <div class="muted" style="margin-top:6px">الشكوى: {{ $mr->chief_complaint }}</div>
                  @endif
                  @if($mr->diagnosis)
                    <div class="muted">التشخيص: {{ $mr->diagnosis }}</div>
                  @endif
                  <div style="margin-top:6px">{{ $mr->notes ?: '—' }}</div>
                  <div style="margin-top:8px">
                    <a href="{{ route('medical-records.show', encrypt($mr->id)) }}" class="btn btn-info btn-xs">عرض</a>
                    @can('medical-record-edit')
                      <a href="{{ route('medical-records.edit', encrypt($mr->id)) }}" class="btn btn-primary btn-xs">تعديل</a>
                    @endcan
                  </div>
                </li>
              @endforeach
            </ul>
          @endif

          {{-- فتح المخطط مربوط بالزيارة (زر إضافي داخل البطاقة) --}}
          <a href="{{ route('patients.dentalChart', encrypt($visit->patient_id)) }}?visit_id={{ $visit->id }}"
             class="btn btn-primary" style="margin-top:6px">
            🦷 فتح مخطط الأسنان لهذه الزيارة
          </a>

          
        </div>
      </div>
    </div>
  </div>

  {{-- بطاقة إجراءات سريعة (اختياري) --}}
  <div class="row" style="margin-top:12px">
    <div class="col-xs-12">
      <div class="card-clean">
        <div class="card-head">
          <div><i class="fa fa-bolt"></i> إجراءات سريعة</div>
        </div>
        <div class="card-body" style="display:flex;gap:8px;flex-wrap:wrap">
          <a href="{{ route('patients.show', encrypt($visit->patient_id)) }}" class="btn btn-ghost">
            <i class="fa fa-address-card-o"></i> ملف المريض
          </a>
          <a href="{{ route('patients.dentalChart', encrypt($visit->patient_id)) }}?visit_id={{ $visit->id }}" class="btn btn-ghost">
            🦷 المخطط
          </a>
          @if($visit->status==='open')
            @can('visit-close')
            <button class="btn btn-danger" data-toggle="modal" data-target="#closeVisitModal">
              <i class="fa fa-lock"></i> إقفال الزيارة
            </button>
            @endcan
          @endif
        </div>
      </div>
    </div>
  </div>
</div>

{{-- مودال إقفال الزيارة --}}
@can('visit-close')
@if($visit->status==='open')
<div class="modal fade" id="closeVisitModal" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <form method="POST" action="{{ route('visits.close', $visit->id) }}" class="modal-content">
      @csrf
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        <h4 class="modal-title"><i class="fa fa-lock"></i> إقفال الزيارة</h4>
      </div>
      <div class="modal-body">
        <p class="muted" style="margin-bottom:8px">يمكنك إضافة ملاحظة تُحفظ مع الزيارة عند الإقفال.</p>
        <textarea name="notes" class="form-control" rows="3" placeholder="ملاحظات (اختياري)"></textarea>
      </div>
      <div class="modal-footer">
        <button class="btn btn-danger"><i class="fa fa-check"></i> إقفال</button>
        <button type="button" class="btn btn-default" data-dismiss="modal">إلغاء</button>
      </div>
    </form>
  </div>
</div>
@endif
@endcan
@endsection
