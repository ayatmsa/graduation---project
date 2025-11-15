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
                            {{-- الطبيب --}}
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

                            {{-- الخدمة --}}
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>الخدمة / العلاج</label>
                                    <select name="service_id" class="form-control">
                                        <option value="">-- اختر الخدمة (اختياري) --</option>
                                        @foreach($services as $service)
                                            <option value="{{ $service->id }}"
                                                {{ old('service_id') == $service->id ? 'selected' : '' }}>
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
                                    <input type="date" name="date" class="form-control" value="{{ old('date') }}">
                                    @error('date')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>

                            {{-- الوقت --}}
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>وقت الموعد <span class="text-danger">*</span></label>
                                    <input type="time" name="time" class="form-control" value="{{ old('time') }}">
                                    @error('time')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            {{-- المدة --}}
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

                        {{-- جدول مواعيد الطبيب في هذا اليوم --}}
                        <div class="form-group">
                            <label class="text-primary">مواعيد الطبيب في هذا اليوم</label>
                            <div id="doctor-day-schedule-empty" class="text-muted">
                                اختر الطبيب والتاريخ لعرض مواعيده.
                            </div>
                            <div id="doctor-day-schedule-box" style="display:none; margin-top:10px;">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>المريض</th>
                                                <th>من</th>
                                                <th>إلى</th>
                                                <th>الحالة</th>
                                            </tr>
                                        </thead>
                                        <tbody id="doctor-day-schedule-body"></tbody>
                                    </table>
                                </div>
                            </div>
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

    const addForm        = document.getElementById('appointmentAddForm');
    const doctorSel      = addForm ? addForm.querySelector('select[name="doctor_id"]') : null;
    const dateInput      = addForm ? addForm.querySelector('input[name="date"]') : null;
    const timeInput      = addForm ? addForm.querySelector('input[name="time"]') : null;
    const durationInput  = addForm ? addForm.querySelector('input[name="duration_minutes"]') : null;

    const scheduleBox    = document.getElementById('doctor-day-schedule-box');
    const scheduleBody   = document.getElementById('doctor-day-schedule-body');
    const scheduleEmpty  = document.getElementById('doctor-day-schedule-empty');

    const doctorScheduleUrl = "{{ route('appointments.doctorSchedule') }}";

    function timeToMinutes(t) {
        if (!t) return null;
        const parts = t.split(':');
        return parseInt(parts[0],10)*60 + parseInt(parts[1],10);
    }

    async function loadDoctorDaySchedule() {
        if (!doctorSel || !dateInput) return;

        const doctorId = doctorSel.value;
        const dateVal  = dateInput.value;

        if (!doctorId || !dateVal) {
            scheduleBox.style.display   = 'none';
            scheduleEmpty.style.display = 'block';
            scheduleEmpty.textContent   = 'اختر الطبيب والتاريخ لعرض مواعيده.';
            return;
        }

        try {
            const url  = doctorScheduleUrl + '?doctor_id=' + doctorId + '&date=' + dateVal;
            const resp = await fetch(url);
            const data = await resp.json();

            scheduleBody.innerHTML = '';

            if (!data.success || !data.appointments.length) {
                scheduleBox.style.display   = 'none';
                scheduleEmpty.style.display = 'block';
                scheduleEmpty.textContent   = 'لا توجد مواعيد مسجّلة لهذا الطبيب في هذا اليوم.';
                return;
            }

            data.appointments.forEach((a, idx) => {
                let statusText = a.status;
                if (a.status === 'scheduled') statusText = 'محجوز';
                else if (a.status === 'completed') statusText = 'مكتمل';
                else if (a.status === 'no_show')   statusText = 'لم يحضر';
                else if (a.status === 'cancelled') statusText = 'ملغى';

                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${idx + 1}</td>
                    <td>${a.patient}</td>
                    <td>${a.start_time}</td>
                    <td>${a.end_time}</td>
                    <td>${statusText}</td>
                `;
                scheduleBody.appendChild(tr);
            });

            scheduleEmpty.style.display = 'none';
            scheduleBox.style.display   = 'block';

        } catch (e) {
            console.error(e);
            scheduleBox.style.display   = 'none';
            scheduleEmpty.style.display = 'block';
            scheduleEmpty.textContent   = 'تعذّر تحميل جدول مواعيد الطبيب.';
        }
    }

    async function hasConflict() {
        if (!doctorSel || !dateInput || !timeInput) return false;

        const doctorId = doctorSel.value;
        const dateVal  = dateInput.value;
        const timeVal  = timeInput.value;
        const duration = durationInput && durationInput.value ? parseInt(durationInput.value, 10) : 30;

        if (!doctorId || !dateVal || !timeVal) return false;

        try {
            const url  = doctorScheduleUrl + '?doctor_id=' + doctorId + '&date=' + dateVal;
            const resp = await fetch(url);
            const data = await resp.json();

            if (!data.success) return false;

            const newStartMin = timeToMinutes(timeVal);
            const newEndMin   = newStartMin + duration;

            for (const a of data.appointments) {
                const existStart = timeToMinutes(a.start_time);
                const existEnd   = timeToMinutes(a.end_time);

                if (existStart < newEndMin && existEnd > newStartMin) {
                    return true;
                }
            }

            return false;

        } catch (e) {
            console.error(e);
            return false; // نخليه false والباك إند أساساً يدير تشيك ثاني
        }
    }

    if (doctorSel && dateInput) {
        doctorSel.addEventListener('change', loadDoctorDaySchedule);
        dateInput.addEventListener('change', loadDoctorDaySchedule);
    }

    if (doctorSel && dateInput && doctorSel.value && dateInput.value) {
        loadDoctorDaySchedule();
    }

    if (addForm) {
        addForm.addEventListener('submit', async function (e) {
            e.preventDefault();

            const conflict = await hasConflict();
            if (conflict) {
                Swal.fire({
                    title: 'لا يمكن حجز الموعد',
                    text: 'هناك موعد آخر لنفس الطبيب في وقت متداخل. الرجاء اختيار وقت آخر.',
                    icon: 'error',
                    confirmButtonText: 'حسناً',
                    confirmButtonColor: '#d33',
                });
                return;
            }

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
            const id = btn.dataset.id;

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
