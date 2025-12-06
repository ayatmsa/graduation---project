@extends('layouts.dashboard_app')
@section('title','الزيارات')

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
    .table-responsive {
        display: block;
        width: 100%;
        overflow-x: auto;
        white-space: nowrap;
    }
    table th, table td {
        vertical-align: middle !important;
        text-align: center;
    }
    .filters-wrap {
        display:flex; gap:8px; flex-wrap:wrap; align-items:center;
    }
</style>

<div class="row small-spacing">
    <div class="col-xs-12">
        <div class="box-content">
            <h3><i class="ico fa fa-hospital-o"></i> @yield('title')</h3>
            <br>

            {{-- شريط علوي: إنشاء زيارة طارئة + فلاتر --}}
            <div class="filters-wrap">
                @can('visit-create')
                    <form method="POST" action="{{ route('visits.walkin') }}" class="form-inline" style="display:flex; gap:6px; flex-wrap:wrap;">
                        @csrf

                        <select name="patient_id" class="form-control input-sm" required>
                            <option value="">المريض</option>
                            @foreach(\App\Models\Patient::orderBy('full_name')->get(['id','full_name']) as $p)
                                <option value="{{ $p->id }}">{{ $p->full_name }}</option>
                            @endforeach
                        </select>

                        @php
                            $auth = auth()->user();
                            $prefilledDoctorId = $auth?->doctor_id ?? \App\Models\Doctor::where('user_id',$auth?->id)->value('id');
                        @endphp
                        <select name="doctor_id" class="form-control input-sm" {{ $prefilledDoctorId ? 'disabled' : '' }} required>
                            <option value="">الطبيب</option>
                            @foreach(\App\Models\Doctor::where('active',1)->orderBy('full_name')->get(['id','full_name']) as $d)
                                <option value="{{ $d->id }}" @selected($prefilledDoctorId==$d->id)>{{ $d->full_name }}</option>
                            @endforeach
                        </select>
                        @if($prefilledDoctorId)
                            <input type="hidden" name="doctor_id" value="{{ $prefilledDoctorId }}">
                        @endif

                        <input type="text" name="notes" class="form-control input-sm" placeholder="ملاحظة (اختياري)">
                        <button class="btn btn-primary btn-sm">
                            <i class="fa fa-bolt"></i> زيارة طارئة
                        </button>
                    </form>
                @endcan

                <form method="GET" class="form-inline" style="display:flex; gap:6px; flex-wrap:wrap; margin-inline-start:auto">
                    <select name="status" class="form-control input-sm" onchange="this.form.submit()">
                        <option value="">جميع الحالات</option>
                        <option value="open"      @selected(request('status')==='open')>مفتوحة</option>
                        <option value="closed"    @selected(request('status')==='closed')>مقفلة</option>
                        <option value="cancelled" @selected(request('status')==='cancelled')>ملغاة</option>
                    </select>

                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control" name="q" value="{{ request('q') }}" placeholder="بحث باسم المريض">
                        <span class="input-group-btn">
                            <button class="btn btn-default" type="submit"><i class="fa fa-search"></i></button>
                        </span>
                    </div>

                    @if(request()->hasAny(['status','q']) && (request('status')!==null || request('q')))
                        <a href="{{ route('visits.index') }}" class="btn btn-link btn-sm text-danger">مسح الفلاتر</a>
                    @endif
                </form>
            </div>

            <br>

            {{-- الجدول --}}
            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th>#</th>
                            <th>المريض</th>
                            <th>الطبيب</th>
                            <th>الموعد</th>
                            <th>الحالة</th>
                            <th>البدء</th>
                            <th>النهاية</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($visits as $i => $v)
                            <tr>
                                <td>{{ $visits->firstItem() + $i }}</td>
                                <td>{{ $v->patient->full_name ?? '-' }}</td>
                                <td>{{ $v->doctor->full_name ?? '-' }}</td>
                                <td>
                                    @if(optional($v->appointment)->start_at)
                                        {{ \Carbon\Carbon::parse($v->appointment->start_at)->format('Y-m-d H:i') }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    @if($v->status==='open')
                                        <span class="badge bg-success">مفتوحة</span>
                                    @elseif($v->status==='closed')
                                        <span class="badge bg-secondary">مقفلة</span>
                                    @else
                                        <span class="badge bg-danger">ملغاة</span>
                                    @endif
                                </td>
                                <td>{{ optional($v->started_at)->format('Y-m-d H:i') ?? '-' }}</td>
                                <td>{{ optional($v->ended_at)->format('Y-m-d H:i') ?? '-' }}</td>

                                <td>
                                    <div class="action-group">
                                        <a href="{{ route('visits.show',$v->id) }}"
                                           class="btn btn-info btn-sm action-btn">عرض</a>

                                        <a class="btn btn-sm btn-outline-primary action-btn"
                                           href="{{ route('patients.dentalChart', encrypt($v->patient_id)) }}?visit_id={{ $v->id }}">
                                           🦷 مخطط
                                        </a>

                                        @can('visit-close')
                                            @if($v->status==='open')
                                                <form action="{{ route('visits.close', $v->id) }}" method="POST" class="d-inline close-form">
                                                    @csrf
                                                    <button type="button" class="btn btn-warning btn-sm action-btn close-btn"
                                                        data-id="{{ $v->id }}">
                                                        إقفال
                                                    </button>
                                                </form>
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">لا توجد زيارات حالياً.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                {!! $visits->withQueryString()->links() !!}
            </div>
        </div>
    </div>
</div>

{{-- SweetAlert لإقفال الزيارة --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.close-btn').forEach(btn => {
        btn.addEventListener('click', e => {
            e.preventDefault();
            const form = btn.closest('.close-form');
            Swal.fire({
                title: 'تأكيد الإقفال',
                text: 'هل تريد إقفال هذه الزيارة؟',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'نعم، إقفال',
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
