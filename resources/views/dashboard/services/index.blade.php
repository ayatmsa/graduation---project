@extends('layouts.dashboard_app')
@section('title','إدارة الخدمات الطبية')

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
            <h3><i class="ico fa fa-medkit"></i> @yield('title')</h3>
            <br>

            @can('service-create')
                <a class="btn btn-success" href="{{ route('services.create') }}">
                    <i class="fa fa-plus"></i> إضافة خدمة جديدة
                </a>
            @endcan

            <br><br>

            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th>#</th>
                            <th>اسم الخدمة</th>
                            <th>الفئة</th>
                            <th>المدة</th>
                            <th>السعر (للعرض)</th>
                            <th>الحالة</th>
                            <th style="width:260px">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($services as $index => $service)
                        <tr>
                            <td>{{ $i + $index + 1 }}</td>
                            <td>{{ $service->name }}</td>
                            <td>{{ $service->category ?? '-' }}</td>
                            <td>{{ $service->default_duration_minutes }} دقيقة</td>
                            <td>
                                @if(!is_null($service->default_price))
                                    {{ number_format($service->default_price,2) }} د.ل
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                @if($service->active)
                                    <span class="badge bg-success">مفعل</span>
                                @else
                                    <span class="badge bg-danger">معطل</span>
                                @endif
                            </td>
                            <td>
                                <div class="action-group">
                                    <a href="{{ route('services.show', encrypt($service->id)) }}"
                                       class="btn btn-info btn-sm action-btn">
                                       عرض
                                    </a>

                                    @can('service-edit')
                                        <a href="{{ route('services.edit', encrypt($service->id)) }}"
                                           class="btn btn-primary btn-sm action-btn">
                                           تعديل
                                        </a>
                                    @endcan

                                    @can('service-changestatus')
                                        <form action="{{ route('services.toggleStatus', encrypt($service->id)) }}"
                                              method="POST" class="d-inline toggle-status-form">
                                            @csrf
                                            <button type="button"
                                                    class="btn btn-{{ $service->active ? 'warning' : 'success' }} btn-sm action-btn toggle-status-btn"
                                                    data-name="{{ $service->name }}"
                                                    data-status="{{ $service->active ? 'disable' : 'enable' }}">
                                                {{ $service->active ? 'تعطيل' : 'تفعيل' }}
                                            </button>
                                        </form>
                                    @endcan

                                    @can('service-delete')
                                        <form action="{{ route('services.destroy', encrypt($service->id)) }}"
                                              method="POST" class="d-inline delete-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button"
                                                    class="btn btn-danger btn-sm action-btn delete-btn"
                                                    data-name="{{ $service->name }}">
                                                حذف
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted">لا توجد خدمات مسجّلة حالياً.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>

                {!! $services->links() !!}
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // تفعيل/تعطيل
    document.querySelectorAll('.toggle-status-btn').forEach(btn => {
        btn.addEventListener('click', e => {
            e.preventDefault();
            const form = btn.closest('.toggle-status-form');
            const name = btn.dataset.name;
            const action = btn.dataset.status === 'disable' ? 'تعطيل' : 'تفعيل';

            Swal.fire({
                title: `تأكيد ${action}`,
                text: `هل تريد ${action} الخدمة (${name})؟`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: `نعم، ${action}`,
                cancelButtonText: 'إلغاء',
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#aaa',
                reverseButtons: true
            }).then(r => { if (r.isConfirmed) form.submit(); });
        });
    });

    // حذف
    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.addEventListener('click', e => {
            e.preventDefault();
            const form = btn.closest('.delete-form');
            const name = btn.dataset.name;

            Swal.fire({
                title: 'تأكيد الحذف',
                text: `هل أنت متأكد من حذف الخدمة (${name})؟`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'نعم، حذف',
                cancelButtonText: 'إلغاء',
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                reverseButtons: true
            }).then(r => { if (r.isConfirmed) form.submit(); });
        });
    });
});
</script>
@endsection
