@extends('layouts.dashboard_app')
@section('title', 'تغيير كلمة المرور')

@section('content')
<br><br>
<div class="row small-spacing">
  <div class="col-lg-8 col-xs-12">
    <div class="box-content card white">
      <h3 class="box-title"><i class="fa fa-key"></i> تغيير كلمة المرور</h3>
      <div class="card-content">
        <form action="{{ route('users.password.update') }}" method="POST" id="change-password-form">
          @csrf

          <div class="form-group">
            <label>كلمة المرور القديمة</label>
            <input name="old_password" type="password" class="form-control @error('old_password') is-invalid @enderror">
            @error('old_password')<span class="text-danger">{{ $message }}</span>@enderror
          </div>

          <div class="form-group">
            <label>كلمة المرور الجديدة</label>
            <input name="new_password" type="password" class="form-control @error('new_password') is-invalid @enderror">
            @error('new_password')<span class="text-danger">{{ $message }}</span>@enderror
          </div>

          <div class="form-group">
            <label>تأكيد كلمة المرور الجديدة</label>
            <input name="new_password_confirmation" type="password" class="form-control">
          </div>

          <button type="submit" class="btn btn-info btn-fill pull-left">
            <i class="fa fa-save"></i> حفظ
          </button>
          <a href="{{ url()->previous() }}" class="btn btn-default pull-left" style="margin-left:8px">رجوع</a>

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
  const form = document.getElementById('change-password-form');
  if(!form) return;

  form.addEventListener('submit', function(e){
    e.preventDefault();

    const oldP = form.querySelector('input[name="old_password"]').value.trim();
    const newP = form.querySelector('input[name="new_password"]').value.trim();
    const newPc = form.querySelector('input[name="new_password_confirmation"]').value.trim();

    if(!oldP || !newP || !newPc){
      Swal.fire('تنبيه', 'رجاءً املأ كل الحقول.', 'info');
      return;
    }
    if(newP !== newPc){
      Swal.fire('تنبيه', 'كلمة المرور الجديدة وتأكيدها غير متطابقين.', 'warning');
      return;
    }

    Swal.fire({
      title: 'تأكيد تغيير كلمة المرور',
      text: 'هل أنت متأكد من تغيير كلمة المرور؟',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'نعم، غيّرها',
      cancelButtonText: 'إلغاء'
    }).then(r => { if(r.isConfirmed) form.submit(); });
  });
});
</script>
@endpush
