{{-- resources/views/dashboard/roles/show.blade.php --}}
@extends('layouts.dashboard_app')
@section('title', 'عرض بيانات الصلاحية')

@section('content')
<div class="container-fluid">
  <div class="pull-right">
    <a class="btn btn-primary" href="{{ route('roles.index') }}">الرجوع</a>
  </div>
</div>

<br><br>

<div class="col-xs-12">
  <div class="box-content card">
    <h4 class="box-title">
      بيانات الصلاحية
      <a class="pull-left text-white" href="{{ route('roles.edit', encrypt($role->id)) }}">تعديل</a>
    </h4>

    <div class="card-content">
      <div class="row">
        <div class="col-md-6">
          <div class="row">
            <div class="col-xs-5"><label>الاسم</label></div>
            <div class="col-xs-7">{{ $role->name }}</div>
          </div>
        </div>
      </div>

      <div class="row" style="margin-top:12px">
        <div class="col-xs-12"><label>الأذونات:</label></div>
      </div>

      <br>

      <div class="row">
        <ul class="list-inline">
          @foreach($rolePermissions as $v)
            <li class="margin-bottom-10">
              <button type="button" class="btn btn-success waves-effect waves-light">
                {{ __('permissions.' . $v->name) }}
                <small class="d-block text-white-50" style="direction:ltr">{{ $v->name }}</small>
              </button>
            </li>
          @endforeach
        </ul>
      </div>
    </div>
  </div>
</div>
@endsection
