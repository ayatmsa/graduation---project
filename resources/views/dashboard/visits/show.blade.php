@extends('layouts.dashboard_app')

@section('title','زيارة #'.$visit->id)

@section('content')
<div class="container-fluid">
  <div class="d-flex align-items-center justify-content-between mb-3">
    <h3 class="m-0">زيارة #{{ $visit->id }} — 
      @if($visit->status==='open') <span class="badge bg-success">مفتوحة</span>
      @elseif($visit->status==='closed') <span class="badge bg-secondary">مقفلة</span>
      @else <span class="badge bg-danger">ملغاة</span>@endif
    </h3>
    <a href="{{ route('visits.index') }}" class="btn btn-secondary">رجوع</a>
  </div>

  <div class="row g-3">
    <div class="col-md-6">
      <div class="card p-3">
        <h5 class="mb-2">البيانات</h5>
        <ul class="list-unstyled">
          <li><b>المريض:</b> {{ $visit->patient->full_name }}</li>
          <li><b>الطبيب:</b> {{ $visit->doctor->full_name }}</li>
          @if($visit->appointment)
            <li><b>الموعد:</b> {{ $visit->appointment->start_at }}</li>
          @endif
          <li><b>بداية الزيارة:</b> {{ optional($visit->started_at)->format('Y-m-d H:i') }}</li>
          <li><b>نهاية الزيارة:</b> {{ optional($visit->ended_at)->format('Y-m-d H:i') ?? '-' }}</li>
          <li><b>ملاحظات:</b> {{ $visit->notes ?? '-' }}</li>
        </ul>

        @if($visit->status === 'open')
          @can('visit-close')
          <form method="POST" action="{{ route('visits.close', $visit->id) }}" class="mt-2">
            @csrf
            <textarea name="notes" class="form-control" rows="2" placeholder="ملاحظات عند الإقفال (اختياري)"></textarea>
            <button class="btn btn-danger mt-2">إقفال الزيارة</button>
          </form>
          @endcan
        @endif
      </div>
    </div>

    <div class="col-md-6">
      <div class="card p-3">
        <h5 class="mb-2">سجلات طبية داخل الزيارة</h5>
        <ul class="list-group">
          @forelse($visit->medicalRecords as $mr)
            <li class="list-group-item">
              <div><b>النوع:</b> {{ $mr->record_type }}</div>
              <div><b>ملاحظة:</b> {{ $mr->notes ?? '-' }}</div>
              <div class="text-muted">{{ $mr->created_at }}</div>
            </li>
          @empty
            <li class="list-group-item text-muted">لا توجد سجلات بعد</li>
          @endforelse
        </ul>

        {{-- زر فتح مخطط الأسنان مربوط بالزيارة --}}
        <a
          href="{{ route('patients.dentalChart', encrypt($visit->patient_id)) }}?visit_id={{ $visit->id }}"
          class="btn btn-primary mt-3"
        >
          مخطط الأسنان (مرتبط بالزيارة)
        </a>
      </div>
    </div>
  </div>
</div>
@endsection
