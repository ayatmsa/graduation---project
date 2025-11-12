@extends('layouts.dashboard_app')
@section('title', 'الملف الشخصي')

@section('content')
<br><br>
<div class="row small-spacing">
    <div class="col-md-3 col-xs-12">
        <div class="box-content bordered primary margin-bottom-20">
            <div class="profile-avatar text-center">
                <img src="{{ $user->image_url ?? 'http://placehold.it/450x450' }}" alt="" style="width:230px;height:230px">
                <form action="{{ route('users.uploadPersonImage') }}" method="POST" enctype="multipart/form-data" id="upload-image-form">
                    @csrf
                    <div class="row"><br>
                        <div class="col-md-12">
                            <div class="form-group">
                                <input type="file" id="personal_image" name="personal_image" class="form-control" accept="image/*">
                                @error('personal_image')<span class="text-danger"><strong>{{ $message }}</strong></span>@enderror
                            </div>
                        </div>
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-block btn-friend"><i class="fa fa-check-circle"></i> تحميل صورة الشخصية</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-9 col-xs-12">
        <div class="box-content card">
            <h4 class="box-title">حول</h4>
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
</div>
@endsection

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('upload-image-form');
    form.addEventListener('submit', function(e){
        e.preventDefault();
        const fileInput = form.querySelector('#personal_image');
        if (!fileInput.value) {
            Swal.fire('تنبيه', 'الرجاء اختيار صورة أولاً.', 'info');
            return;
        }
        Swal.fire({
            title: 'تأكيد رفع الصورة',
            text: 'هل تريد تحميل الصورة الشخصية الجديدة؟',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'نعم، تحميل',
            cancelButtonText: 'إلغاء',
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#aaa'
        }).then(result => {
            if (result.isConfirmed) form.submit();
        });
    });
});
</script>
