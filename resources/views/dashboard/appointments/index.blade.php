@extends('layouts.dashboard_app')
@section('title','قائمة المواعيد')

@section('content')
<style>
    .action-group {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 6px;
    }
    .action-btn {
        min-width: 80px;
        padding: 5px 10px;
        font-size: 13px;
        font-weight: 600;
        border-radius: 6px;
    }
    .table-responsive {
        display: block;
        width: 100%;
        overflow-x: auto;
        white-space: nowrap;
    }
    table th, table td {
        vertical-align: middle !important;
        text-align: center;
    }
</style>

<div class="row small-spacing">
    <div class="col-xs-12">
        <div class="box-content">
            <h3>
                <i class="ico fa fa-calendar"></i> @yield('title')
            </h3>
            <br>

            <a class="btn btn-info" href="{{ route('appointments.manageByPatient') }}">
                <i class="fa fa-user-md"></i> إدارة المواعيد حسب المريض
            </a>

            <br><br>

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
                            <td>{{ $appointment->scheduled_at?->format('Y-m-d') }}</td>
                            <td>{{ $appointment->scheduled_at?->format('H:i') }}</td>
                            <td>{{ $appointment->duration_minutes }} دقيقة</td>
                            <td>{{ $statusText }}</td>
                            <td>
                                <div class="action-group">
                                    {{-- عرض --}}
                                    <a href="{{ route('appointments.show', encrypt($appointment->id)) }}"
                                       class="btn btn-info btn-sm action-btn">
                                        عرض
                                    </a>

                                    {{-- تعديل --}}
                                    @can('appointment-edit')
                                        <a href="{{ route('appointments.edit', encrypt($appointment->id)) }}"
                                           class="btn btn-primary btn-sm action-btn">
                                            تعديل
                                        </a>
                                    @endcan

                                    {{-- إلغاء (status = cancelled) --}}
                                    @can('appointment-edit')
                                        @if($appointment->status !== 'cancelled')
                                            <form action="{{ route('appointments.cancel', encrypt($appointment->id)) }}"
                                                  method="POST" class="d-inline cancel-form">
                                                @csrf
                                                <input type="hidden" name="cancel_reason">
                                                <button type="button"
                                                        class="btn btn-warning btn-sm action-btn cancel-btn"
                                                        data-id="{{ $appointment->id }}">
                                                    إلغاء
                                                </button>
                                            </form>
                                        @endif
                                    @endcan

                                    {{-- حذف نهائي --}}
                                    @can('appointment-delete')
                                        <form action="{{ route('appointments.destroy', encrypt($appointment->id)) }}"
                                              method="POST" class="d-inline delete-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button"
                                                    class="btn btn-danger btn-sm action-btn delete-btn"
                                                    data-id="{{ $appointment->id }}">
                                                حذف نهائي
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted">
                                لا توجد مواعيد مسجّلة حالياً.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>

                {!! $appointments->links() !!}
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // إلغاء موعد
    document.querySelectorAll('.cancel-btn').forEach(btn => {
        btn.addEventListener('click', e => {
            e.preventDefault();
            const form = btn.closest('.cancel-form');
            const hiddenInput = form.querySelector('input[name="cancel_reason"]');
            const id = btn.dataset.id;

            Swal.fire({
                title: 'إلغاء الموعد',
                text: `اكتب سبب الإلغاء (اختياري):`,
                input: 'text',
                inputPlaceholder: 'مثال: المريض اعتذر عن الحضور',
                showCancelButton: true,
                confirmButtonText: 'تأكيد الإلغاء',
                cancelButtonText: 'رجوع',
                confirmButtonColor: '#f0ad4e',
                cancelButtonColor: '#6c757d',
            }).then(result => {
                if (result.isConfirmed) {
                    hiddenInput.value = result.value || '';
                    form.submit();
                }
            });
        });
    });

    // حذف نهائي
    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.addEventListener('click', e => {
            e.preventDefault();
            const form = btn.closest('.delete-form');
            const id = btn.dataset.id;

            Swal.fire({
                title: 'حذف الموعد نهائياً',
                text: `هل أنت متأكد من حذف الموعد رقم (${id}) حذفاً نهائياً؟`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'نعم، حذف نهائي',
                cancelButtonText: 'إلغاء',
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                reverseButtons: true
            }).then(result => {
                if (result.isConfirmed) form.submit();
            });
        });
    });

});
</script>
@endsection
