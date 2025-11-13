@extends('layouts.dashboard_app')
@section('title','إضافة طبيب جديد')

@section('content')
<div class="container-fluid">
    <div class="pull-right">
        <a class="btn btn-primary" href="{{ route('doctors.index') }}">الرجوع</a>
    </div>
</div>

<br><br>

<div class="row small-spacing">
    <div class="col-lg-10 col-xs-12">
        <div class="box-content card white">
            <h3 class="box-title">إضافة طبيب جديد + إنشاء حساب مستخدم</h3>
            <div class="card-content">

                <form id="doctorCreateForm" method="POST" action="{{ route('doctors.store') }}">
                    @csrf

                    {{-- ======================= بيانات المستخدم ======================= --}}
                    <h4 class="text-primary">بيانات حساب الدخول (User)</h4>
                    <hr>

                    <div class="row">
                        {{-- Username --}}
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>اسم المستخدم <span class="text-danger">*</span></label>
                                <input type="text" name="username" class="form-control"
                                       value="{{ old('username') }}" placeholder="username">
                                @error('username')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        {{-- Email --}}
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>البريد الإلكتروني <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control"
                                       value="{{ old('email') }}" placeholder="example@clinic.com">
                                @error('email')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        {{-- Password --}}
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>كلمة المرور <span class="text-danger">*</span></label>
                                <input type="password" name="password" class="form-control" placeholder="كلمة المرور">
                                @error('password')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        {{-- Confirm Password --}}
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>تأكيد كلمة المرور <span class="text-danger">*</span></label>
                                <input type="password" name="confirm-password" class="form-control" placeholder="إعادة كلمة المرور">
                                @error('confirm-password')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    {{-- ======================= بيانات الطبيب ======================= --}}
                    <h4 class="text-primary" style="margin-top:25px;">بيانات الطبيب</h4>
                    <hr>

                    <div class="row">
                        {{-- Full Name --}}
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>الاسم الكامل للطبيب <span class="text-danger">*</span></label>
                                <input type="text" name="full_name" class="form-control"
                                       value="{{ old('full_name') }}" placeholder="الاسم الكامل">
                                @error('full_name')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        {{-- Specialty --}}
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>التخصص <span class="text-danger">*</span></label>
                                <select name="specialty_id" class="form-control">
                                    <option value="">-- اختر التخصص --</option>
                                    @foreach($specialties as $spec)
                                        <option value="{{ $spec->id }}">{{ $spec->name }}</option>
                                    @endforeach
                                </select>
                                @error('specialty_id')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        {{-- License Number --}}
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>رقم الرخصة</label>
                                <input type="text" name="license_number" class="form-control"
                                       value="{{ old('license_number') }}" placeholder="رقم الرخصة">
                            </div>
                        </div>

                        {{-- Phone --}}
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>رقم الهاتف</label>
                                <input type="text" name="phone" class="form-control"
                                       value="{{ old('phone') }}" placeholder="رقم الهاتف">
                            </div>
                        </div>
                    </div>

                    {{-- Notes --}}
                    <div class="form-group">
                        <label>ملاحظات (اختياري)</label>
                        <textarea name="notes" class="form-control" rows="3">{{ old('notes') }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-success">
                        <i class="fa fa-check-circle"></i> إضافة الطبيب
                    </button>

                </form>

            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('doctorCreateForm');

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        Swal.fire({
            title: 'تأكيد الإضافة',
            text: 'هل تود إضافة الطبيب مع حساب المستخدم المرتبط؟',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'نعم، إضافة',
            cancelButtonText: 'إلغاء',
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
        }).then(result => {
            if (result.isConfirmed) form.submit();
        });
    });
});
</script>
@endsection
