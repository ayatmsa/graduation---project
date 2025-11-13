@extends('layouts.dashboard_app')
@section('title','تعديل بيانات طبيب')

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
            <h3 class="box-title">تعديل بيانات طبيب + تحديث بريد المستخدم</h3>
            <div class="card-content">

                <form id="doctorEditForm"
                      method="POST"
                      action="{{ route('doctors.update', encrypt($doctor->id)) }}">
                    @csrf
                    @method('PUT')

                    {{-- ================== بيانات المستخدم ================== --}}
                    <h4 class="text-primary">بيانات حساب الدخول (User)</h4>
                    <hr>

                    <div class="row">
                        {{-- Username للعرض فقط --}}
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>اسم المستخدم (للقراءة فقط)</label>
                                <input type="text"
                                       class="form-control"
                                       value="{{ $doctor->user?->username }}"
                                       disabled>
                            </div>
                        </div>

                        {{-- Email قابل للتعديل --}}
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>البريد الإلكتروني <span class="text-danger">*</span></label>
                                <input type="email"
                                       name="email"
                                       class="form-control"
                                       value="{{ old('email', $doctor->user?->email) }}"
                                       placeholder="example@clinic.com">
                                @error('email')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        {{-- حالة الحساب للعرض فقط --}}
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>حالة الحساب</label>
                                <input type="text"
                                       class="form-control"
                                       value="{{ $doctor->user && $doctor->user->active ? 'مفعل' : 'معطل' }}"
                                       disabled>
                            </div>
                        </div>
                    </div>

                    {{-- ================== بيانات الطبيب ================== --}}
                    <h4 class="text-primary" style="margin-top:25px;">بيانات الطبيب</h4>
                    <hr>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>الاسم الكامل للطبيب <span class="text-danger">*</span></label>
                                <input type="text"
                                       name="full_name"
                                       class="form-control"
                                       value="{{ old('full_name', $doctor->full_name) }}"
                                       placeholder="الاسم الكامل">
                                @error('full_name')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label>التخصص <span class="text-danger">*</span></label>
                                <select name="specialty_id" class="form-control">
                                    <option value="">-- اختر التخصص --</option>
                                    @foreach($specialties as $spec)
                                        <option value="{{ $spec->id }}"
                                            {{ old('specialty_id', $doctor->specialty_id) == $spec->id ? 'selected' : '' }}>
                                            {{ $spec->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('specialty_id')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>رقم الرخصة</label>
                                <input type="text"
                                       name="license_number"
                                       class="form-control"
                                       value="{{ old('license_number', $doctor->license_number) }}"
                                       placeholder="رقم الرخصة">
                                @error('license_number')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label>رقم الهاتف</label>
                                <input type="text"
                                       name="phone"
                                       class="form-control"
                                       value="{{ old('phone', $doctor->phone) }}"
                                       placeholder="رقم الهاتف">
                                @error('phone')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>ملاحظات (اختياري)</label>
                        <textarea name="notes"
                                  class="form-control"
                                  rows="3"
                                  placeholder="ملاحظات إضافية عن الطبيب">{{ old('notes', $doctor->notes) }}</textarea>
                        @error('notes')<span class="text-danger">{{ $message }}</span>@enderror
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> حفظ التعديلات
                    </button>

                </form>

            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('doctorEditForm');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        Swal.fire({
            title: 'تأكيد التعديل',
            text: 'هل تود حفظ التعديلات على بيانات الطبيب والبريد الإلكتروني؟',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'نعم، حفظ',
            cancelButtonText: 'إلغاء',
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#6c757d',
        }).then((result) => {
            if (result.isConfirmed) form.submit();
        });
    });
});
</script>
@endsection
