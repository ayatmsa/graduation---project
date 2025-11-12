@extends('layouts.dashboard_app')
@section('title', 'تعديل بيانات مستخدم')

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
            <h3 class="box-title">تعديل بيانات مستخدم</h3>
            <div class="card-content">
                <form method="POST" action="{{ route('users.update', encrypt($user->id)) }}" id="edit-user-form">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>اسم المستخدم</label>
                                <input type="text" class="form-control" name="username" value="{{ old('username', $user->username) }}" placeholder="اسم المستخدم">
                                @error('username')<span class="text-danger"><strong>{{ $message }}</strong></span>@enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>البريد الإلكتروني</label>
                                <input type="email" class="form-control" name="email" value="{{ old('email', $user->email) }}" placeholder="البريد الإلكتروني">
                                @error('email')<span class="text-danger"><strong>{{ $message }}</strong></span>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>كلمة المرور (اتركها فارغة إن لم ترد تغييرها)</label>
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
                                {!! Form::select('roles[]', $roles, $userRole, ['class' => 'form-control', 'multiple']) !!}
                                @error('roles')<span class="text-danger"><strong>{{ $message }}</strong></span>@enderror
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-fill pull-left">تعديل مستخدم</button>
                    <div class="clearfix"></div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('edit-user-form');
    form.addEventListener('submit', function(e){
        e.preventDefault();
        Swal.fire({
            title: 'تأكيد التعديل',
            text: 'هل تريد حفظ التعديلات على هذا المستخدم؟',
            icon: 'info',
            showCancelButton: true,
            confirmButtonText: 'نعم، حفظ التعديلات',
            cancelButtonText: 'إلغاء',
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#aaa'
        }).then(result => {
            if (result.isConfirmed) form.submit();
        });
    });
});
</script>
