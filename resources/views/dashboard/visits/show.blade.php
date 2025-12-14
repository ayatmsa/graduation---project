@extends('layouts.dashboard_app')
@section('title','زيارة #' . $visit->id)

@section('content')
<style>
  .kv{display:flex;gap:8px;margin-bottom:6px}
  .k{min-width:140px;font-weight:600}
  .badge-soft{padding:4px 8px;border-radius:8px;font-weight:700}
  .list-clean{list-style:none;margin:0;padding:0}
</style>

<div class="container-fluid">

  {{-- رأس الصفحة --}}
  <div style="display:flex;justify-content:space-between;flex-wrap:wrap;margin-bottom:15px">
    <h3><i class="fa fa-stethoscope"></i> @yield('title')</h3>

    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <a href="{{ route('visits.index') }}" class="btn btn-default">رجوع</a>

      <a href="{{ route('patients.show', encrypt($visit->patient_id)) }}" class="btn btn-info">
        <i class="fa fa-user"></i> ملف المريض
      </a>

      <a href="{{ route('patients.dentalChart', encrypt($visit->patient_id)) }}?visit_id={{ $visit->id }}"
         class="btn btn-primary">🦷 مخطط الأسنان</a>

      @if($visit->status==='open')
        @can('visit-close')
        <button class="btn btn-danger" data-toggle="modal" data-target="#closeVisitModal">
          <i class="fa fa-lock"></i> إقفال الزيارة
        </button>
        @endcan
      @endif
    </div>
  </div>

  {{-- بيانات الزيارة --}}
  <div class="box-content card">
    <h4><i class="fa fa-info-circle"></i> البيانات</h4>
    <div class="card-content">

      <div class="row">
        <div class="col-md-6"><div class="kv"><div class="k">المريض:</div> <div>{{ $visit->patient->full_name }}</div></div></div>
        <div class="col-md-6"><div class="kv"><div class="k">الطبيب:</div> <div>{{ $visit->doctor->full_name }}</div></div></div>

        <div class="col-md-4"><div class="kv"><div class="k">نوع الزيارة:</div> <div>{{ $visit->visit_type }}</div></div></div>
        <div class="col-md-4"><div class="kv"><div class="k">الأولوية:</div> <div>{{ $visit->priority }}</div></div></div>
        <div class="col-md-4"><div class="kv"><div class="k">الحالة:</div> 
          <div>
            @if($visit->status=='open') <span class="badge badge-success">مفتوحة</span>
            @elseif($visit->status=='closed') <span class="badge badge-secondary">مقفلة</span>
            @else <span class="badge badge-danger">ملغاة</span>
            @endif
          </div>
        </div></div>

        <div class="col-md-6"><div class="kv"><div class="k">بداية:</div> <div>{{ optional($visit->started_at)->format('Y-m-d H:i') }}</div></div></div>
        <div class="col-md-6"><div class="kv"><div class="k">نهاية:</div> <div>{{ optional($visit->ended_at)->format('Y-m-d H:i') }}</div></div></div>

        <div class="col-md-12"><div class="kv"><div class="k">ملاحظات:</div> <div>{{ $visit->notes ?: '—' }}</div></div></div>

      </div>

    </div>
  </div>

  {{-- السجلات الطبية --}}
  <div class="box-content card" style="margin-top:15px">
    <div style="display:flex;justify-content:space-between">
      <h4><i class="fa fa-file-medical-o"></i> السجلات الطبية</h4>

      @can('medical-record-create')
      <a href="{{ route('medical-records.create',['visit_id'=>$visit->id,'patient_id'=>$visit->patient_id]) }}" 
         class="btn btn-success btn-sm">+ سجل جديد</a>
      @endcan
    </div>

    <div class="card-content">
      @if($visit->medicalRecords->isEmpty())
        <p class="text-muted text-center">لا توجد سجلات</p>
      @else
        <ul class="list-clean">
          @foreach($visit->medicalRecords as $rec)
          <li style="border:1px solid #eee;padding:8px;border-radius:6px;margin-bottom:6px">
            <b>{{ $rec->record_type }}</b>
            <small class="text-muted">({{ $rec->created_at->format('Y-m-d H:i') }})</small>
            <div>الشكوى: {{ $rec->chief_complaint ?: '—' }}</div>
            <div>التشخيص: {{ $rec->diagnosis ?: '—' }}</div>
            <div>الخطة: {{ $rec->treatment_plan ?: '—' }}</div>

            <div style="margin-top:6px">
              <a href="{{ route('medical-records.show', encrypt($rec->id)) }}" class="btn btn-info btn-xs">عرض</a>
              @can('medical-record-edit')
                <a href="{{ route('medical-records.edit', encrypt($rec->id)) }}" class="btn btn-primary btn-xs">تعديل</a>
              @endcan
            </div>
          </li>
          @endforeach
        </ul>
      @endif
    </div>
  </div>

</div>

@endsection

{{-- المودال (يوضع دائماً هنا) --}}
@push('modals')
@if($visit->status=='open')
@can('visit-close')
<div class="modal fade" id="closeVisitModal" tabindex="-1" role="dialog" aria-hidden="true">
 <div class="modal-dialog"><div class="modal-content">
  <form action="{{ route('visits.close',$visit->id) }}" method="POST">
    @csrf
    <div class="modal-header">
      <button type="button" class="close" data-dismiss="modal">&times;</button>
      <h4 class="modal-title">إقفال الزيارة</h4>
    </div>
    <div class="modal-body">
      <textarea name="notes" class="form-control" placeholder="ملاحظات (اختياري)" rows="3"></textarea>
    </div>
    <div class="modal-footer">
      <button class="btn btn-danger">إقفال</button>
      <button type="button" class="btn btn-default" data-dismiss="modal">إلغاء</button>
    </div>
  </form>
 </div></div>
</div>
@endcan
@endif
@endpush
