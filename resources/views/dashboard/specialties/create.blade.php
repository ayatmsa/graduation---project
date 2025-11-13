@extends('layouts.dashboard_app')
@section('title','إضافة تخصص جديد')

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
            <h3 class="box-title">تخصص جديد</h3>
            <div class="card-content">

                <form id="specialtyCreateForm" method="POST" action="{{ route('specialties.store') }}">
                    @csrf

                    <div class="form-group">
                        <label>اسم التخصص <span class="text-danger">*</span></label>
                        <input type="text"
                               name="name"
                               class="form-control"
                               placeholder="اكتب اسم التخصص"
                               value="{{ old('name') }}">
                        @error('name')<span class="text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label>الوصف (اختياري)</label>
                        <textarea name="description"
                                  class="form-control"
                                  rows="3"
                                  placeholder="أدخل وصفًا مختصرًا">{{ old('description') }}</textarea>
                        @error('description')<span class="text-danger">{{ $message }}</span>@enderror
                    </div>

                    <button type="submit" class="btn btn-success">
                        <i class="fa fa-check-circle"></i> إضافة التخصص
                    </button>
                </form>

            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('specialtyCreateForm');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        Swal.fire({
            title: 'تأكيد الإضافة',
            text: 'هل تود إضافة هذا التخصص؟',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'نعم، إضافة',
            cancelButtonText: 'إلغاء',
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
        }).then((result) => {
            if (result.isConfirmed) form.submit();
        });
    });
});
</script>
@endsection
