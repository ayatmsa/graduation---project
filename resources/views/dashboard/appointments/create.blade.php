@extends('layouts.dashboard_app')
@section('title','إضافة موعد جديد')

@section('content')
<div class="container-fluid">
    <div class="pull-right">
        <a class="btn btn-primary" href="{{ route('appointments.index') }}">الرجوع</a>
    </div>
</div>

<br><br>

<div class="row small-spacing">
    <div class="col-lg-10 col-xs-12">
        <div class="box-content card white">
            <h3 class="box-title">موعد جديد</h3>
            <div class="card-content">

                <form id="appointmentCreateForm" method="POST" action="{{ route('appointments.store') }}">
                    @csrf

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>الطبيب <span class="text-danger">*</span></label>
                                <select name="doctor_id" class="form-control">
                                    <option value="">-- اختر الطبيب --</option>
                                    @foreach($doctors as $doc)
                                        <option value="{{ $doc->id }}" {{ old('doctor_id') == $doc->id ? 'selected' : '' }}>
                                            {{ $doc->full_name }}
                                            @if($doc->user?->email)
                                                ({{ $doc->user->email }})
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                                @error('doctor_id')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label>المريض <span class="text-danger">*</span></label>
                                <select name="patient_id" class="form-control">
                                    <option value="">-- اختر المريض --</option>
                                    @foreach($patients as $pat)
                                        <option value="{{ $pat->id }}" {{ old('patient_id') == $pat->id ? 'selected' : '' }}>
                                            {{ $pat->full_name }} @if($pat->phone) - {{ $pat->phone }} @endif
                                        </option>
                                    @endforeach
                                </select>
                                @error('patient_id')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>تاريخ الموعد <span class="text-danger">*</span></label>
                                <input type="date"
                                       name="date"
                                       class="form-control"
                                       value="{{ old('date') }}">
                                @error('date')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label>وقت الموعد <span class="text-danger">*</span></label>
                                <input type="time"
                                       name="time"
                                       class="form-control"
                                       value="{{ old('time') }}">
                                @error('time')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label>المدة (بالدقائق)</label>
                                <input type="number"
                                       name="duration_minutes"
                                       class="form-control"
                                       value="{{ old('duration_minutes', 30) }}"
                                       min="10" max="480">
                                @error('duration_minutes')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        {{-- حالة الموعد (اختياري) --}}
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>حالة الموعد</label>
                                <select name="status" class="form-control">
                                    <option value="">-- افتراضي: قيد الانتظار --</option>
                                    <option value="pending"   {{ old('status') === 'pending'   ? 'selected' : '' }}>قيد الانتظار</option>
                                    <option value="confirmed" {{ old('status') === 'confirmed' ? 'selected' : '' }}>مؤكد</option>
                                    <option value="cancelled" {{ old('status') === 'cancelled' ? 'selected' : '' }}>ملغى</option>
                                    <option value="completed" {{ old('status') === 'completed' ? 'selected' : '' }}>مكتمل</option>
                                </select>
                                @error('status')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>ملاحظات (اختياري)</label>
                        <textarea name="notes"
                                  class="form-control"
                                  rows="3"
                                  placeholder="أي تفاصيل إضافية عن الموعد (نوع الإجراء، سبب الزيارة...)">{{ old('notes') }}</textarea>
                        @error('notes')<span class="text-danger">{{ $message }}</span>@enderror
                    </div>

                    <button type="submit" class="btn btn-success">
                        <i class="fa fa-check-circle"></i> إضافة الموعد
                    </button>

                </form>

            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('appointmentCreateForm');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        Swal.fire({
            title: 'تأكيد الإضافة',
            text: 'هل تود إضافة هذا الموعد؟',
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
