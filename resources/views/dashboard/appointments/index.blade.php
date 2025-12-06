@extends('layouts.dashboard_app')
@section('title','قائمة المواعيد')

@section('content')
<style>
  .action-group{display:flex;flex-wrap:wrap;justify-content:center;gap:6px}
  .action-btn{min-width:84px;padding:5px 10px;font-size:13px;font-weight:600;border-radius:6px}
  .table-responsive{display:block;width:100%;overflow-x:auto;white-space:nowrap}
  table th,table td{vertical-align:middle!important;text-align:center}
  .badge{display:inline-block;padding:4px 8px;border-radius:8px;font-weight:700;font-size:12px}
  .badge-scheduled{background:#e8f1ff}
  .badge-completed{background:#e7f9ef}
  .badge-cancelled{background:#ffecec}
  .badge-noshow{background:#f2f2f2}
</style>

<div class="row small-spacing">
  <div class="col-xs-12">
    <div class="box-content">
      <h3><i class="fa fa-calendar"></i> @yield('title')</h3>
      <div class="pull-right" style="margin-bottom:10px;">
        <a class="btn btn-default" href="{{ route('appointments.today') }}"><i class="fa fa-bolt"></i> مواعيد اليوم</a>
        <a class="btn btn-info" href="{{ route('appointments.manageByPatient') }}"><i class="fa fa-user-md"></i> إدارة المواعيد حسب المريض</a>
        <a class="btn btn-primary" href="{{ route('appointments.calendar') }}"><i class="fa fa-calendar-days"></i> تقويم المواعيد</a>
      </div>
      <div class="clearfix"></div>
      <br>

      <div class="table-responsive">
        <table class="table table-striped table-bordered">
          <thead class="bg-primary text-white">
            <tr>
              <th>#</th>
              <th>الطبيب</th>
              <th>المريض</th>
              <th>الخدمة</th>
              <th>التاريخ</th>
              <th>الوقت</th>
              <th>المدة</th>
              <th>الحالة</th>
              <th>الإجراءات</th>
            </tr>
          </thead>
          <tbody>
            @forelse($appointments as $index => $appointment)
              @php
                $map = [
                  'scheduled'=>['محجوز','badge-scheduled'],
                  'completed'=>['مكتمل','badge-completed'],
                  'cancelled'=>['ملغى','badge-cancelled'],
                  'no_show'  =>['لم يحضر','badge-noshow'],
                ];
                [$sTxt,$sBadge] = $map[$appointment->status] ?? [$appointment->status,'badge-scheduled'];
              @endphp
              <tr>
                <td>{{ $i + $index + 1 }}</td>
                <td>{{ $appointment->doctor?->full_name ?? '-' }}</td>
                <td>{{ $appointment->patient?->full_name ?? '-' }}</td>
                <td>{{ $appointment->service?->name ?? '-' }}</td>
                <td>{{ $appointment->scheduled_at?->format('Y-m-d') }}</td>
                <td>{{ $appointment->scheduled_at?->format('H:i') }}</td>
                <td>{{ $appointment->duration_minutes }} دقيقة</td>
                <td><span class="badge {{ $sBadge }}">{{ $sTxt }}</span></td>
                <td>
                  <div class="action-group">
                    <a href="{{ route('appointments.show', encrypt($appointment->id)) }}" class="btn btn-info btn-sm action-btn">عرض</a>

                    @can('appointment-edit')
                      @if($appointment->status === 'scheduled')
                        <form action="{{ route('appointments.quickStatus', encrypt($appointment->id)) }}" method="POST" class="d-inline quick-complete-form">
                          @csrf <input type="hidden" name="status" value="completed">
                          <button type="button" class="btn btn-success btn-sm action-btn quick-complete-btn">كمّلي</button>
                        </form>

                        <form action="{{ route('appointments.quickStatus', encrypt($appointment->id)) }}" method="POST" class="d-inline quick-noshow-form">
                          @csrf <input type="hidden" name="status" value="no_show">
                          <input type="hidden" name="reason" value="">
                          <button type="button" class="btn btn-default btn-sm action-btn quick-noshow-btn">لم يحضر</button>
                        </form>

                        <form action="{{ route('appointments.cancel', encrypt($appointment->id)) }}" method="POST" class="d-inline cancel-form">
                          @csrf <input type="hidden" name="cancel_reason">
                          <button type="button" class="btn btn-warning btn-sm action-btn cancel-btn">إلغاء</button>
                        </form>
                      @endif
                    @endcan

                    @can('appointment-edit')
                      <a href="{{ route('appointments.edit', encrypt($appointment->id)) }}" class="btn btn-primary btn-sm action-btn">تعديل</a>
                    @endcan

                    @can('appointment-delete')
                      <form action="{{ route('appointments.destroy', encrypt($appointment->id)) }}" method="POST" class="d-inline delete-form">
                        @csrf @method('DELETE')
                        <button type="button" class="btn btn-danger btn-sm action-btn delete-btn" data-id="{{ $appointment->id }}">حذف</button>
                      </form>
                    @endcan
                  </div>
                </td>
              </tr>
            @empty
              <tr><td colspan="9" class="text-center text-muted">لا توجد مواعيد مسجّلة حالياً.</td></tr>
            @endforelse
          </tbody>
        </table>

        {!! $appointments->links() !!}
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded',function(){
  // إلغاء
  document.querySelectorAll('.cancel-btn').forEach(btn=>{
    btn.addEventListener('click',e=>{
      e.preventDefault();
      const form=btn.closest('.cancel-form'); const hidden=form.querySelector('input[name="cancel_reason"]');
      Swal.fire({title:'إلغاء الموعد',text:'اكتب سبب الإلغاء (اختياري):',input:'text',
        inputPlaceholder:'مثال: اعتذر عن الحضور',showCancelButton:true,
        confirmButtonText:'تأكيد الإلغاء',cancelButtonText:'رجوع',
        confirmButtonColor:'#f0ad4e',cancelButtonColor:'#6c757d'
      }).then(r=>{ if(r.isConfirmed){ hidden.value=r.value||''; form.submit(); }});
    });
  });

  // حذف
  document.querySelectorAll('.delete-btn').forEach(btn=>{
    btn.addEventListener('click',e=>{
      e.preventDefault();
      const form=btn.closest('.delete-form'); const id=btn.dataset.id;
      Swal.fire({title:'حذف الموعد',text:`هل أنت متأكد من حذف (${id})؟`,
        icon:'warning',showCancelButton:true,
        confirmButtonText:'نعم، حذف',cancelButtonText:'إلغاء',
        confirmButtonColor:'#d33',cancelButtonColor:'#3085d6'
      }).then(r=>{ if(r.isConfirmed) form.submit(); });
    });
  });

  // كمّلي
  document.querySelectorAll('.quick-complete-btn').forEach(btn=>{
    btn.addEventListener('click',e=>{
      e.preventDefault();
      const form=btn.closest('form');
      Swal.fire({title:'تحويل إلى مكتمل',text:'هل الزيارة تمت ويوجد سجل طبي؟',
        icon:'question',showCancelButton:true,confirmButtonText:'نعم، كمّل',cancelButtonText:'رجوع',
        confirmButtonColor:'#28a745',cancelButtonColor:'#6c757d'
      }).then(r=>{ if(r.isConfirmed) form.submit(); });
    });
  });

  // لم يحضر
  document.querySelectorAll('.quick-noshow-btn').forEach(btn=>{
    btn.addEventListener('click',e=>{
      e.preventDefault();
      const form=btn.closest('form'); const reasonInput=form.querySelector('input[name="reason"]');
      Swal.fire({title:'تحويل إلى لم يحضر',text:'اكتب سبب (اختياري):',input:'text',
        inputPlaceholder:'لم يحضر/لم يرد على الاتصال',showCancelButton:true,
        confirmButtonText:'تحويل',cancelButtonText:'رجوع',
        confirmButtonColor:'#888',cancelButtonColor:'#6c757d'
      }).then(r=>{ if(r.isConfirmed){ reasonInput.value=r.value||''; form.submit(); }});
    });
  });
});
</script>
@endsection
