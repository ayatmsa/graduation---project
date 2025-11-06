@extends('layouts.dashboard_app')
@section('title', 'إدارة الصلاحيات')

@section('content')
<div class="row small-spacing">
    <div class="col-xs-12">
        <div class="box-content">
            <h3><i class="ico fa fa-key"></i> @yield('title')</h3>
            <br>
            @can('role-create')
            <a class="btn btn-success" href="{{ route('roles.create') }}">إضافة صلاحية جديدة</a>
            @endcan
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>ر.ق</th>
                            <th>الاسم</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($roles as $key => $role)
                        <tr>
                            <td>{{ ++$i }}</td>
                            <td>{{ $role->name }}</td>
                            <td>
                                <a class="btn btn-info" href="{{ route('roles.show', encrypt($role->id)) }}">عرض</a>
                                @can('role-edit')
                                <a class="btn btn-primary" href="{{ route('roles.edit', encrypt($role->id)) }}">تعديل</a>
                                @endcan
                                @can('role-delete')
                                <form action="{{ route('roles.destroy', encrypt($role->id)) }}" method="POST" style="display:inline-block">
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
                {!! $roles->render() !!}
            </div>
        </div>
    </div>
</div>
@endsection
