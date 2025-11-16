@extends('layouts.dashboard_app')
@section('title','جدول دوام الطبيب')

@section('content')
<style>
    .action-group {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        justify-content: center;
    }
    .action-btn {
        min-width: 70px;
        padding: 4px 8px;
        font-size: 12px;
        border-radius: 6px;
    }
</style>

<div class="container-fluid">
    <div class="pull-right">
        <a class="btn btn-primary" href="{{ route('doctors.index') }}">الرجوع لقائمة الأطباء</a>
    </div>
</div>

<br><br>

<div class="row small-spacing">
    <div class="col-lg-10 col-xs-12">

        {{-- معلومات الطبيب --}}
        <div class="box-content card white">
            <h3 class="box-title">
                <i class="fa fa-user-md"></i>
                جدول الدوام للطبيب: {{ $doctor->full_name }}
            </h3>
            <div class="card-content">
                <p>
                    التخصص:
                    {{ $doctor->specialty?->name ?? '-' }}
                </p>
                <p>
                    الهاتف:
                    {{ $doctor->phone ?? '-' }}
                </p>
            </div>
        </div>

        {{-- أوقات الدوام الأسبوعية --}}
        <div class="box-content card white">
            <h3 class="box-title"><i class="fa fa-clock-o"></i> أوقات الدوام الأسبوعية</h3>
            <div class="card-content">

                {{-- إضافة وقت دوام جديد --}}
                <form id="addWorkingHourForm" method="POST" action="{{ route('doctors.schedule.store', encrypt($doctor->id)) }}">
                    @csrf
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>اليوم</label>
                                <select name="weekday" class="form-control">
                                    <option value="">-- اختر اليوم --</option>
                                    @foreach($weekdays as $key => $label)
                                        <option value="{{ $key }}" {{ old('weekday') == $key ? 'selected' : '' }}>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('weekday')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="form-group">
                                <label>من الساعة</label>
                                <input type="time" name="start_time" class="form-control" value="{{ old('start_time') }}">
                                @error('start_time')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="form-group">
                                <label>إلى الساعة</label>
                                <input type="time" name="end_time" class="form-control" value="{{ old('end_time') }}">
                                @error('end_time')<span class="text-danger">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        <div class="col-md-3" style="margin-top:24px;">
                            <button type="submit" class="btn btn-success">
                                <i class="fa fa-plus"></i> إضافة
                            </button>
                        </div>
                    </div>
                </form>

                <hr>

                {{-- جدول الأوقات الحالية --}}
                @if($workingHours->isEmpty())
                    <p class="text-muted">لا توجد أوقات دوام محدّدة لهذا الطبيب.</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead class="bg-primary text-white">
                                <tr>
                                    <th>اليوم</th>
                                    <th>من الساعة</th>
                                    <th>إلى الساعة</th>
                                    <th>مفعل؟</th>
                                    <th>إجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach($workingHours as $hour)
                                <tr>
                                    <td>{{ $hour->weekday_name }}</td>
                                    <td>{{ $hour->start_time }}</td>
                                    <td>{{ $hour->end_time }}</td>
                                    <td>
                                        @if($hour->active)
                                            <span class="notice" style="background: green;color:white">نعم</span>
                                        @else
                                            <span class="notice notice-danger">لا</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="action-group">

                                            {{-- تعديل بسيط لنفس السطر (وقت البداية والنهاية + تفعيل) --}}
                                            <form method="POST" 
                                                  action="{{ route('doctors.schedule.update', [encrypt($doctor->id), encrypt($hour->id)]) }}"
                                                  class="inline-edit-form">
                                                @csrf
                                                @method('PUT')

                                                <div class="row" style="gap:4px;">
                                                    <div class="col-xs-5">
                                                        <input type="time" name="start_time" class="form-control input-sm"
                                                               value="{{ $hour->start_time }}">
                                                    </div>
                                                    <div class="col-xs-5">
                                                        <input type="time" name="end_time" class="form-control input-sm"
                                                               value="{{ $hour->end_time }}">
                                                    </div>
                                                    <div class="col-xs-2">
                                                        <label style="font-size:11px;">
                                                            <input type="checkbox" name="active" value="1"
                                                                   {{ $hour->active ? 'checked' : '' }}>
                                                            مفعل
                                                        </label>
                                                    </div>
                                                </div>

                                                <button type="button" class="btn btn-primary btn-xs action-btn btn-save-hour">
                                                    حفظ
                                                </button>
                                            </form>

                                            {{-- حذف --}}
                                            <form method="POST"
                                                  action="{{ route('doctors.schedule.destroy', [encrypt($doctor->id), encrypt($hour->id)]) }}"
                                                  class="delete-hour-form">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button" class="btn btn-danger btn-xs action-btn btn-delete-hour">
                                                    حذف
                                                </button>
                                            </form>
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

        {{-- أيام الإجازات --}}
        <div class="box-content card white">
            <h3 class="box-title"><i class="fa fa-calendar-times-o"></i> أيام الإجازات</h3>
            <div class="card-content">

                {{-- إضافة إجازة --}}
                <form id="addDayOffForm" method="POST" action="{{ route('doctors.dayoffs.store', encrypt($doctor->id)) }}">
                    @csrf
                    <div class="row">
                        <div class="col-md-4">
                            <label>تاريخ الإجازة</label>
                            <input type="date" name="off_date" class="form-control" value="{{ old('off_date') }}">
                            @error('off_date')<span class="text-danger">{{ $message }}</span>@enderror
                        </div>
                        <div class="col-md-6">
                            <label>السبب (اختياري)</label>
                            <input type="text" name="reason" class="form-control" value="{{ old('reason') }}">
                            @error('reason')<span class="text-danger">{{ $message }}</span>@enderror
                        </div>
                        <div class="col-md-2" style="margin-top:24px;">
                            <button type="submit" class="btn btn-warning">
                                <i class="fa fa-plus"></i> إضافة
                            </button>
                        </div>
                    </div>
                </form>

                <hr>

                @if($dayOffs->isEmpty())
                    <p class="text-muted">لا توجد أيام إجازة مسجّلة لهذا الطبيب.</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead class="bg-primary text-white">
                                <tr>
                                    <th>التاريخ</th>
                                    <th>السبب</th>
                                    <th>إجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach($dayOffs as $off)
                                <tr>
                                    <td>{{ $off->off_date?->format('Y-m-d') }}</td>
                                    <td>{{ $off->reason ?: '-' }}</td>
                                    <td>
                                        <form method="POST"
                                              action="{{ route('doctors.dayoffs.destroy', [encrypt($doctor->id), encrypt($off->id)]) }}"
                                              class="delete-dayoff-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="btn btn-danger btn-xs action-btn btn-delete-dayoff">
                                                حذف
                                            </button>
                                        </form>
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

<script>
document.addEventListener('DOMContentLoaded', function () {

    // إضافة وقت دوام
    const addWorkingHourForm = document.getElementById('addWorkingHourForm');
    if (addWorkingHourForm) {
        addWorkingHourForm.addEventListener('submit', function (e) {
            e.preventDefault();
            Swal.fire({
                title: 'تأكيد الإضافة',
                text: 'هل تريد إضافة هذا الوقت لجدول الدوام؟',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'نعم، إضافة',
                cancelButtonText: 'إلغاء',
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
            }).then(result => {
                if (result.isConfirmed) addWorkingHourForm.submit();
            });
        });
    }

    // حفظ تعديل وقت دوام (inline)
    document.querySelectorAll('.btn-save-hour').forEach(btn => {
        btn.addEventListener('click', e => {
            e.preventDefault();
            const form = btn.closest('.inline-edit-form');
            Swal.fire({
                title: 'تأكيد التعديل',
                text: 'هل تريد حفظ التعديلات على هذا الوقت؟',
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

    // حذف وقت دوام
    document.querySelectorAll('.btn-delete-hour').forEach(btn => {
        btn.addEventListener('click', e => {
            e.preventDefault();
            const form = btn.closest('.delete-hour-form');
            Swal.fire({
                title: 'حذف وقت الدوام',
                text: 'هل أنت متأكد من حذف هذا الوقت من جدول الدوام؟',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'نعم، حذف',
                cancelButtonText: 'إلغاء',
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
            }).then(result => {
                if (result.isConfirmed) form.submit();
            });
        });
    });

    // إضافة إجازة
    const addDayOffForm = document.getElementById('addDayOffForm');
    if (addDayOffForm) {
        addDayOffForm.addEventListener('submit', function (e) {
            e.preventDefault();
            Swal.fire({
                title: 'تأكيد الإضافة',
                text: 'هل تريد إضافة هذا اليوم كإجازة للطبيب؟',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'نعم، إضافة',
                cancelButtonText: 'إلغاء',
                confirmButtonColor: '#f0ad4e',
                cancelButtonColor: '#6c757d',
            }).then(result => {
                if (result.isConfirmed) addDayOffForm.submit();
            });
        });
    }

    // حذف إجازة
    document.querySelectorAll('.btn-delete-dayoff').forEach(btn => {
        btn.addEventListener('click', e => {
            e.preventDefault();
            const form = btn.closest('.delete-dayoff-form');
            Swal.fire({
                title: 'حذف يوم الإجازة',
                text: 'هل أنت متأكد من حذف هذا اليوم من الإجازات؟',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'نعم، حذف',
                cancelButtonText: 'إلغاء',
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
            }).then(result => {
                if (result.isConfirmed) form.submit();
            });
        });
    });

});
</script>
@endsection
