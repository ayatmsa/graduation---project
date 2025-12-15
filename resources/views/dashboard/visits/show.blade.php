{{-- resources/views/dashboard/visits/show.blade.php --}}
@extends('layouts.dashboard_app')
@section('title','زيارة #'.$visit->id)

@section('content')
<style>
  .kv{display:flex;gap:8px;margin-bottom:6px}
  .k{min-width:140px;font-weight:600}
  .list-clean{list-style:none;margin:0;padding:0}
  .pill{display:inline-block;padding:2px 8px;border-radius:999px;border:1px solid #e9ecef;background:#f8fafc}
</style>

<div class="container-fluid">
  <div style="display:flex;justify-content:space-between;flex-wrap:wrap;margin-bottom:12px">
    <h3><i class="fa fa-stethoscope"></i> @yield('title')</h3>
    <div style="display:flex;gap:6px;flex-wrap:wrap">
      <a class="btn btn-default" href="{{ route('visits.index') }}"><i class="fa fa-arrow-right"></i> الرجوع</a>
      <a class="btn btn-info" href="{{ route('patients.show', encrypt($visit->patient_id)) }}"><i class="fa fa-user"></i> ملف المريض</a>
      <a class="btn btn-primary" href="{{ route('patients.dentalChart', encrypt($visit->patient_id)) }}?visit_id={{ $visit->id }}">🦷 مخطط الأسنان</a>

      {{-- إقفال --}}
      @can('visit-close')
        @if($visit->status==='open' && !$visit->deleted_at)
          <button class="btn btn-warning js-close" data-id="{{ $visit->id }}"><i class="fa fa-lock"></i> إقفال</button>
        @endif
      @endcan

      {{-- إلغاء --}}
      @can('visit-cancel')
        @if($visit->status==='open' && !$visit->deleted_at)
          <button class="btn btn-danger js-cancel" data-id="{{ $visit->id }}">إلغاء</button>
        @endif
      @endcan

      {{-- إعادة فتح --}}
      @can('visit-reopen')
        @if(in_array($visit->status,['closed','cancelled']) && !$visit->deleted_at)
          <button class="btn btn-success js-reopen" data-id="{{ $visit->id }}">إعادة فتح</button>
        @endif
      @endcan
    </div>
  </div>

  {{-- بيانات الزيارة --}}
  <div class="box-content card">
    <h4><i class="fa fa-info-circle"></i> البيانات</h4>
    <div class="card-content">
      <div class="row">
        <div class="col-md-6"><div class="kv"><div class="k">المريض:</div><div>{{ $visit->patient->full_name }}</div></div></div>
        <div class="col-md-6"><div class="kv"><div class="k">الطبيب:</div><div>{{ $visit->doctor->full_name }}</div></div></div>

        <div class="col-md-4"><div class="kv"><div class="k">نوع:</div><div class="pill">{{ $visit->visit_type_label }}</div></div></div>
        <div class="col-md-4"><div class="kv"><div class="k">أولوية:</div><div class="pill">{{ $visit->priority_label }}</div></div></div>
        <div class="col-md-4"><div class="kv"><div class="k">الحالة:</div><div><span class="{{ $visit->status_badge_class }}">{{ $visit->status_label }}</span></div></div></div>

        <div class="col-md-6"><div class="kv"><div class="k">بداية:</div><div>{{ optional($visit->started_at)->format('Y-m-d H:i') }}</div></div></div>
        <div class="col-md-6"><div class="kv"><div class="k">نهاية:</div><div>{{ optional($visit->ended_at)->format('Y-m-d H:i') ?: '—' }}</div></div></div>

        <div class="col-md-12"><div class="kv"><div class="k">ملاحظة:</div><div>{{ $visit->notes ?: '—' }}</div></div></div>
        @if($visit->status==='cancelled' && $visit->cancel_reason)
        <div class="col-md-12"><div class="kv"><div class="k">سبب الإلغاء:</div><div>{{ $visit->cancel_reason }}</div></div></div>
        @endif
      </div>
    </div>
  </div>

  {{-- السجلات الطبية --}}
  <div class="box-content card" style="margin-top:12px">
    <div style="display:flex;justify-content:space-between;align-items:center">
      <h4><i class="fa fa-file-medical-o"></i> السجلات الطبية</h4>
      @can('medical-record-create')
      <a class="btn btn-success btn-sm" href="{{ route('medical-records.create',['patient_id'=>$visit->patient_id,'visit_id'=>$visit->id]) }}"><i class="fa fa-plus"></i> إضافة سجل</a>
      @endcan
    </div>
    <div class="card-content">
      @if($visit->medicalRecords->isEmpty())
        <p class="text-center text-muted">لا توجد سجلات بعد.</p>
      @else
        <ul class="list-clean">
          @foreach($visit->medicalRecords as $rec)
            <li style="border:1px solid #eee;border-radius:8px;padding:8px;margin-bottom:6px">
              <b>{{ $rec->record_type }}</b>
              <small class="text-muted">({{ $rec->created_at->format('Y-m-d H:i') }})</small>
              <div>الشكوى: {{ $rec->chief_complaint ?: '—' }}</div>
              <div>التشخيص: {{ $rec->diagnosis ?: '—' }}</div>
              <div>الخطة: {{ $rec->treatment_plan ?: '—' }}</div>
              <div style="margin-top:6px">
                <a class="btn btn-info btn-xs" href="{{ route('medical-records.show', encrypt($rec->id)) }}">عرض</a>
                @can('medical-record-edit')
                <a class="btn btn-primary btn-xs" href="{{ route('medical-records.edit', encrypt($rec->id)) }}">تعديل</a>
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

@push('scripts')
<script>
(function(){
  const token='{{ csrf_token() }}';
  function post(url, data={}, method='POST'){
    const f=document.createElement('form');
    f.method='POST'; f.action=url;
    f.innerHTML=`<input type="hidden" name="_token" value="${token}">`;
    if(method!=='POST') f.innerHTML+=`<input type="hidden" name="_method" value="${method}">`;
    for(const k in data){ f.innerHTML+=`<input type="hidden" name="${k}" value="${data[k]??''}">`; }
    document.body.appendChild(f); f.submit();
  }

  // إقفال
  $(document).on('click','.js-close', function(){
    const id=$(this).data('id');
    Swal.fire({title:'تأكيد الإقفال',icon:'warning',showCancelButton:true,confirmButtonText:'نعم',cancelButtonText:'تراجع'})
      .then(r=>{ if(r.isConfirmed) post(`{{ route('visits.close', ':id') }}`.replace(':id',id)); });
  });

  // إلغاء
  $(document).on('click','.js-cancel', function(){
    const id=$(this).data('id');
    Swal.fire({title:'إلغاء الزيارة',input:'text',inputLabel:'سبب الإلغاء (اختياري)',showCancelButton:true,confirmButtonText:'إلغاء',cancelButtonText:'تراجع',icon:'question'})
      .then(r=>{ if(r.isConfirmed) post(`{{ route('visits.cancel', ':id') }}`.replace(':id',id),{reason:r.value||''}); });
  });

  // إعادة فتح
  $(document).on('click','.js-reopen', function(){
    const id=$(this).data('id');
    Swal.fire({title:'إعادة فتح الزيارة',input:'text',inputLabel:'ملاحظة (اختياري)',showCancelButton:true,confirmButtonText:'إعادة فتح',cancelButtonText:'تراجع',icon:'info'})
      .then(r=>{ if(r.isConfirmed) post(`{{ route('visits.reopen', ':id') }}`.replace(':id',id),{reason:r.value||''}); });
  });
})();
</script>
@endpush
