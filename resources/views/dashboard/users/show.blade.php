@extends('layouts.dashboard_app')
@section('title', 'عرض بيانات مستخدم')

@section('content')
<div class="container-fluid">
    <div class="pull-right">
        <a class="btn btn-primary" href="{{ route('users.index') }}">الرجوع</a>
    </div>
</div>
<br><br>
<div class="col-xs-12">
    <div class="box-content card">
        <h4 class="box-title">بيانات مستخدم
            @can('user-edit')
              <a class="pull-left text-white btn btn-info" href="{{ route('users.edit', encrypt($user->id)) }}">تعديل</a>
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
                                <label class="badge badge-success">{{ $v }}</label>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
