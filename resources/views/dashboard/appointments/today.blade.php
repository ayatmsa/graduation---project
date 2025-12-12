@extends('layouts.dashboard_app')
@section('title','مواعيد اليوم')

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
      <h3><i class="fa fa-bolt"></i> @yield('title')
        <small style="font-weight:normal;color:#666">({{ now()->format('Y-m-d') }})</small>
      </h3>

      <div class="pull-right" style="margin-bottom:10px;">
        <a class="btn btn-default" href="{{ route('appointments.index') }}">القائمة العامة</a>
        <a class="btn btn-info" href="{{ route('appointments.manageByPatient') }}">إدارة حسب المريض</a>
        <a class="btn btn-primary" href="{{ route('appointments.calendar') }}">التقويم</a>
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
              <th>الوقت</th>
              <th>المدة</th>
              <th>الحالة</th>
              <th>الإجراءات</th>
            </tr>
          </thead>
          <tbody>
            @forelse($appointments as $appointment)
              @php
                $map = [
                  'scheduled'=>['محجوز','badge-scheduled'],
                  'completed'=>['مكتمل','badge-completed'],
                  'cancelled'=>['ملغى','badge-cancelled'],
                  'no_show'  =>['لم يحضر','badge-noshow'],
                ];
                [$sTxt,$sBadge] = $map[$appointment->status] ?? [$appointment->status,'badge-scheduled'];
                $enc = encrypt($appointment->id);
              @endphp
              <tr id="row-{{ $appointment->id }}">
                <td>{{ $loop->iteration }}</td>
                <td>{{ $appointment->doctor?->full_name ?? '-' }}</td>
                <td>{{ $appointment->patient?->full_name ?? '-' }}</td>
                <td>{{ $appointment->service?->name ?? '-' }}</td>
                <td>{{ optional($appointment->scheduled_at)->format('H:i') }}</td>
                <td>{{ $appointment->duration_minutes }} دقيقة</td>
                <td><span id="badge-{{ $appointment->id }}" class="badge {{ $sBadge }}">{{ $sTxt }}</span></td>
                <td>
                  <div class="action-group">
                    <a href="{{ route('appointments.show', $enc) }}" class="btn btn-info btn-sm action-btn">عرض</a>

                    @can('appointment-edit')
                      @if(in_array($appointment->status, ['scheduled','confirmed','booked','pending']))
                        {{-- تم --}}
                        <form action="{{ route('appointments.quickStatus', $enc) }}" method="POST" class="d-inline quick-complete-form">
                          @csrf
                          <input type="hidden" name="status" value="completed">
                          <button type="button" class="btn btn-success btn-sm action-btn quick-complete-btn">كمّلي</button>
                        </form>

                        {{-- لم يحضر --}}
                        <form action="{{ route('appointments.quickStatus', $enc) }}" method="POST" class="d-inline quick-noshow-form">
                          @csrf
                          <input type="hidden" name="status" value="no_show">
                          <input type="hidden" name="reason" value="">
                          <button type="button" class="btn btn-default btn-sm action-btn quick-noshow-btn">لم يحضر</button>
                        </form>
                      @endif

                      <a href="{{ route('appointments.edit', $enc) }}" class="btn btn-primary btn-sm action-btn">تعديل</a>
                    @endcan
                  </div>
                </td>
              </tr>
            @empty
              <tr><td colspan="8" class="text-center text-muted">لا توجد مواعيد اليوم.</td></tr>
            @endforelse
          </tbody>
        </table>

        {!! $appointments->links() !!}
      </div>
    </div>
  </div>
</div>

{{-- SweetAlert2 (لو مش محمّل في اللAYOUT) --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener('DOMContentLoaded',function(){

  // زر "تم"
  document.querySelectorAll('.quick-complete-btn').forEach(btn=>{
    btn.addEventListener('click',e=>{
      e.preventDefault();
      const form = btn.closest('form');

      Swal.fire({
        title:'تحويل إلى مكتمل',
        text:'هل الزيارة تمت ويوجد سجل طبي؟',
        icon:'question',
        showCancelButton:true,
        confirmButtonText:'كمّل',
        cancelButtonText:'رجوع',
        confirmButtonColor:'#28a745'
      }).then(r=>{
        if (r.isConfirmed) form.submit();
      });
    });
  });

  // زر "لم يحضر"
  document.querySelectorAll('.quick-noshow-btn').forEach(btn=>{
    btn.addEventListener('click',e=>{
      e.preventDefault();
      const form = btn.closest('form');
      const reasonInput = form.querySelector('input[name="reason"]');

      Swal.fire({
        title:'تحويل إلى لم يحضر',
        text:'سبب (اختياري):',
        input:'text',
        inputAttributes:{ maxlength: 255 },
        showCancelButton:true,
        confirmButtonText:'تحويل',
        cancelButtonText:'رجوع',
        confirmButtonColor:'#777'
      }).then(r=>{
        if (r.isConfirmed){
          reasonInput.value = r.value || '';
          form.submit();
        }
      });
    });
  });

});
</script>
@endsection
