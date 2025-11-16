@extends('layouts.dashboard_app')
@section('title','إدارة الأطباء')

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
</style>

<div class="row small-spacing">
  <div class="col-xs-12">
    <div class="box-content">
      <h3><i class="ico fa fa-user-md"></i> @yield('title')</h3>
      <br>

      @can('doctor-create')
      <a class="btn btn-success" href="{{ route('doctors.create') }}">
          <i class="fa fa-plus"></i> إضافة طبيب جديد
      </a>
      @endcan

      <br><br>

      <div class="table-responsive">
        <table class="table table-striped table-bordered">
          <thead>
            <tr>
              <th>#</th>
              <th>اسم الطبيب</th>
              <th>التخصص</th>
              <th>الحساب المرتبط</th>
              <th>رقم الرخصة</th>
              <th>رقم الهاتف</th>
              <th>الحالة</th>
              <th>الإجراءات</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($doctors as $index => $doctor)
            <tr>
              <td>{{ $i + $index + 1 }}</td>
              <td>{{ $doctor->full_name }}</td>
              <td>{{ optional($doctor->specialty)->name ?? '-' }}</td>
              <td>{{ optional($doctor->user)->email ?? '-' }}</td>
              <td>{{ $doctor->license_number ?? '-' }}</td>
              <td>{{ $doctor->phone ?? '-' }}</td>
              <td>
                @if($doctor->active)
                  <span class="badge bg-success">مفعل</span>
                @else
                  <span class="badge bg-danger">معطل</span>
                @endif
              </td>
           <td>
    <div class="action-group">
        {{-- عرض --}}
        <a href="{{ route('doctors.show', encrypt($doctor->id)) }}"
           class="btn btn-info btn-sm action-btn">
            عرض
        </a>

        {{-- تعديل بيانات الطبيب --}}
        @can('doctor-edit')
        <a href="{{ route('doctors.edit', encrypt($doctor->id)) }}"
           class="btn btn-primary btn-sm action-btn">
            تعديل
        </a>
        @endcan

        {{-- إدارة دوام وإجازات الطبيب --}}
        @can('doctor-schedule-manage')
        <a href="{{ route('doctors.schedule.edit', encrypt($doctor->id)) }}"
           class="btn btn-warning btn-sm action-btn">
            <i class="fa fa-clock-o"></i> الدوام
        </a>
        @endcan

        {{-- تفعيل / تعطيل --}}
        @can('doctor-edit')
        <form action="{{ route('doctors.toggleStatus', encrypt($doctor->id)) }}"
              method="POST"
              class="d-inline toggle-status-form">
            @csrf
            <button type="button"
                    class="btn btn-{{ $doctor->active ? 'warning' : 'success' }} btn-sm action-btn toggle-status-btn"
                    data-name="{{ $doctor->full_name }}"
                    data-status="{{ $doctor->active ? 'disable' : 'enable' }}">
                {{ $doctor->active ? 'تعطيل' : 'تفعيل' }}
            </button>
        </form>
        @endcan

        {{-- حذف --}}
        @can('doctor-delete')
        <form action="{{ route('doctors.destroy', encrypt($doctor->id)) }}"
              method="POST"
              class="d-inline delete-form">
            @csrf
            @method('DELETE')
            <button type="button"
                    class="btn btn-danger btn-sm action-btn delete-btn"
                    data-name="{{ $doctor->full_name }}">
                حذف
            </button>
        </form>
        @endcan
    </div>
</td>

            </tr>
            @empty
              <tr>
                <td colspan="8" class="text-center text-muted">لا توجد بيانات أطباء حالياً.</td>
              </tr>
            @endforelse
          </tbody>
        </table>

        {!! $doctors->links('dashboard.partials.pagination') !!}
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
                text: `هل أنت متأكد من حذف الطبيب (${name})؟`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'نعم، حذف',
                cancelButtonText: 'إلغاء',
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6'
            }).then(r => { if (r.isConfirmed) form.submit(); });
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
                text: `هل تريد ${action} الطبيب (${name})؟`,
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
