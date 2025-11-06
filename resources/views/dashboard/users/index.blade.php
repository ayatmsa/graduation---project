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
              <th></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($data as $key => $user)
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
                  <form action="{{ route('users.toggleStatus', encrypt($user->id)) }}" method="POST" style="display:inline-block">
                    @csrf
                    <button type="submit" class="btn btn-{{ $user->active ? 'danger' : 'success' }}">
                      {{ $user->active ? 'الغاء تفعيل' : 'تفعيل' }}
                    </button>
                  </form>
                @endcan
                @can('user-delete')
                  <form action="{{ route('users.destroy', encrypt($user->id)) }}" method="POST" style="display:inline-block">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">الغاء</button>
                  </form>
                @endcan
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>
        {!! $data->render() !!}
      </div>
    </div>
  </div>
</div>
@endsection
