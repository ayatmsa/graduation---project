@extends('layouts.dashboard_app')
@section('title','إدارة مواعيد المرضى')

@section('content')
<style>
    .action-group {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        justify-content: center;
    }
    .action-btn {
        min-width: 80px;
        font-size: 13px;
        padding: 5px 10px;
        border-radius: 6px;
    }
</style>

<div class="container-fluid">
    <div class="pull-right">
        <a class="btn btn-primary" href="{{ route('appointments.index') }}">
            <i class="fa fa-list"></i> قائمة المواعيد العامة
        </a>
    </div>
</div>

<br><br>

{{-- البحث عن المريض --}}
<div class="row small-spacing">
    <div class="col-lg-10 col-xs-12">
        <div class="box-content card white">
            <h3 class="box-title"><i class="fa fa-search"></i> بحث عن مريض</h3>
            <div class="card-content">
                <form method="GET" action="{{ route('appointments.manageByPatient') }}">
                    <div class="row">
                        <div class="col-md-9">
                            <div class="form-group">
                                <label>اسم المريض أو رقم الهاتف</label>
                                <input type="text" name="q" class="form-control"
                                       value="{{ $query }}"
                                       placeholder="اكتب اسم المريض أو رقم الهاتف">
                            </div>
                        </div>
                        <div class="col-md-3" style="margin-top:22px;">
                            <button type="submit" class="btn btn-info btn-block">
                                <i class="fa fa-search"></i> بحث
                            </button>
                        </div>
                    </div>
                </form>

                @if($query && !$patient)
                    <div class="alert alert-warning" style="margin-top:15px;">
                        لم يتم العثور على مريض يطابق (<strong>{{ $query }}</strong>).
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

@if($patient)
    {{-- بيانات المريض + إضافة موعد --}}
    <div class="row small-spacing">
        <div class="col-lg-10 col-xs-12">
            <div class="box-content card">
                <h3 class="box-title"><i class="fa fa-user"></i> بيانات المريض</h3>
                <div class="card-content">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="row">
                                <div class="col-xs-4"><strong>الاسم:</strong></div>
                                <div class="col-xs-8">{{ $patient->full_name }}</div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="row">
                                <div class="col-xs-5"><strong>الهاتف:</strong></div>
                                <div class="col-xs-7">{{ $patient->phone ?? '-' }}</div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="row">
                                <div class="col-xs-5"><strong>الحالة:</strong></div>
                                <div class="col-xs-7">
                                    @if($patient->active)
                                        <span class="notice" style="background: green;color:white">مفعل</span>
                                    @else
                                        <span class="notice notice-danger">معطل</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    @can('appointment-create')
                    <hr>
                    <h4 class="text-primary">إضافة موعد جديد لهذا المريض</h4>
                    <form id="appointmentAddForm"
                          method="POST"
                          action="{{ route('appointments.storeForPatient', $patient->id) }}">
                        @csrf
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>الطبيب <span class="text-danger">*</span></label>
                                    <select name="doctor_id" class="form-control">
                                        <option value="">-- اختر الطبيب --</option>
                                        @foreach($doctors as $doc)
                                            <option value="{{ $doc->id }}"
                                                {{ old('doctor_id') == $doc->id ? 'selected' : '' }}>
                                                {{ $doc->full_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('doctor_id')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>الخدمة (اختياري)</label>
                                    <select name="service_id" class="form-control">
                                        <option value="">-- اختر الخدمة --</option>
                                        @foreach($services as $srv)
                                            <option value="{{ $srv->id }}"
                                                {{ old('service_id') == $srv->id ? 'selected' : '' }}>
                                                {{ $srv->name }}
                                                @if($srv->default_price)
                                                    - ({{ number_format($srv->default_price,2) }} د.ل)
                                                @endif
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('service_id')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>

                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>تاريخ الموعد <span class="text-danger">*</span></label>
                                    <input type="date" name="date" class="form-control" value="{{ old('date') }}">
                                    @error('date')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>

                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>وقت الموعد <span class="text-danger">*</span></label>
                                    <input type="time" name="time" class="form-control" value="{{ old('time') }}">
                                    @error('time')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">

                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>المدة (دقيقة)</label>
                                    <input type="number" name="duration_minutes"
                                           class="form-control"
                                           value="{{ old('duration_minutes', 30) }}"
                                           min="10" max="480">
                                    @error('duration_minutes')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>

                        </div>

                        <div class="form-group">
                            <label>ملاحظات (اختياري)</label>
                            <textarea name="notes" class="form-control" rows="2"
                                      placeholder="سبب الزيارة، نوع الحالة، أي تفاصيل إضافية">{{ old('notes') }}</textarea>
                            @error('notes')<span class="text-danger">{{ $message }}</span>@enderror
                        </div>

                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-check-circle"></i> إضافة الموعد
                        </button>
                    </form>
                    @endcan
                </div>
            </div>
        </div>
    </div>

    {{-- مواعيد المريض --}}
    <div class="row small-spacing">
        <div class="col-lg-10 col-xs-12">
            <div class="box-content card white">
                <h3 class="box-title"><i class="fa fa-calendar"></i> مواعيد هذا المريض</h3>
                <div class="card-content">

                    @if($appointments->isEmpty())
                        <p class="text-muted text-center">لا توجد مواعيد مسجّلة لهذا المريض.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead class="bg-primary text-white">
                                    <tr>
                                        <th>#</th>
                                        <th>الطبيب</th>
                                        <th>الخدمة</th>
                                        <th>التاريخ</th>
                                        <th>الوقت</th>
                                        <th>المدة</th>
                                        <th>الحالة</th>
                                        <th>إجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                @foreach($appointments as $index => $appointment)
                                    @php
                                        $statusText = [
                                            'scheduled' => 'محجوز',
                                            'cancelled' => 'ملغى',
                                            'completed' => 'مكتمل',
                                            'no_show'   => 'لم يحضر',
                                        ][$appointment->status] ?? $appointment->status;
                                    @endphp
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>{{ $appointment->doctor?->full_name ?? '-' }}</td>
                                        <td>{{ $appointment->service?->name ?? '-' }}</td>
                                        <td>{{ $appointment->scheduled_at?->format('Y-m-d') }}</td>
                                        <td>{{ $appointment->scheduled_at?->format('H:i') }}</td>
                                        <td>{{ $appointment->duration_minutes }} دقيقة</td>
                                        <td>{{ $statusText }}</td>
                                        <td>
                                            <div class="action-group">
                                                {{-- تعديل --}}
                                                @can('appointment-edit')
                                                    <a href="{{ route('appointments.edit', encrypt($appointment->id)) }}"
                                                        class="btn btn-primary btn-sm action-btn">
                                                        تعديل
                                                    </a>
                                                @endcan

                                                {{-- إلغاء (status = cancelled) --}}
                                                @can('appointment-edit')
                                                    @if($appointment->status !== 'cancelled')
                                                        <form action="{{ route('appointments.cancel', encrypt($appointment->id)) }}"
                                                            method="POST" class="d-inline cancel-form">
                                                            @csrf
                                                            <input type="hidden" name="cancel_reason">
                                                            <button type="button"
                                                                    class="btn btn-warning btn-sm action-btn cancel-btn"
                                                                    data-id="{{ $appointment->id }}">
                                                                إلغاء
                                                            </button>
                                                        </form>
                                                    @endif
                                                @endcan

                                                {{-- حذف نهائي --}}
                                                @can('appointment-delete')
                                                    <form action="{{ route('appointments.destroy', encrypt($appointment->id)) }}"
                                                        method="POST" class="d-inline delete-form">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="button"
                                                                class="btn btn-danger btn-sm action-btn delete-btn"
                                                                data-id="{{ $appointment->id }}">
                                                            حذف نهائي
                                                        </button>
                                                    </form>
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                </div>
            </div>
        </div>
    </div>
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    // تأكيد إضافة الموعد
    const addForm = document.getElementById('appointmentAddForm');
    if (addForm) {
        addForm.addEventListener('submit', function (e) {
            e.preventDefault();
            Swal.fire({
                title: 'تأكيد الحجز',
                text: 'هل تريد حجز هذا الموعد للمريض؟',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'نعم، حجز الموعد',
                cancelButtonText: 'إلغاء',
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
            }).then(result => {
                if (result.isConfirmed) addForm.submit();
            });
        });
    }

    // إلغاء موعد
    document.querySelectorAll('.cancel-btn').forEach(btn => {
        btn.addEventListener('click', e => {
            e.preventDefault();
            const form = btn.closest('.cancel-form');
            const hiddenInput = form.querySelector('input[name="cancel_reason"]');

            Swal.fire({
                title: 'إلغاء الموعد',
                text: `اكتب سبب الإلغاء (اختياري):`,
                input: 'text',
                inputPlaceholder: 'مثال: المريض اعتذر عن الحضور',
                showCancelButton: true,
                confirmButtonText: 'تأكيد الإلغاء',
                cancelButtonText: 'رجوع',
                confirmButtonColor: '#f0ad4e',
                cancelButtonColor: '#6c757d',
            }).then(result => {
                if (result.isConfirmed) {
                    hiddenInput.value = result.value || '';
                    form.submit();
                }
            });
        });
    });

    // حذف نهائي
    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.addEventListener('click', e => {
            e.preventDefault();
            const form = btn.closest('.delete-form');
            const id = btn.dataset.id;

            Swal.fire({
                title: 'حذف الموعد نهائياً',
                text: `هل أنت متأكد من حذف الموعد رقم (${id}) حذفاً نهائياً؟`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'نعم، حذف نهائي',
                cancelButtonText: 'إلغاء',
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                reverseButtons: true
            }).then(result => {
                if (result.isConfirmed) form.submit();
            });
        });
    });
});
</script>
@endsection
