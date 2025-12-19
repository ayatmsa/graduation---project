@extends('layouts.dashboard_app')
@section('title','رسائل اتصل بنا')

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
    .filters-row{
        display:flex;
        flex-wrap:wrap;
        gap:10px;
        align-items:center;
        justify-content:space-between;
    }
</style>

<div class="row small-spacing">
    <div class="col-xs-12">
        <div class="box-content">
            <h3><i class="ico fa fa-envelope"></i> @yield('title')</h3>
            <br>

            {{-- فلترة + بحث --}}
            <div class="filters-row">
                <form method="GET" action="{{ route('contact_messages.index') }}" class="form-inline" style="display:flex;gap:8px;flex-wrap:wrap;">
                    <select name="status" class="form-control">
                        <option value="">كل الحالات</option>
                        <option value="new"         {{ request('status')=='new' ? 'selected' : '' }}>جديدة</option>
                        <option value="in_progress" {{ request('status')=='in_progress' ? 'selected' : '' }}>قيد المعالجة</option>
                        <option value="closed"      {{ request('status')=='closed' ? 'selected' : '' }}>مغلقة</option>
                    </select>

                    <input type="text" name="q" class="form-control" placeholder="بحث (اسم/هاتف/إيميل/موضوع)"
                           value="{{ request('q') }}" style="min-width:260px">

                    <button class="btn btn-primary" type="submit">
                        <i class="fa fa-search"></i> بحث
                    </button>

                    <a class="btn btn-default" href="{{ route('contact_messages.index') }}">
                        <i class="fa fa-refresh"></i> إعادة
                    </a>
                </form>
            </div>

            <br>

            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th>#</th>
                            <th>الاسم</th>
                            <th>الهاتف</th>
                            <th>الإيميل</th>
                            <th>الموضوع</th>
                            <th>الحالة</th>
                            <th>التاريخ</th>
                            <th style="width:280px">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($messages as $index => $msg)
                        <tr>
                            <td>{{ $i + $index + 1 }}</td>
                            <td>{{ $msg->name }}</td>
                            <td>{{ $msg->phone ?? '-' }}</td>
                            <td>{{ $msg->email ?? '-' }}</td>
                            <td title="{{ $msg->subject }}">{{ \Illuminate\Support\Str::limit($msg->subject, 40) }}</td>
                            <td>
                                @if($msg->status === 'new')
                                    <span class="badge bg-info">جديدة</span>
                                @elseif($msg->status === 'in_progress')
                                    <span class="badge bg-warning">قيد المعالجة</span>
                                @else
                                    <span class="badge bg-success">مغلقة</span>
                                @endif
                            </td>
                            <td>{{ $msg->created_at?->format('Y-m-d H:i') }}</td>
                            <td>
                                <div class="action-group">
                                    @can('support-list')
                                        <a href="{{ route('contact_messages.show', encrypt($msg->id)) }}"
                                           class="btn btn-info btn-sm action-btn">
                                            عرض
                                        </a>
                                    @endcan

                                    @can('support-edit')
                                        <form action="{{ route('contact_messages.toggle', encrypt($msg->id)) }}"
                                              method="POST" class="d-inline toggle-status-form">
                                            @csrf
                                            <button type="button"
                                                    class="btn btn-warning btn-sm action-btn toggle-status-btn"
                                                    data-name="{{ $msg->name }}"
                                                    data-subject="{{ $msg->subject }}"
                                                    data-status="{{ $msg->status }}">
                                                تغيير حالة
                                            </button>
                                        </form>
                                    @endcan

                                    @can('support-delete')
                                        <form action="{{ route('contact_messages.destroy', encrypt($msg->id)) }}"
                                              method="POST" class="d-inline delete-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button"
                                                    class="btn btn-danger btn-sm action-btn delete-btn"
                                                    data-name="{{ $msg->name }}"
                                                    data-subject="{{ $msg->subject }}">
                                                حذف
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted">لا توجد رسائل حالياً.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>

                {!! $messages->links() !!}
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // تبديل الحالة (cycle) من خلال زر واحد
    document.querySelectorAll('.toggle-status-btn').forEach(btn => {
        btn.addEventListener('click', e => {
            e.preventDefault();

            const form = btn.closest('.toggle-status-form');
            const name = btn.dataset.name;
            const subject = btn.dataset.subject;
            const status = btn.dataset.status;

            let nextStatusText = 'قيد المعالجة';
            if (status === 'in_progress') nextStatusText = 'مغلقة';
            if (status === 'closed') nextStatusText = 'جديدة';

            Swal.fire({
                title: 'تأكيد تغيير الحالة',
                text: `هل تريد تغيير حالة رسالة (${name}) - (${subject}) إلى: ${nextStatusText} ؟`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'نعم، غيّر',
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
            const subject = btn.dataset.subject;

            Swal.fire({
                title: 'تأكيد الحذف',
                text: `هل أنت متأكد من حذف رسالة (${name}) - (${subject})؟`,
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
