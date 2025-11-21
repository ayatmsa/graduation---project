@extends('layouts.dashboard_app')
@section('title','إدارة السجلات الطبية')

@section('content')
<style>
    .action-group {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 6px;
    }
    .action-btn {
        min-width: 80px;
        padding: 5px 10px;
        font-size: 13px;
        font-weight: 600;
        border-radius: 6px;
    }
</style>

@php
    $user = auth()->user();
@endphp

<div class="row small-spacing">
    <div class="col-xs-12">
        <div class="box-content">
            <h3><i class="fa fa-file-medical"></i> @yield('title')</h3>
            <br>

            @can('medical-record-create')
                <a class="btn btn-success" href="{{ route('medical-records.create') }}">
                    <i class="fa fa-plus"></i> إضافة سجل طبي عام
                </a>
            @endcan

            <br><br>

            {{-- 🔍 فورم الفلترة --}}
            <form method="GET" action="{{ route('medical-records.index') }}" class="row" style="margin-bottom:15px;">

                <div class="col-md-3">
                    <label>اسم المريض</label>
                    <input type="text" name="patient_name" class="form-control"
                           value="{{ request('patient_name') }}" placeholder="ابحث باسم المريض">
                </div>

                {{-- فلتر الدكتور يظهر غير لغير الأطباء --}}
                @if( !($user->hasRole('doctor') && $user->doctor) )
                    <div class="col-md-3">
                        <label>الدكتور</label>
                        <select name="doctor_id" class="form-control">
                            <option value="">الكل</option>
                            @foreach($doctors as $doc)
                                <option value="{{ $doc->id }}"
                                    {{ request('doctor_id') == $doc->id ? 'selected' : '' }}>
                                    {{ $doc->full_name ?? $doc->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="col-md-2">
                    <label>نوع السجل</label>
                    <select name="record_type" class="form-control">
                        <option value="">الكل</option>
                        <option value="dental"    {{ request('record_type') == 'dental' ? 'selected' : '' }}>سجل أسنان</option>
                        <option value="consult"   {{ request('record_type') == 'consult' ? 'selected' : '' }}>استشارة</option>
                        <option value="follow_up" {{ request('record_type') == 'follow_up' ? 'selected' : '' }}>متابعة</option>
                        <option value="emergency" {{ request('record_type') == 'emergency' ? 'selected' : '' }}>حالة طارئة</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label>من تاريخ</label>
                    <input type="date" name="date_from" class="form-control"
                           value="{{ request('date_from') }}">
                </div>

                <div class="col-md-2">
                    <label>إلى تاريخ</label>
                    <input type="date" name="date_to" class="form-control"
                           value="{{ request('date_to') }}">
                </div>

                <div class="col-md-12" style="margin-top:10px; text-align:left;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-search"></i> بحث
                    </button>
                    <a href="{{ route('medical-records.index') }}" class="btn btn-default">
                        تصفية
                    </a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th>#</th>
                            <th>المريض</th>
                            <th>الطبيب</th>
                            <th>تاريخ السجل</th>
                            <th>الشكوى</th>
                            <th>التشخيص</th>
                            <th>موعد مرتبط</th>
                            <th>إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($records as $index => $record)
                        <tr>
                            <td>{{ $i + $index + 1 }}</td>
                            <td>{{ $record->patient?->full_name ?? '-' }}</td>
                            <td>{{ $record->doctor?->full_name ?? $record->doctor?->name ?? '-' }}</td>
                            <td>{{ optional($record->created_at)->format('Y-m-d H:i') }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($record->chief_complaint, 30) }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($record->diagnosis, 30) }}</td>
                            <td>
                                @if($record->appointment)
                                    {{ optional($record->appointment->scheduled_at)->format('Y-m-d H:i') }}
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                <div class="action-group">
                                    <a href="{{ route('medical-records.show', encrypt($record->id)) }}"
                                       class="btn btn-info btn-sm action-btn">
                                        عرض
                                    </a>
                                    @can('medical-record-edit')
                                        <a href="{{ route('medical-records.edit', encrypt($record->id)) }}"
                                           class="btn btn-primary btn-sm action-btn">
                                            تعديل
                                        </a>
                                    @endcan
                                    @can('medical-record-delete')
                                        <form action="{{ route('medical-records.destroy', encrypt($record->id)) }}"
                                              method="POST" class="d-inline delete-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button"
                                                    class="btn btn-danger btn-sm action-btn delete-btn"
                                                    data-patient="{{ $record->patient?->full_name ?? 'المريض' }}">
                                                حذف
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted">
                                لا توجد سجلات طبية حالياً.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>

                {!! $records->links() !!}
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.addEventListener('click', e => {
            e.preventDefault();
            const form    = btn.closest('.delete-form');
            const patient = btn.dataset.patient;

            Swal.fire({
                title: 'تأكيد الحذف',
                text: `هل أنت متأكد من حذف السجل الطبي للمريض (${patient})؟`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'نعم، حذف',
                cancelButtonText: 'إلغاء',
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                reverseButtons: true
            }).then(r => { if (r.isConfirmed) form.submit(); });
        });
    });
});
</script>
@endsection
