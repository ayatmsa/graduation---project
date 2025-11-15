@extends('layouts.dashboard_app')
@section('title','تعديل موعد')

@section('content')
@php
    $dateVal = $appointment->scheduled_at?->format('Y-m-d');
    $timeVal = $appointment->scheduled_at?->format('H:i');
@endphp

<div class="container-fluid">
    <div class="pull-right">
        <a class="btn btn-primary"
           href="{{ route('appointments.manageByPatient', ['q' => $appointment->patient?->phone ?? $appointment->patient?->full_name]) }}">
            الرجوع لإدارة مواعيد المريض
        </a>
    </div>
</div>

<br><br>

<div class="row small-spacing">
    <div class="col-lg-10 col-xs-12">

        {{-- بيانات المريض --}}
        <div class="box-content card white">
            <h3 class="box-title"><i class="fa fa-user"></i> بيانات المريض</h3>
            <div class="card-content">
                <div class="row">
                    <div class="col-md-6">
                        <div class="row">
                            <div class="col-xs-4"><strong>الاسم:</strong></div>
                            <div class="col-xs-8">{{ $appointment->patient?->full_name ?? '-' }}</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="row">
                            <div class="col-xs-5"><strong>الهاتف:</strong></div>
                            <div class="col-xs-7">{{ $appointment->patient?->phone ?? '-' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- تعديل الموعد --}}
        <div class="box-content card white">
            <h3 class="box-title"><i class="fa fa-edit"></i> تعديل بيانات الموعد</h3>
            <div class="card-content">

                <form id="appointmentEditForm"
                      method="POST"
                      action="{{ route('appointments.update', encrypt($appointment->id)) }}">
                    @csrf
                    @method('PUT')

                    <div class="row">
                        {{-- الطبيب --}}
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>الطبيب <span class="text-danger">*</span></label>
                                <select name="doctor_id" class="form-control">
                                    <option value="">-- اختر الطبيب --</option>
                                    @foreach($doctors as $doc)
                                        <option value="{{ $doc->id }}"
                                            {{ old('doctor_id', $appointment->doctor_id) == $doc->id ? 'selected' : '' }}>
                                            {{ $doc->full_name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('doctor_id')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        {{-- الخدمة --}}
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>الخدمة / العلاج</label>
                                <select name="service_id" class="form-control">
                                    <option value="">-- اختر الخدمة (اختياري) --</option>
                                    @foreach($services as $service)
                                        <option value="{{ $service->id }}"
                                            {{ old('service_id', $appointment->service_id) == $service->id ? 'selected' : '' }}>
                                            {{ $service->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('service_id')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        {{-- التاريخ --}}
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>تاريخ الموعد <span class="text-danger">*</span></label>
                                <input type="date"
                                       name="date"
                                       class="form-control"
                                       value="{{ old('date', $dateVal) }}">
                                @error('date')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        {{-- الوقت --}}
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>وقت الموعد <span class="text-danger">*</span></label>
                                <input type="time"
                                       name="time"
                                       class="form-control"
                                       value="{{ old('time', $timeVal) }}">
                                @error('time')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        {{-- المدة --}}
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>المدة (بالدقائق)</label>
                                <input type="number"
                                       name="duration_minutes"
                                       class="form-control"
                                       value="{{ old('duration_minutes', $appointment->duration_minutes) }}"
                                       min="10" max="480">
                                @error('duration_minutes')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        {{-- الحالة --}}
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>حالة الموعد <span class="text-danger">*</span></label>
                                <select name="status" class="form-control">
                                    <option value="scheduled" {{ old('status', $appointment->status) === 'scheduled' ? 'selected' : '' }}>محجوز</option>
                                    <option value="completed" {{ old('status', $appointment->status) === 'completed' ? 'selected' : '' }}>مكتمل</option>
                                    <option value="no_show"   {{ old('status', $appointment->status) === 'no_show'   ? 'selected' : '' }}>لم يحضر</option>
                                    <option value="cancelled" {{ old('status', $appointment->status) === 'cancelled' ? 'selected' : '' }}>ملغى</option>
                                </select>
                                @error('status')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        {{-- سبب الإلغاء --}}
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>سبب الإلغاء (لو الحالة ملغى)</label>
                                <input type="text"
                                       name="cancel_reason"
                                       class="form-control"
                                       value="{{ old('cancel_reason', $appointment->cancel_reason) }}"
                                       placeholder="سبب إلغاء الموعد">
                                @error('cancel_reason')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    {{-- ملاحظات --}}
                    <div class="form-group">
                        <label>ملاحظات</label>
                        <textarea name="notes"
                                  class="form-control"
                                  rows="3"
                                  placeholder="تفاصيل إضافية عن الحالة أو الزيارة">{{ old('notes', $appointment->notes) }}</textarea>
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
    const form = document.getElementById('appointmentEditForm');

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        Swal.fire({
            title: 'تأكيد التعديل',
            text: 'هل تريد حفظ التعديلات على هذا الموعد؟',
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
