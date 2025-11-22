@extends('layouts.dashboard_app')
@section('title','مواعيد اليوم')

@section('content')
<style>
    .action-group{display:flex;flex-wrap:wrap;justify-content:center;gap:6px}
    .action-btn{min-width:80px;padding:5px 10px;font-size:13px;font-weight:600;border-radius:6px}
    .table-responsive{display:block;width:100%;overflow-x:auto;white-space:nowrap}
    table th,table td{vertical-align:middle!important;text-align:center}
</style>

<div class="row small-spacing">
    <div class="col-xs-12">
        <div class="box-content">
            <h3>
                <i class="fa fa-calendar-day"></i> @yield('title')
                <small style="font-weight:normal;color:#666">({{ now()->format('Y-m-d') }})</small>
            </h3>

            <div class="pull-right" style="margin-bottom:10px;">
                <a class="btn btn-default" href="{{ route('appointments.index') }}">
                    القائمة العامة
                </a>
                <a class="btn btn-info" href="{{ route('appointments.manageByPatient') }}">
                    إدارة المواعيد حسب المريض
                </a>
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
                        @forelse($appointments as $index => $appointment)
                            @php
                                $statusText = [
                                    'scheduled' => 'محجوز',
                                    'cancelled' => 'ملغى',
                                    'completed' => 'مكتمل',
                                    'no_show'   => 'لم يحضر',
                                ][$appointment->status] ?? $appointment->status;
                            @endphp
                            <tr>
                                <td>{{ $i + $index + 1 }}</td>
                                <td>{{ $appointment->doctor?->full_name ?? '-' }}</td>
                                <td>{{ $appointment->patient?->full_name ?? '-' }}</td>
                                <td>{{ $appointment->service?->name ?? '-' }}</td>
                                <td>
                                    {{ $appointment->scheduled_at?->format('H:i') }}
                                </td>
                                <td>{{ $appointment->duration_minutes }} دقيقة</td>
                                <td>{{ $statusText }}</td>
                                <td>
                                    <div class="action-group">
                                        <a href="{{ route('appointments.show', encrypt($appointment->id)) }}"
                                           class="btn btn-info btn-sm action-btn">عرض</a>

                                        @can('appointment-edit')
                                            {{-- أزرار سريعة تظهر فقط لو الحالة محجوز --}}
                                            @if($appointment->status === 'scheduled')
                                                <form action="{{ route('appointments.quickStatus', encrypt($appointment->id)) }}"
                                                      method="POST" class="d-inline quick-complete-form">
                                                    @csrf
                                                    <input type="hidden" name="status" value="completed">
                                                    <button type="button" class="btn btn-success btn-sm action-btn quick-complete-btn">
                                                        كمّلي
                                                    </button>
                                                </form>

                                                <form action="{{ route('appointments.quickStatus', encrypt($appointment->id)) }}"
                                                      method="POST" class="d-inline quick-noshow-form">
                                                    @csrf
                                                    <input type="hidden" name="status" value="no_show">
                                                    <input type="hidden" name="reason" value="">
                                                    <button type="button" class="btn btn-default btn-sm action-btn quick-noshow-btn">
                                                        لم يحضر
                                                    </button>
                                                </form>
                                            @endif

                                            <a href="{{ route('appointments.edit', encrypt($appointment->id)) }}"
                                               class="btn btn-primary btn-sm action-btn">
                                                تعديل
                                            </a>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">لا توجد مواعيد اليوم.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                {!! $appointments->links() !!}
            </div>
        </div>
    </div>
</div>

{{-- سكربت الأزرار السريعة (اختياري إن كنتِ عاملاه من قبل) --}}
<script>
document.addEventListener('DOMContentLoaded',function(){
    document.querySelectorAll('.quick-complete-btn').forEach(btn => {
        btn.addEventListener('click', e => {
            e.preventDefault();
            const form = btn.closest('form');
            Swal.fire({
                title: 'تحويل إلى مكتمل',
                text: 'هل الزيارة تمت فعلاً ويوجد سجل طبي؟',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'نعم، كمّل',
                cancelButtonText: 'رجوع',
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
            }).then(r => { if (r.isConfirmed) form.submit(); });
        });
    });

    document.querySelectorAll('.quick-noshow-btn').forEach(btn => {
        btn.addEventListener('click', e => {
            e.preventDefault();
            const form = btn.closest('form');
            const reasonInput = form.querySelector('input[name="reason"]');
            Swal.fire({
                title: 'تحويل إلى لم يحضر',
                text: 'اكتب سبب (اختياري):',
                input: 'text',
                inputPlaceholder: 'مثال: المريض لم يحضر/لم يرد على الاتصال',
                showCancelButton: true,
                confirmButtonText: 'تحويل',
                cancelButtonText: 'رجوع',
                confirmButtonColor: '#888',
                cancelButtonColor: '#6c757d',
            }).then(r => {
                if (r.isConfirmed) { reasonInput.value = r.value || ''; form.submit(); }
            });
        });
    });
});
</script>
@endsection
