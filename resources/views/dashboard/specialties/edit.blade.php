@extends('layouts.dashboard_app')
@section('title','تعديل تخصص')

@section('content')
<div class="container-fluid">
    <div class="pull-right">
        <a class="btn btn-primary" href="{{ route('specialties.index') }}">الرجوع</a>
    </div>
</div>

<br><br>

<div class="row small-spacing">
    <div class="col-lg-8 col-xs-12">
        <div class="box-content card white">
            <h3 class="box-title">تعديل تخصص</h3>
            <div class="card-content">

                <form id="specialtyEditForm"
                      method="POST"
                      action="{{ route('specialties.update', encrypt($specialty->id)) }}">
                    @csrf
                    @method('PUT')

                    <div class="form-group">
                        <label>اسم التخصص <span class="text-danger">*</span></label>
                        <input type="text"
                               name="name"
                               class="form-control"
                               value="{{ old('name', $specialty->name) }}"
                               placeholder="اسم التخصص">
                        @error('name')<span class="text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label>الوصف (اختياري)</label>
                        <textarea name="description"
                                  class="form-control"
                                  rows="3"
                                  placeholder="الوصف">{{ old('description', $specialty->description) }}</textarea>
                        @error('description')<span class="text-danger">{{ $message }}</span>@enderror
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
    const form = document.getElementById('specialtyEditForm');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        Swal.fire({
            title: 'تأكيد التعديل',
            text: 'هل تود حفظ التعديلات؟',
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
