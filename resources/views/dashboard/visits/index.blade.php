@extends('layouts.dashboard_app')

@section('title','الزيارات')

@section('content')
<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="m-0">قائمة الزيارات</h3>

    @can('visit-create')
    <form method="POST" action="{{ route('visits.walkin') }}" class="d-flex gap-2">
      @csrf
      <select name="patient_id" class="form-control form-control-sm" required>
        <option value="">المريض</option>
        @foreach(\App\Models\Patient::orderBy('full_name')->get(['id','full_name']) as $p)
          <option value="{{ $p->id }}">{{ $p->full_name }}</option>
        @endforeach
      </select>
      <select name="doctor_id" class="form-control form-control-sm" required>
        <option value="">الطبيب</option>
        @foreach(\App\Models\Doctor::where('active',1)->orderBy('full_name')->get(['id','full_name']) as $d)
          <option value="{{ $d->id }}">{{ $d->full_name }}</option>
        @endforeach
      </select>
      <input type="text" name="notes" class="form-control form-control-sm" placeholder="ملاحظة (اختياري)">
      <button class="btn btn-primary btn-sm">زيارة طارئة</button>
    </form>
    @endcan
  </div>

  <form method="GET" class="row g-2 mb-2">
    <div class="col-auto">
      <select name="status" class="form-control form-control-sm" onchange="this.form.submit()">
        <option value="">جميع الحالات</option>
        <option value="open"     @selected(request('status')==='open')>مفتوحة</option>
        <option value="closed"   @selected(request('status')==='closed')>مقفلة</option>
        <option value="cancelled"@selected(request('status')==='cancelled')>ملغاة</option>
      </select>
    </div>
  </form>

  <div class="table-responsive">
    <table class="table table-bordered table-striped align-middle">
      <thead>
        <tr>
          <th>#</th>
          <th>المريض</th>
          <th>الطبيب</th>
          <th>الموعد</th>
          <th>الحالة</th>
          <th>البدء</th>
          <th>النهاية</th>
          <th>إجراء</th>
        </tr>
      </thead>
      <tbody>
        @forelse($visits as $v)
        <tr>
          <td>{{ $v->id }}</td>
          <td>{{ $v->patient->full_name ?? '-' }}</td>
          <td>{{ $v->doctor->full_name ?? '-' }}</td>
          <td>{{ optional($v->appointment)->start_at ?? '-' }}</td>
          <td>
            @if($v->status==='open') <span class="badge bg-success">مفتوحة</span>
            @elseif($v->status==='closed') <span class="badge bg-secondary">مقفلة</span>
            @else <span class="badge bg-danger">ملغاة</span>
            @endif
          </td>
          <td>{{ optional($v->started_at)->format('Y-m-d H:i') }}</td>
          <td>{{ optional($v->ended_at)->format('Y-m-d H:i') ?? '-' }}</td>
          <td>
            <a href="{{ route('visits.show',$v->id) }}" class="btn btn-sm btn-outline-primary">فتح</a>
          </td>
        </tr>
        @empty
        <tr><td colspan="8" class="text-center text-muted">لا توجد زيارات</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  {{ $visits->withQueryString()->links() }}
</div>
@endsection
