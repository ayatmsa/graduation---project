@extends('layouts.dashboard_app')
@section('title', 'إضافة مستخدم')

@section('content')
<div class="container-fluid">
  <div class="pull-right">
    <a class="btn btn-default" href="{{ route('users.index') }}"><i class="fa fa-arrow-right"></i> الرجوع</a>
  </div>
</div>
<br><br>

<div class="row small-spacing">
  <div class="col-lg-8 col-xs-12">
    <div class="box-content card white">
      <h3 class="box-title"><i class="fa fa-user-plus"></i> مستخدم جديد</h3>
      <div class="card-content">
        <form method="POST" action="{{ route('users.store') }}" id="create-user-form">
          @csrf

          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label>اسم المستخدم</label>
                <input type="text" class="form-control" name="username" value="{{ old('username') }}">
                @error('username')<span class="text-danger"><strong>{{ $message }}</strong></span>@enderror
              </div>
            </div>

            <div class="col-md-6">
              <div class="form-group">
                <label>البريد الإلكتروني</label>
                <input type="email" class="form-control" name="email" value="{{ old('email') }}">
                @error('email')<span class="text-danger"><strong>{{ $message }}</strong></span>@enderror
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label>كلمة المرور</label>
                <input type="password" class="form-control" name="password">
                @error('password')<span class="text-danger"><strong>{{ $message }}</strong></span>@enderror
              </div>
            </div>

            <div class="col-md-6">
              <div class="form-group">
                <label>تأكيد كلمة المرور</label>
                <input type="password" class="form-control" name="confirm-password">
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

          <button type="submit" class="btn btn-success btn-fill pull-left">
            <i class="fa fa-check"></i> إضافة
          </button>
          <div class="clearfix"></div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('create-user-form');
  if(!form) return;

  form.addEventListener('submit', function(e){
    e.preventDefault();
    Swal.fire({
      title: 'تأكيد الإضافة',
      text: 'هل أنت متأكد من إضافة هذا المستخدم؟',
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: 'نعم',
      cancelButtonText: 'إلغاء'
    }).then(r => { if(r.isConfirmed) form.submit(); });
  });
});
</script>
@endpush
