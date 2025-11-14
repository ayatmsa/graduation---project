@extends('layouts.dashboard_app')
@section('title','تعديل بيانات مريض')

@section('content')
<div class="container-fluid">
    <div class="pull-right">
        <a class="btn btn-primary" href="{{ route('patients.index') }}">الرجوع</a>
    </div>
</div>

<br><br>

<div class="row small-spacing">
    <div class="col-lg-10 col-xs-12">
        <div class="box-content card white">
            <h3 class="box-title">تعديل بيانات مريض</h3>
            <div class="card-content">

                <form id="patientEditForm"
                      method="POST"
                      action="{{ route('patients.update', encrypt($patient->id)) }}">
                    @csrf
                    @method('PUT')

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>اسم المريض <span class="text-danger">*</span></label>
                                <input type="text"
                                       name="full_name"
                                       class="form-control"
                                       value="{{ old('full_name', $patient->full_name) }}"
                                       placeholder="اسم المريض الكامل">
                                @error('full_name')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="form-group">
                                <label>الجنس</label>
                                <select name="gender" class="form-control">
                                    <option value="">-- غير محدد --</option>
                                    <option value="male"   {{ old('gender', $patient->gender) === 'male'   ? 'selected' : '' }}>ذكر</option>
                                    <option value="female" {{ old('gender', $patient->gender) === 'female' ? 'selected' : '' }}>أنثى</option>
                                </select>
                                @error('gender')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="form-group">
                                <label>تاريخ الميلاد</label>
                                <input type="date"
                                       name="birth_date"
                                       class="form-control"
                                       value="{{ old('birth_date', optional($patient->birth_date)->format('Y-m-d')) }}">
                                @error('birth_date')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>رقم الهاتف</label>
                                <input type="text"
                                       name="phone"
                                       class="form-control"
                                       value="{{ old('phone', $patient->phone) }}"
                                       placeholder="رقم الهاتف">
                                @error('phone')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label>البريد الإلكتروني</label>
                                <input type="email"
                                       name="email"
                                       class="form-control"
                                       value="{{ old('email', $patient->email) }}"
                                       placeholder="example@mail.com">
                                @error('email')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <hr>
                    <h4 class="text-primary">البيانات الطبية</h4>
                    <br>

                    <div class="form-group">
                        <label>السوابق المرضية</label>
                        <textarea name="medical_history"
                                  class="form-control"
                                  rows="3"
                                  placeholder="أمراض سابقة، عمليات، مشاكل صحية...">{{ old('medical_history', $patient->medical_history) }}</textarea>
                        @error('medical_history')<span class="text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label>الأدوية الحالية</label>
                        <textarea name="current_medications"
                                  class="form-control"
                                  rows="3"
                                  placeholder="الأدوية التي يتناولها المريض حالياً">{{ old('current_medications', $patient->current_medications) }}</textarea>
                        @error('current_medications')<span class="text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label>الحساسية من الأدوية</label>
                        <textarea name="allergies"
                                  class="form-control"
                                  rows="2"
                                  placeholder="أي حساسية من أدوية أو مواد">{{ old('allergies', $patient->allergies) }}</textarea>
                        @error('allergies')<span class="text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label>ملاحظات عامة</label>
                        <textarea name="general_notes"
                                  class="form-control"
                                  rows="3"
                                  placeholder="أي ملاحظات إضافية تهم الطبيب">{{ old('general_notes', $patient->general_notes) }}</textarea>
                        @error('general_notes')<span class="text-danger">{{ $message }}</span>@enderror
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
    const form = document.getElementById('patientEditForm');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        Swal.fire({
            title: 'تأكيد التعديل',
            text: 'هل تود حفظ التعديلات على بيانات المريض؟',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'نعم، حفظ',
            cancelButtonText: 'إلغاء',
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#6c757d',
        }).then(result => {
            if (result.isConfirmed) form.submit();
        });
    });
});
</script>
@endsection
