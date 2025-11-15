@extends('layouts.dashboard_app')
@section('title','إضافة خدمة جديدة')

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
            <h3 class="box-title">خدمة جديدة</h3>
            <div class="card-content">

                <form id="serviceCreateForm" method="POST" action="{{ route('services.store') }}">
                    @csrf

                    <div class="form-group">
                        <label>اسم الخدمة <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control"
                               placeholder="مثال: تنظيف أسنان"
                               value="{{ old('name') }}">
                        @error('name')<span class="text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label>الفئة (اختياري)</label>
                        <input type="text" name="category" class="form-control"
                               placeholder="مثال: تنظيف، حشوات، تجميل..."
                               value="{{ old('category') }}">
                        @error('category')<span class="text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>المدة الافتراضية (بالدقائق)</label>
                                <input type="number" name="default_duration_minutes" class="form-control"
                                       value="{{ old('default_duration_minutes', 30) }}"
                                       min="10" max="480">
                                @error('default_duration_minutes')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label>السعر (اختياري - للعرض فقط)</label>
                                <input type="number" step="0.01" name="default_price"
                                       class="form-control"
                                       value="{{ old('default_price') }}">
                                @error('default_price')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>وصف الخدمة (اختياري)</label>
                        <textarea name="description" class="form-control" rows="3"
                                  placeholder="وصف مختصر لما تقدمه هذه الخدمة">{{ old('description') }}</textarea>
                        @error('description')<span class="text-danger">{{ $message }}</span>@enderror
                    </div>

                    <button type="submit" class="btn btn-success">
                        <i class="fa fa-check-circle"></i> إضافة الخدمة
                    </button>
                </form>

            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('serviceCreateForm');
    form.addEventListener('submit', function (e) {
        e.preventDefault();

        Swal.fire({
            title: 'تأكيد الإضافة',
            text: 'هل تود إضافة هذه الخدمة؟',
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
