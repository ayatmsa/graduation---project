@extends('layouts.dashboard_app')
@section('title','إدارة المرضى')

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
            <h3><i class="ico fa fa-user"></i> @yield('title')</h3>
            <br>

            @can('patient-create')
                <a class="btn btn-success" href="{{ route('patients.create') }}">
                    <i class="fa fa-plus"></i> إضافة مريض جديد
                </a>
            @endcan

            <br><br>

            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th>#</th>
                            <th>اسم المريض</th>
                            <th>الجنس</th>
                            <th>تاريخ الميلاد</th>
                            <th>الهاتف</th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($patients as $index => $patient)
                        <tr>
                            <td>{{ $i + $index + 1 }}</td>
                            <td>{{ $patient->full_name }}</td>
                            <td>
                                @if($patient->gender === 'male')
                                    ذكر
                                @elseif($patient->gender === 'female')
                                    أنثى
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $patient->birth_date ? $patient->birth_date->format('Y-m-d') : '-' }}</td>
                            <td>{{ $patient->phone ?? '-' }}</td>
                            <td>
                                @if($patient->active)
                                    <span class="badge bg-success">مفعل</span>
                                @else
                                    <span class="badge bg-danger">معطل</span>
                                @endif
                            </td>
                            
                            <td>

                                <div class="action-group">
                                    @can('medical-record-list')
<a class="btn btn-sm btn-outline-primary"
   href="{{ route('patients.dentalChart', encrypt($patient->id)) }}">
   🦷 مخطط
</a>
@endcan

                                    <a href="{{ route('patients.show', encrypt($patient->id)) }}"
                                       class="btn btn-info btn-sm action-btn">عرض</a>

                                    @can('patient-edit')
                                        <a href="{{ route('patients.edit', encrypt($patient->id)) }}"
                                           class="btn btn-primary btn-sm action-btn">تعديل</a>
                                    @endcan

                                    @can('patient-changestatus')
                                        <form action="{{ route('patients.toggleStatus', encrypt($patient->id)) }}"
                                              method="POST"
                                              class="d-inline toggle-status-form">
                                            @csrf
                                            <button type="button"
                                                    class="btn btn-{{ $patient->active ? 'warning' : 'success' }} btn-sm action-btn toggle-status-btn"
                                                    data-name="{{ $patient->full_name }}"
                                                    data-status="{{ $patient->active ? 'disable' : 'enable' }}">
                                                {{ $patient->active ? 'تعطيل' : 'تفعيل' }}
                                            </button>
                                        </form>
                                    @endcan

                                    @can('patient-delete')
                                        <form action="{{ route('patients.destroy', encrypt($patient->id)) }}"
                                              method="POST"
                                              class="d-inline delete-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button"
                                                    class="btn btn-danger btn-sm action-btn delete-btn"
                                                    data-name="{{ $patient->full_name }}">
                                                حذف
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted">لا توجد بيانات مرضى حالياً.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>

                {!! $patients->links() !!}
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // تأكيد الحذف
    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.addEventListener('click', e => {
            e.preventDefault();
            const form = btn.closest('.delete-form');
            const name = btn.dataset.name;

            Swal.fire({
                title: 'تأكيد الحذف',
                text: `هل أنت متأكد من حذف المريض (${name})؟`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'نعم، حذف',
                cancelButtonText: 'إلغاء',
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                reverseButtons: true
            }).then(result => {
                if (result.isConfirmed) form.submit();
            });
        });
    });

    // تأكيد التفعيل/التعطيل
    document.querySelectorAll('.toggle-status-btn').forEach(btn => {
        btn.addEventListener('click', e => {
            e.preventDefault();
            const form = btn.closest('.toggle-status-form');
            const name = btn.dataset.name;
            const action = btn.dataset.status === 'disable' ? 'تعطيل' : 'تفعيل';

            Swal.fire({
                title: `تأكيد ${action}`,
                text: `هل تريد ${action} المريض (${name})؟`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: `نعم، ${action}`,
                cancelButtonText: 'إلغاء',
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#aaa',
                reverseButtons: true
            }).then(result => {
                if (result.isConfirmed) form.submit();
            });
        });
    });
});
</script>
@endsection
