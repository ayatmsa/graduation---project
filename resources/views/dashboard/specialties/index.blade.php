@extends('layouts.dashboard_app')
@section('title','إدارة التخصصات الطبية')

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

    table.table {
        width: 100%;
        table-layout: auto;
        white-space: nowrap;
    }

    table th, table td {
        vertical-align: middle !important;
        text-align: center;
        padding: 8px 10px;
    }

    .table-responsive {
        display: block;
        width: 100%;
        overflow-x: auto;
        white-space: nowrap;
    }
</style>

<div class="row small-spacing">
    <div class="col-xs-12">
        <div class="box-content">
            <h3><i class="ico fa fa-stethoscope"></i> @yield('title')</h3>
            <br>

            @can('specialty-create')
                <a class="btn btn-success" href="{{ route('specialties.create') }}">
                    <i class="fa fa-plus"></i> إضافة تخصص جديد
                </a>
            @endcan

            <br><br>

            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th>#</th>
                            <th>اسم التخصص</th>
                            <th>الوصف</th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($specialties as $index => $specialty)
                        <tr>
                            <td>{{ $i + $index + 1 }}</td>
                            <td>{{ $specialty->name }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($specialty->description, 60) }}</td>
                            <td>
                                @if($specialty->active)
                                    <span class="badge bg-success">مفعل</span>
                                @else
                                    <span class="badge bg-danger">معطل</span>
                                @endif
                            </td>
                            <td>
                                <div class="action-group">
                                    <a href="{{ route('specialties.show', encrypt($specialty->id)) }}"
                                       class="btn btn-info btn-sm action-btn">
                                        عرض
                                    </a>

                                    @can('specialty-edit')
                                        <a href="{{ route('specialties.edit', encrypt($specialty->id)) }}"
                                           class="btn btn-primary btn-sm action-btn">
                                            تعديل
                                        </a>
                                    @endcan

                                    @can('specialty-changestatus')
                                        <form action="{{ route('specialties.toggleStatus', encrypt($specialty->id)) }}"
                                              method="POST"
                                              class="d-inline toggle-status-form">
                                            @csrf
                                            <button type="button"
                                                    class="btn btn-{{ $specialty->active ? 'warning' : 'success' }} btn-sm action-btn toggle-status-btn"
                                                    data-name="{{ $specialty->name }}"
                                                    data-status="{{ $specialty->active ? 'disable' : 'enable' }}">
                                                {{ $specialty->active ? 'تعطيل' : 'تفعيل' }}
                                            </button>
                                        </form>
                                    @endcan

                                    @can('specialty-delete')
                                        <form action="{{ route('specialties.destroy', encrypt($specialty->id)) }}"
                                              method="POST"
                                              class="d-inline delete-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button"
                                                    class="btn btn-danger btn-sm action-btn delete-btn"
                                                    data-name="{{ $specialty->name }}">
                                                حذف
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted">لا توجد تخصصات مسجّلة حالياً.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>

                <div class="text-center">
    {!! $specialties->appends(request()->query())->links('dashboard.partials.pagination') !!}
</div>

            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // SweetAlert للتأكيد على الحذف
    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.addEventListener('click', e => {
            e.preventDefault();
            const form = btn.closest('.delete-form');
            const name = btn.dataset.name;
            Swal.fire({
                title: 'تأكيد الحذف',
                text: `هل أنت متأكد من حذف التخصص (${name})؟`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'نعم، حذف',
                cancelButtonText: 'إلغاء',
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6'
            }).then(r => { if (r.isConfirmed) form.submit(); });
        });
    });

    // SweetAlert للتفعيل / التعطيل
    document.querySelectorAll('.toggle-status-btn').forEach(btn => {
        btn.addEventListener('click', e => {
            e.preventDefault();
            const form = btn.closest('.toggle-status-form');
            const name = btn.dataset.name;
            const action = btn.dataset.status === 'disable' ? 'تعطيل' : 'تفعيل';
            Swal.fire({
                title: `تأكيد ${action}`,
                text: `هل تريد ${action} التخصص (${name})؟`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: `نعم، ${action}`,
                cancelButtonText: 'إلغاء',
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#aaa'
            }).then(r => { if (r.isConfirmed) form.submit(); });
        });
    });
});
</script>
@endsection
