{{-- resources/views/dashboard/visits/index.blade.php --}}
@extends('layouts.dashboard_app')
@section('title','الزيارات')

@section('content')
<style>
  .stat-wrap{display:flex;flex-wrap:wrap;gap:10px;margin-bottom:12px}
  .stat{background:#fff;border:1px solid #e9ecef;border-radius:10px;padding:10px 12px;min-width:170px}
  .stat .k{font-weight:800;color:#334155}
  .action-group{display:flex;flex-wrap:wrap;gap:6px;justify-content:center}
  .action-btn{min-width:80px;padding:5px 10px;font-size:13px;font-weight:600;border-radius:6px}
  table th,table td{text-align:center;vertical-align:middle!important}
  .box{background:#fff;border:1px solid #e9ecef;border-radius:10px;padding:10px 12px}
  .box h4{margin:0 0 10px 0}
</style>

<div class="box-content">
  <h3><i class="fa fa-notes-medical"></i> @yield('title')</h3>

  {{-- الإحصائيات العليا السريعة --}}
  <div class="stat-wrap">
    <div class="stat"><div class="k">مفتوحة اليوم</div><div>{{ $stats['open_today'] ?? 0 }}</div></div>
    <div class="stat"><div class="k">مقفلة اليوم</div><div>{{ $stats['closed_today'] ?? 0 }}</div></div>
    <div class="stat"><div class="k">ملغاة اليوم</div><div>{{ $stats['cancelled_today'] ?? 0 }}</div></div>

    <div class="stat"><div class="k">إجمالي اليوم</div><div>{{ $stats['total_today'] ?? 0 }}</div></div>
    <div class="stat"><div class="k">هذا الأسبوع</div><div>{{ $stats['total_week'] ?? 0 }}</div></div>
    <div class="stat"><div class="k">هذا الشهر</div><div>{{ $stats['total_month'] ?? 0 }}</div></div>

    <div class="stat"><div class="k">متوسط مدة اليوم (د)</div><div>{{ $avgDurationToday ?? 0 }}</div></div>
    <div class="stat"><div class="k">وسيط المدة اليوم (د)</div><div>{{ $medianDurationToday ?? 0 }}</div></div>
  </div>

  {{-- توزيع الحالات + الأولويات --}}
  <div class="stat-wrap" style="margin-top:-4px">
    <div class="stat">
      <div class="k">توزيع الحالات (الكل)</div>
      <div>مفتوحة: {{ $statusDistribution['open'] ?? 0 }}</div>
      <div>مقفلة: {{ $statusDistribution['closed'] ?? 0 }}</div>
      <div>ملغاة: {{ $statusDistribution['cancelled'] ?? 0 }}</div>
    </div>
    <div class="stat">
      <div class="k">توزيع الحالات (اليوم)</div>
      <div>مفتوحة: {{ $statusDistributionToday['open'] ?? 0 }}</div>
      <div>مقفلة: {{ $statusDistributionToday['closed'] ?? 0 }}</div>
      <div>ملغاة: {{ $statusDistributionToday['cancelled'] ?? 0 }}</div>
    </div>
    <div class="stat">
      <div class="k">مفتوحة حسب الأولوية الآن</div>
      <div>عاجلة: {{ $openByPriority['high'] ?? 0 }}</div>
      <div>متوسطة: {{ $openByPriority['medium'] ?? 0 }}</div>
      <div>منخفضة: {{ $openByPriority['low'] ?? 0 }}</div>
    </div>
  </div>

  {{-- ترند آخر 7 أيام --}}
  <div class="box" style="margin:10px 0 14px">
    <h4><i class="fa fa-line-chart"></i> ترند آخر 7 أيام</h4>
    <canvas id="visitsTrend7" height="120"></canvas>
  </div>

  {{-- حسب الطبيب/الخدمة (اليوم) --}}
  <div class="row" style="margin-bottom:10px">
    <div class="col-md-6">
      <div class="box">
        <h4>اليوم حسب الطبيب</h4>
        <div class="table-responsive">
          <table class="table table-bordered table-striped m-0">
            <thead><tr><th>الطبيب</th><th>عدد الزيارات</th></tr></thead>
            <tbody>
            @forelse($perDoctorToday ?? [] as $row)
              <tr><td>{{ $row['doctor_name'] }}</td><td>{{ $row['count'] }}</td></tr>
            @empty
              <tr><td colspan="2" class="text-center text-muted">لا زيارات</td></tr>
            @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-md-6">
      <div class="box">
        <h4>اليوم حسب الخدمة</h4>
        <div class="table-responsive">
          <table class="table table-bordered table-striped m-0">
            <thead><tr><th>الخدمة</th><th>عدد الزيارات</th></tr></thead>
            <tbody>
            @forelse($perServiceToday ?? [] as $row)
              <tr><td>{{ $row['service_name'] }}</td><td>{{ $row['count'] }}</td></tr>
            @empty
              <tr><td colspan="2" class="text-center text-muted">لا زيارات</td></tr>
            @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  {{-- شريط علوي: إنشاء Walk-in + فلاتر --}}
  <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:10px">
    @can('visit-create')
    <form method="POST" action="{{ route('visits.walkin') }}" class="form-inline" style="display:flex;gap:6px;flex-wrap:wrap">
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
      @if($docId) <input type="hidden" name="doctor_id" value="{{ $docId }}"> @endif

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
        <option value="1" selected>سجل طبي تلقائي</option>
        <option value="0">بدون سجل</option>
      </select>

      <button class="btn btn-primary btn-sm"><i class="fa fa-bolt"></i> بدء زيارة</button>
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
        <span class="input-group-btn"><button class="btn btn-default"><i class="fa fa-search"></i></button></span>
      </div>

      <label class="checkbox-inline" style="margin-inline-start:8px">
        <input type="checkbox" name="trashed" value="1" onchange="this.form.submit()" {{ request('trashed')?'checked':'' }}>
        عرض المؤرشفة (Soft Deleted)
      </label>

      @if(request()->hasAny(['q','status','trashed']))
        <a href="{{ route('visits.index') }}" class="btn btn-link text-danger">مسح</a>
      @endif
    </form>
  </div>

  {{-- الجدول الرئيسي --}}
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
          <th>إجراءات</th>
        </tr>
      </thead>
      <tbody>
      @forelse($visits as $i=>$v)
        <tr @if(method_exists($v,'trashed') && $v->trashed()) style="opacity:.65" @endif>
          <td>{{ $visits->firstItem()+$i }}</td>
          <td>{{ $v->patient->full_name ?? '—' }}</td>
          <td>{{ $v->doctor->full_name ?? '—' }}</td>
          <td>{{ $v->visit_type }}</td>
          <td>{{ $v->priority }}</td>
          <td>
            @if($v->status==='open') <span class="badge bg-success">مفتوحة</span>
            @elseif($v->status==='closed') <span class="badge bg-secondary">مقفلة</span>
            @else <span class="badge bg-danger">ملغاة</span>
            @endif
          </td>
          <td>{{ optional($v->started_at)->format('Y-m-d H:i') }}</td>
          <td>{{ optional($v->ended_at)->format('Y-m-d H:i') }}</td>
          <td>
            <div class="action-group">
              <a href="{{ route('visits.show',$v->id) }}" class="btn btn-info btn-sm action-btn">عرض</a>

              @if(! (method_exists($v,'trashed') && $v->trashed()))
                @can('visit-close')
                  @if($v->status==='open')
                    {{-- إقفال --}}
                    <form action="{{ route('visits.close',$v->id) }}" method="POST" class="d-inline js__close_form">
                      @csrf
                      <button type="button" class="btn btn-warning btn-sm action-btn js__close_btn">إقفال</button>
                    </form>
                    {{-- إلغاء (SweetAlert بدون مودال) --}}
                    <button type="button" class="btn btn-danger btn-sm action-btn js__cancel" data-id="{{ $v->id }}">إلغاء</button>
                  @elseif(in_array($v->status,['closed','cancelled']))
                    {{-- إعادة فتح (SweetAlert بدون مودال) --}}
                    <button type="button" class="btn btn-success btn-sm action-btn js__reopen" data-id="{{ $v->id }}">إعادة فتح</button>
                  @endif
                @endcan

                {{-- أرشفة --}}
                <form action="{{ route('visits.destroy',$v->id) }}" method="POST" class="d-inline js__archive">
                  @csrf @method('DELETE')
                  <button class="btn btn-outline-secondary btn-sm action-btn">أرشفة</button>
                </form>
              @else
                {{-- استرجاع / حذف نهائي --}}
                <form action="{{ route('visits.restore',$v->id) }}" method="POST" class="d-inline js__restore">@csrf
                  <button class="btn btn-success btn-sm action-btn">استرجاع</button>
                </form>
                <form action="{{ route('visits.force',$v->id) }}" method="POST" class="d-inline js__force">
                  @csrf @method('DELETE')
                  <button class="btn btn-danger btn-sm action-btn">حذف نهائي</button>
                </form>
              @endif
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="9" class="text-center text-muted">لا توجد زيارات</td></tr>
      @endforelse
      </tbody>
    </table>
    {!! $visits->withQueryString()->links() !!}
  </div>
</div>
@endsection

@push('scripts')
{{-- Chart.js للترند --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(function(){
  // ترند 7 أيام
  var el = document.getElementById('visitsTrend7');
  if (el){
    var labels = @json($trendLabels ?? []);
    var counts = @json($trendCounts ?? []);
    new Chart(el, {
      type: 'line',
      data: { labels: labels, datasets: [{ label: 'زيارات/يوم (آخر 7 أيام)', data: counts, tension: .25, fill: false }] },
      options: { responsive:true, plugins:{legend:{display:true}}, scales:{y:{beginAtZero:true, precision:0}} }
    });
  }

  // ============ SweetAlert Actions ============

  // إقفال
  document.querySelectorAll('.js__close_btn').forEach(function(btn){
    btn.addEventListener('click', function(){
      var form = btn.closest('form');
      Swal.fire({
        title: "تأكيد الإقفال",
        text: "هل تريد إقفال هذه الزيارة؟",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "نعم",
        cancelButtonText: "لا"
      }).then(function(res){ if(res.isConfirmed){ form.submit(); } });
    });
  });

  // إلغاء (سبب اختياري)
  document.querySelectorAll('.js__cancel').forEach(function(btn){
    btn.addEventListener('click', function(){
      Swal.fire({
        title: "إلغاء الزيارة",
        input: "text",
        inputLabel: "سبب الإلغاء (اختياري)",
        inputPlaceholder: "اكتبي السبب...",
        showCancelButton: true,
        confirmButtonText: "إلغاء",
        cancelButtonText: "رجوع",
        icon: "warning"
      }).then(function(result){
        if(result.isConfirmed){
          var reason = (result.value || '').toString();
          var f = document.createElement('form');
          f.method = 'POST';
          f.action = "{{ route('visits.cancel', ':id') }}".replace(':id', btn.dataset.id);
          f.innerHTML = `@csrf <input type="hidden" name="reason" value="${reason.replace(/"/g,'&quot;')}">`;
          document.body.appendChild(f);
          f.submit();
        }
      });
    });
  });

  // إعادة فتح (سبب اختياري)
  document.querySelectorAll('.js__reopen').forEach(function(btn){
    btn.addEventListener('click', function(){
      Swal.fire({
        title: "إعادة فتح الزيارة",
        input: "text",
        inputLabel: "سبب إعادة الفتح (اختياري)",
        inputPlaceholder: "سبب إعادة الفتح...",
        showCancelButton: true,
        confirmButtonText: "فتح",
        cancelButtonText: "رجوع",
        icon: "question"
      }).then(function(result){
        if(result.isConfirmed){
          var reason = (result.value || '').toString();
          var f = document.createElement('form');
          f.method = 'POST';
          f.action = "{{ route('visits.reopen', ':id') }}".replace(':id', btn.dataset.id);
          f.innerHTML = `@csrf <input type="hidden" name="reason" value="${reason.replace(/"/g,'&quot;')}">`;
          document.body.appendChild(f);
          f.submit();
        }
      });
    });
  });

  // أرشفة
  document.querySelectorAll('.js__archive').forEach(function(form){
    form.addEventListener('submit', function(e){
      e.preventDefault();
      var self = this;
      Swal.fire({
        title: "تأكيد الأرشفة",
        text: "ستُنقل الزيارة للأرشيف (Soft Delete).",
        icon: "question",
        showCancelButton: true,
        confirmButtonText: "تأكيد",
        cancelButtonText: "إلغاء"
      }).then(function(res){ if(res.isConfirmed){ self.submit(); } });
    });
  });

  // استرجاع
  document.querySelectorAll('.js__restore').forEach(function(form){
    form.addEventListener('submit', function(e){
      e.preventDefault();
      var self = this;
      Swal.fire({
        title: "استرجاع الزيارة؟",
        icon: "info",
        showCancelButton: true,
        confirmButtonText: "استرجاع",
        cancelButtonText: "إلغاء"
      }).then(function(res){ if(res.isConfirmed){ self.submit(); } });
    });
  });

  // حذف نهائي
  document.querySelectorAll('.js__force').forEach(function(form){
    form.addEventListener('submit', function(e){
      e.preventDefault();
      var self = this;
      Swal.fire({
        title: "حذف نهائي؟",
        text: "لا يمكن التراجع عن هذا الإجراء.",
        icon: "error",
        showCancelButton: true,
        confirmButtonText: "حذف",
        cancelButtonText: "إلغاء"
      }).then(function(res){ if(res.isConfirmed){ self.submit(); } });
    });
  });

})();
</script>
@endpush
