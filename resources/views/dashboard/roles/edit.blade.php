@extends('layouts.dashboard_app')
@section('title', 'تعديل بيانات صلاحية')

@section('content')
<div class="container-fluid">
    <div class="pull-right">
        <a class="btn btn-primary" href="{{ route('roles.index') }}">الرجوع</a>
    </div>
</div>
<br><br>
<div class="row small-spacing">
    <div class="col-lg-8 col-xs-12">
        <div class="box-content card white">
            <h3 class="box-title">تعديل بيانات صلاحية</h3>
            <div class="card-content">
                <form method="POST" action="{{ route('roles.update', encrypt($role->id)) }}" class="form-horizontal">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <div class="col-md-5">
                            <div class="form-group">
                                <label>الاسم</label>
                                <input type="text" class="form-control" name="name" value="{{ old('name', $role->name) }}" placeholder="الاسم">
                                @error('name')<span class="text-danger"><strong>{{ $message }}</strong></span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="form-group">
                            <strong>الأذونات:</strong><br>
                            @foreach($permission as $value)
                                <label style="display:block;">
                                    <input type="checkbox" name="permission[]" value="{{ $value->id }}" {{ in_array($value->id, $rolePermissions) ? 'checked' : '' }}>
                                    {{ $value->name }}
                                </label>
                            @endforeach
                            @error('permission')<span class="text-danger"><strong>{{ $message }}</strong></span>@enderror
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-fill pull-left">تعديل صلاحية</button>
                    <div class="clearfix"></div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
