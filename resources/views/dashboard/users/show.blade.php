@extends('layouts.dashboard_app')
@section('title', 'عرض بيانات مستخدم')

@section('content')
<div class="container-fluid">
  <div class="pull-right">
    <a class="btn btn-default" href="{{ route('users.index') }}"><i class="fa fa-arrow-right"></i> الرجوع</a>
  </div>
</div>
<br><br>

<div class="col-xs-12">
  <div class="box-content card">
    <h4 class="box-title">
      <i class="fa fa-user"></i> بيانات مستخدم
      @can('user-edit')
        <a class="pull-left btn btn-info" href="{{ route('users.edit', encrypt($user->id)) }}">
          <i class="fa fa-pencil"></i> تعديل
        </a>
      @endcan
    </h4>

    <div class="card-content">
      <div class="row">
        <div class="col-md-6">
          <div class="row">
            <div class="col-xs-5"><label>اسم المستخدم</label></div>
            <div class="col-xs-7">{{ $user->username }}</div>
          </div>
        </div>

        <div class="col-md-6">
          <div class="row">
            <div class="col-xs-5"><label>البريد الإلكتروني</label></div>
            <div class="col-xs-7">{{ $user->email }}</div>
          </div>
        </div>

        <div class="col-md-6">
          <div class="row">
            <div class="col-xs-5"><label>الصلاحية</label></div>
            <div class="col-xs-7">
              @foreach($user->getRoleNames() as $v)
                <span class="label label-success" style="display:inline-block;margin:2px 0">{{ $v }}</span>
              @endforeach
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>
@endsection
