@extends('layouts.dashboard_app')
@section('title','تعديل خدمة')

@section('content')
<div class="container-fluid">
    <div class="pull-right">
        <a class="btn btn-primary" href="{{ route('services.index') }}">الرجوع</a>
    </div>
</div>

<br><br>

<div class="row small-spacing">
    <div class="col-lg-8 col-xs-12">
        <div class="box-content card white">
            <h3 class="box-title">تعديل خدمة</h3>
            <div class="card-content">

                <form id="serviceEditForm"
                      method="POST"
                      action="{{ route('services.update', encrypt($service->id)) }}">
                    @csrf
                    @method('PUT')

                    <div class="form-group">
                        <label>اسم الخدمة <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control"
                               value="{{ old('name', $service->name) }}">
                        @error('name')<span class="text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label>الفئة (اختياري)</label>
                        <input type="text" name="category" class="form-control"
                               value="{{ old('category', $service->category) }}">
                        @error('category')<span class="text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>المدة الافتراضية (بالدقائق)</label>
                                <input type="number" name="default_duration_minutes"
                                       class="form-control"
                                       value="{{ old('default_duration_minutes', $service->default_duration_minutes) }}"
                                       min="10" max="480">
                                @error('default_duration_minutes')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label>السعر (اختياري)</label>
                                <input type="number" step="0.01" name="default_price"
                                       class="form-control"
                                       value="{{ old('default_price', $service->default_price) }}">
                                @error('default_price')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>وصف الخدمة</label>
                        <textarea name="description" class="form-control" rows="3">{{ old('description', $service->description) }}</textarea>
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
    const form = document.getElementById('serviceEditForm');
    form.addEventListener('submit', function (e) {
        e.preventDefault();

        Swal.fire({
            title: 'تأكيد التعديل',
            text: 'هل تود حفظ التعديلات على هذه الخدمة؟',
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
