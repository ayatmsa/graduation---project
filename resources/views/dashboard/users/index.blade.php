@extends('layouts.dashboard_app')
@section('title','إدارة المستخدمين')

@section('content')
<div class="row small-spacing">
  <div class="col-xs-12">
    <div class="box-content">
      <h3><i class="ico fa fa-users"></i> @yield('title')</h3>
      <br>

      @can('user-create')
      <a class="btn btn-success" href="{{ route('users.create') }}">إضافة مستخدم جديد</a>
      @endcan

      <div class="table-responsive">
        <table class="table table-striped">
          <thead>
            <tr>
              <th>ر.ق</th>
              <th>الاسم</th>
              <th>البريد الإلكتروني</th>
              <th>الصلاحية</th>
              <th>حالة الحساب</th>
              <th style="width:260px">الإجراءات</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($data as $key => $user)
            <tr>
              <td>{{ ++$i }}</td>
              <td>{{ $user->username }}</td>
              <td>{{ $user->email }}</td>
              <td>
                @foreach($user->getRoleNames() as $v)
                  <label class="badge badge-info">{{ $v }}</label>
                @endforeach
              </td>
              <td>
                @if($user->active)
                  <span class="notice" style="background: green;color:white">مفعل</span>
                @else
                  <span class="notice notice-danger">معطل</span>
                @endif
              </td>
              <td>
                <a class="btn btn-info" href="{{ route('users.show', encrypt($user->id)) }}">عرض</a>

                @can('user-edit')
                  <a class="btn btn-primary" href="{{ route('users.edit', encrypt($user->id)) }}">تعديل</a>
                @endcan

                @can('user-changestatus')
                  @if($user->id !== auth()->id())
                    <form action="{{ route('users.toggleStatus', encrypt($user->id)) }}" method="POST" class="toggle-status-form" style="display:inline-block">
                      @csrf
                      <button
                        type="submit"
                        class="btn btn-{{ $user->active ? 'warning' : 'success' }} toggle-status-btn"
                        data-name="{{ $user->username }}"
                        data-status="{{ $user->active ? 'disable' : 'enable' }}">
                        {{ $user->active ? 'تعطيل' : 'تفعيل' }}
                      </button>
                    </form>
                  @endif
                @endcan

                @can('user-delete')
                  @if($user->id !== auth()->id())
                    <form action="{{ route('users.destroy', encrypt($user->id)) }}" method="POST" class="delete-form" style="display:inline-block">
                      @csrf
                      @method('DELETE')
                      <button
                        type="submit"
                        class="btn btn-danger delete-btn"
                        data-name="{{ $user->username }}">
                        حذف
                      </button>
                    </form>
                  @endif
                @endcan
              </td>
            </tr>
            @empty
              <tr>
                <td colspan="6" class="text-center">لا توجد بيانات.</td>
              </tr>
            @endforelse
          </tbody>
        </table>

        {!! $data->render() !!}
      </div>
    </div>
  </div>
</div>
@endsection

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
                text: `هل أنت متأكد من حذف المستخدم (${name})؟`,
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
                text: `هل تريد ${action} المستخدم (${name})؟`,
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

