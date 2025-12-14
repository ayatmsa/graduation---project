@extends('layouts.dashboard_app')
@section('title','الزيارات')

@section('content')
<style>
    .action-group{display:flex;flex-wrap:wrap;gap:6px;justify-content:center}
    .action-btn{min-width:80px;padding:5px 10px;font-size:13px;font-weight:600;border-radius:6px}
    table th,table td{text-align:center;vertical-align:middle!important}
</style>

<div class="row small-spacing">
    <div class="col-xs-12">
        <div class="box-content">
            <h3><i class="fa fa-hospital-o"></i> @yield('title')</h3>
            <br>

            {{-- شريط علوي --}}
            <div style="display:flex;gap:10px;flex-wrap:wrap">

                {{-- زيارة طارئة / Walk-in --}}
                @can('visit-create')
                <form method="POST" action="{{ route('visits.walkin') }}" class="form-inline" style="display:flex;gap:6px;flex-wrap:wrap;">
                    @csrf

                    <select name="patient_id" class="form-control input-sm" required>
                        <option value="">المريض</option>
                        @foreach(\App\Models\Patient::orderBy('full_name')->get(['id','full_name']) as $p)
                            <option value="{{ $p->id }}">{{ $p->full_name }}</option>
                        @endforeach
                    </select>

                    @php
                        $auth  = auth()->user();
                        $docId = $auth?->doctor?->id ?? \App\Models\Doctor::where('user_id',$auth->id)->value('id');
                    @endphp

                    <select name="doctor_id" class="form-control input-sm" {{ $docId ? 'disabled' : '' }} required>
                        <option value="">الطبيب</option>
                        @foreach(\App\Models\Doctor::where('active',1)->orderBy('full_name')->get(['id','full_name']) as $d)
                            <option value="{{ $d->id }}" @selected($docId==$d->id)>{{ $d->full_name }}</option>
                        @endforeach
                    </select>
                    @if($docId)
                        <input type="hidden" name="doctor_id" value="{{ $docId }}">
                    @endif

                    <select name="visit_type" class="form-control input-sm" required>
                        <option value="normal">عادية</option>
                        <option value="followup">متابعة</option>
                        <option value="emergency">طارئة</option>
                    </select>

                    <select name="priority" class="form-control input-sm" required>
                        <option value="low">منخفضة</option>
                        <option value="medium" selected>متوسطة</option>
                        <option value="high">عاجلة</option>
                    </select>

                    <input name="notes" class="form-control input-sm" placeholder="ملاحظة (اختياري)">

                    <select name="auto_create_record" class="form-control input-sm" required>
                        <option value="1">سجل طبي تلقائي</option>
                        <option value="0">بدون سجل</option>
                    </select>

                    <button class="btn btn-primary btn-sm">
                        <i class="fa fa-bolt"></i> بدء زيارة جديدة
                    </button>
                </form>
                @endcan

                {{-- فلاتر --}}
                <form method="GET" class="form-inline" style="margin-inline-start:auto;display:flex;gap:6px;">
                    <select name="status" class="form-control input-sm" onchange="this.form.submit()">
                        <option value="">كل الحالات</option>
                        <option value="open"      @selected(request('status')==='open')>مفتوحة</option>
                        <option value="closed"    @selected(request('status')==='closed')>مقفلة</option>
                        <option value="cancelled" @selected(request('status')==='cancelled')>ملغاة</option>
                    </select>

                    <div class="input-group input-group-sm">
                        <input name="q" class="form-control" placeholder="بحث باسم المريض" value="{{ request('q') }}">
                        <span class="input-group-btn">
                            <button class="btn btn-default"><i class="fa fa-search"></i></button>
                        </span>
                    </div>

                    @if(request()->hasAny(['q','status']))
                        <a href="{{ route('visits.index') }}" class="btn btn-link text-danger">مسح</a>
                    @endif
                </form>
            </div>

            <br>

            {{-- جدول الزيارات --}}
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th>#</th>
                            <th>المريض</th>
                            <th>الطبيب</th>
                            <th>نوع</th>
                            <th>الأولوية</th>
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
                            <td>{{ $v->patient->full_name }}</td>
                            <td>{{ $v->doctor->full_name }}</td>
                            <td>{{ $v->visit_type }}</td>
                            <td>{{ $v->priority }}</td>
                            <td>
                                @if($v->status==='open')
                                    <span class="badge bg-success">مفتوحة</span>
                                @elseif($v->status==='closed')
                                    <span class="badge bg-secondary">مقفلة</span>
                                @else
                                    <span class="badge bg-danger">ملغاة</span>
                                @endif
                            </td>
                            <td>{{ optional($v->started_at)->format('Y-m-d H:i') }}</td>
                            <td>{{ optional($v->ended_at)->format('Y-m-d H:i') }}</td>
                            <td>
                                <div class="action-group">
                                    {{-- عرض --}}
                                    <a href="{{ route('visits.show', $v->id) }}" class="btn btn-info btn-sm action-btn">عرض</a>

                                    {{-- مخطط الأسنان (إصلاح كسر السطر داخل href) --}}
                                    <a href="{{ route('patients.dentalChart', encrypt($v->patient_id)) }}?visit_id={{ $v->id }}"
                                       class="btn btn-primary btn-sm action-btn">🦷 مخطط</a>

                                    {{-- إقفال سريع --}}
                                    @can('visit-close')
                                        @if($v->status==='open')
                                        <form action="{{ route('visits.close',$v->id) }}" method="POST" class="close-form">
                                            @csrf
                                            <button type="button" class="btn btn-warning btn-sm close-btn">إقفال</button>
                                        </form>
                                        @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-muted text-center">لا توجد زيارات</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>

                {!! $visits->withQueryString()->links() !!}
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
  // تأكيد إقفال الزيارة بـ SweetAlert
  document.addEventListener('DOMContentLoaded', function(){
    document.querySelectorAll('.close-btn').forEach(function(btn){
      btn.addEventListener('click', function(){
        Swal.fire({
          title: "تأكيد الإقفال",
          text: "هل تريد إقفال هذه الزيارة؟",
          icon: "warning",
          showCancelButton: true,
          confirmButtonText: "نعم",
          cancelButtonText: "لا"
        }).then(function(res){
          if(res.isConfirmed){ btn.closest('form').submit(); }
        });
      });
    });
  });
</script>
@endpush
