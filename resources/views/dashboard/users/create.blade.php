@extends('layouts.dashboard_app')
@section('title', 'إضافة مستخدم')

@section('content')
<div class="container-fluid">
    <div class="pull-right">
        <a class="btn btn-primary" href="{{ route('users.index') }}">الرجوع</a>
    </div>
</div>
<br><br>
<div class="row small-spacing">
    <div class="col-lg-8 col-xs-12">
        <div class="box-content card white">
            <h3 class="box-title">مستخدم جديد</h3>
            <div class="card-content">
                <form method="POST" action="{{ route('users.store') }}" id="create-user-form">
                    @csrf
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>اسم المستخدم</label>
                                <input type="text" class="form-control" name="username" value="{{ old('username') }}" placeholder="اسم المستخدم">
                                @error('username')<span class="text-danger"><strong>{{ $message }}</strong></span>@enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>البريد الإلكتروني</label>
                                <input type="email" class="form-control" name="email" value="{{ old('email') }}" placeholder="البريد الإلكتروني">
                                @error('email')<span class="text-danger"><strong>{{ $message }}</strong></span>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>كلمة المرور</label>
                                <input type="password" class="form-control" name="password" placeholder="كلمة المرور">
                                @error('password')<span class="text-danger"><strong>{{ $message }}</strong></span>@enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>تأكيد كلمة المرور</label>
                                <input type="password" class="form-control" name="confirm-password" placeholder="تأكيد كلمة المرور">
                                @error('confirm-password')<span class="text-danger"><strong>{{ $message }}</strong></span>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>الصلاحية</label>
                                {!! Form::select('roles[]', $roles, [], ['class' => 'form-control', 'multiple']) !!}
                                @error('roles')<span class="text-danger"><strong>{{ $message }}</strong></span>@enderror
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success btn-fill pull-left">إضافة مستخدم</button>
                    <div class="clearfix"></div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('create-user-form');
    form.addEventListener('submit', function(e){
        e.preventDefault();
        Swal.fire({
            title: 'تأكيد الإضافة',
            text: 'هل أنت متأكد من إضافة هذا المستخدم؟',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'نعم، أضف المستخدم',
            cancelButtonText: 'إلغاء',
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#aaa'
        }).then(result => {
            if (result.isConfirmed) form.submit();
        });
    });
});
</script>
