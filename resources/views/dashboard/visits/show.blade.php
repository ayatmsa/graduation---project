{{-- resources/views/dashboard/visits/show.blade.php --}}
@extends('layouts.dashboard_app')
@section('title','زيارة #'.$visit->id)

@section('content')
<style>
  .kv{display:flex;gap:8px;margin-bottom:6px}
  .k{min-width:140px;font-weight:700;color:#475569}
  .list-clean{list-style:none;margin:0;padding:0}
  .pill{display:inline-block;padding:2px 8px;border-radius:999px;border:1px solid #e9ecef;background:#f8fafc;font-weight:700}
  .card{background:#fff;border:1px solid #e9ecef;border-radius:12px;margin-bottom:12px}
  .card .card-h{padding:10px 12px;border-bottom:1px solid #eef2f7;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
  .card .card-b{padding:10px 12px}
  .muted{color:#64748b;font-size:12px;font-weight:700}

  .photo-grid{display:flex;flex-wrap:wrap;gap:10px}
  .photo-item{width:170px;border:1px solid #e9ecef;border-radius:12px;overflow:hidden;background:#fff}
  .photo-item img{width:100%;height:120px;object-fit:cover;display:block}
  .photo-meta{padding:8px}
  .btn-xs{padding:3px 8px;font-size:12px}
</style>

<div class="container-fluid">
  <div style="display:flex;justify-content:space-between;flex-wrap:wrap;margin-bottom:12px;gap:8px">
    <h3 style="margin:0"><i class="fa fa-stethoscope"></i> @yield('title')</h3>

    <div style="display:flex;gap:6px;flex-wrap:wrap">
      <a class="btn btn-default" href="{{ route('visits.index') }}">
        <i class="fa fa-arrow-right"></i> الرجوع
      </a>

      <a class="btn btn-info" href="{{ route('patients.show', encrypt($visit->patient_id)) }}">
        <i class="fa fa-user"></i> ملف المريض
      </a>

      <a class="btn btn-primary" href="{{ route('patients.dentalChart', encrypt($visit->patient_id)) }}?visit_id={{ $visit->id }}">
        🦷 مخطط الأسنان
      </a>

      <a class="btn btn-default" target="_blank" href="{{ route('visits.print', $visit->id) }}">
        <i class="fa fa-print"></i> طباعة / PDF
      </a>

      {{-- إقفال --}}
      @can('visit-close')
        @if($visit->status==='open' && !$visit->deleted_at)
          <button class="btn btn-warning js-close" data-id="{{ $visit->id }}">
            <i class="fa fa-lock"></i> إقفال
          </button>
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

  {{-- ✅ بيانات الزيارة --}}
  <div class="card">
    <div class="card-h">
      <h4 style="margin:0"><i class="fa fa-info-circle"></i> البيانات</h4>
      <div class="muted">
        تم الإنشاء: {{ optional($visit->created_at)->format('Y-m-d H:i') ?? '—' }}
      </div>
    </div>

    <div class="card-b">
      <div class="row">
        <div class="col-md-6">
          <div class="kv"><div class="k">المريض:</div><div>{{ $visit->patient->full_name ?? '—' }}</div></div>
          <div class="kv"><div class="k">هاتف المريض:</div><div>{{ $visit->patient->phone ?? '—' }}</div></div>
          <div class="kv"><div class="k">رقم المريض:</div><div>{{ $visit->patient_id }}</div></div>
        </div>

        <div class="col-md-6">
          <div class="kv"><div class="k">الطبيب:</div><div>{{ $visit->doctor->full_name ?? '—' }}</div></div>
          <div class="kv"><div class="k">نوع الزيارة:</div><div class="pill">{{ $visit->visit_type_label ?? $visit->visit_type }}</div></div>
          <div class="kv"><div class="k">الأولوية:</div><div class="pill">{{ $visit->priority_label ?? $visit->priority }}</div></div>
        </div>

        <div class="col-md-4">
          <div class="kv">
            <div class="k">الحالة:</div>
            <div><span class="{{ $visit->status_badge_class ?? '' }}">{{ $visit->status_label ?? $visit->status }}</span></div>
          </div>
        </div>

        <div class="col-md-4"><div class="kv"><div class="k">بداية:</div><div>{{ optional($visit->started_at)->format('Y-m-d H:i') ?: '—' }}</div></div></div>
        <div class="col-md-4"><div class="kv"><div class="k">نهاية:</div><div>{{ optional($visit->ended_at)->format('Y-m-d H:i') ?: '—' }}</div></div></div>

        <div class="col-md-12">
          <div class="kv"><div class="k">ملاحظة:</div><div>{{ $visit->notes ?: '—' }}</div></div>
        </div>

        @if($visit->status==='cancelled' && $visit->cancel_reason)
          <div class="col-md-12">
            <div class="kv"><div class="k">سبب الإلغاء:</div><div>{{ $visit->cancel_reason }}</div></div>
          </div>
        @endif
      </div>
    </div>
  </div>

  {{-- ✅ الصور (قبل/بعد/أشعة/...) --}}
  <div class="card">
    <div class="card-h">
      <h4 style="margin:0"><i class="fa fa-camera"></i> الصور (قبل / بعد)</h4>

      @can('visit-create')
        @if(!$visit->deleted_at)
          <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#photoModal">
            <i class="fa fa-upload"></i> رفع صورة
          </button>
        @endif
      @endcan
    </div>

    <div class="card-b">
      @php $photos = $visit->procedurePhotos ?? collect(); @endphp

      @if($photos->isEmpty())
        <div class="text-center text-muted">لا توجد صور مرفوعة لهذه الزيارة.</div>
      @else
        <div class="photo-grid">
          @foreach($photos as $p)
            <div class="photo-item">
              <a href="{{ asset('storage/'.$p->file_path) }}" target="_blank" title="فتح الصورة">
                <img src="{{ asset('storage/'.$p->file_path) }}" alt="photo">
              </a>
              <div class="photo-meta">
                <div class="muted" style="margin-bottom:6px">
                  النوع:
                  <b>
                    {{ $p->type === 'before' ? 'قبل' : ($p->type === 'after' ? 'بعد' : ($p->type === 'xray' ? 'أشعة' : ($p->type === 'report' ? 'تقرير' : 'أخرى'))) }}
                  </b>
                </div>

                @if($p->caption)
                  <div style="font-size:12px;line-height:1.6;margin-bottom:6px">{{ $p->caption }}</div>
                @endif

                <div class="muted">{{ optional($p->created_at)->format('Y-m-d H:i') }}</div>

                @can('visit-create')
                <form method="POST" action="{{ route('visits.photos.delete', $p->id) }}" class="d-inline js-photo-del" style="margin-top:8px">
                  @csrf @method('DELETE')
                  <button type="submit" class="btn btn-danger btn-xs">
                    <i class="fa fa-trash"></i> حذف
                  </button>
                </form>
                @endcan
              </div>
            </div>
          @endforeach
        </div>
      @endif
    </div>
  </div>

  {{-- ✅ السجلات الطبية --}}
  <div class="card">
    <div class="card-h">
      <h4 style="margin:0"><i class="fa fa-file-medical-o"></i> السجلات الطبية</h4>
      @can('medical-record-create')
      <a class="btn btn-success btn-sm" href="{{ route('medical-records.create',['patient_id'=>$visit->patient_id,'visit_id'=>$visit->id]) }}">
        <i class="fa fa-plus"></i> إضافة سجل
      </a>
      @endcan
    </div>

    <div class="card-b">
      @if(($visit->medicalRecords ?? collect())->isEmpty())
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

{{-- ✅ مهم: المودال لازم ينحط في stack modals --}}
@push('modals')
<div class="modal fade" id="photoModal" tabindex="-1" role="dialog" aria-labelledby="photoModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">

      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
        <h4 class="modal-title" id="photoModalLabel"><i class="fa fa-upload"></i> رفع صورة للزيارة</h4>
      </div>

      <form method="POST" action="{{ route('visits.photos.upload', $visit->id) }}" enctype="multipart/form-data">
        @csrf
        <div class="modal-body">

          <div class="row">
            <div class="col-md-4">
              <label>النوع</label>
              <select name="type" class="form-control" required>
                <option value="before">قبل</option>
                <option value="after">بعد</option>
                <option value="xray">أشعة</option>
                <option value="report">تقرير</option>
                <option value="other" selected>أخرى</option>
              </select>
            </div>

            <div class="col-md-8">
              <label>الصورة</label>
              <input type="file" name="photo" class="form-control" accept="image/*" required>
              <div class="muted" style="margin-top:6px">الحد الأقصى: 5MB</div>
            </div>

            <div class="col-md-12" style="margin-top:10px">
              <label>وصف (اختياري)</label>
              <input type="text" name="caption" class="form-control" maxlength="190" placeholder="مثال: قبل حشو الضرس...">
            </div>
          </div>

        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-default" data-dismiss="modal">إغلاق</button>
          <button type="submit" class="btn btn-primary"><i class="fa fa-check"></i> حفظ</button>
        </div>
      </form>

    </div>
  </div>
</div>
@endpush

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

  // حذف صورة
  $(document).on('submit','.js-photo-del', function(e){
    e.preventDefault();
    const form = this;
    Swal.fire({title:'حذف الصورة؟',text:'لا يمكن التراجع.',icon:'warning',showCancelButton:true,confirmButtonText:'حذف',cancelButtonText:'إلغاء'})
      .then(r=>{ if(r.isConfirmed) form.submit(); });
  });

})();
</script>
@endpush
