@extends('layouts.dashboard_app')
@section('title','سجل النشاط (Audit Log)')

@section('content')
<style>
  :root{
    --bdr:#e9ecef;
    --muted:#64748b;
    --bg:#f6f7fb;
    --primary:#0b5db3;
  }
  .page-head{
    display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;
    margin-bottom:12px
  }
  .page-title{
    margin:0;display:flex;align-items:center;gap:10px;font-weight:900;color:#0f172a
  }
  .page-title i{
    width:38px;height:38px;border-radius:12px;display:inline-flex;align-items:center;justify-content:center;
    background:#eaf3ff;color:var(--primary);border:1px solid #d8e7ff
  }

  .card-clean{background:#fff;border:1px solid var(--bdr);border-radius:14px;overflow:hidden}
  .card-head{
    padding:12px 14px;border-bottom:1px solid #eef2f7;
    display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap
  }
  .card-head .muted{color:var(--muted);font-size:12px;font-weight:800}
  .card-body{padding:14px}

  /* Filters */
  .filters{
    display:grid;
    grid-template-columns: 1.4fr 180px 160px 160px 160px auto;
    gap:10px;
    align-items:end;
  }
  .filters .form-group{margin:0}
  .filters label{font-size:12px;font-weight:900;color:#334155;margin-bottom:4px}
  .filters .form-control{border-radius:10px;border:1px solid var(--bdr)}
  .filters .btn{border-radius:10px;font-weight:900}

  @media (max-width: 1200px){
    .filters{grid-template-columns: 1fr 1fr 1fr; }
  }
  @media (max-width: 768px){
    .filters{grid-template-columns: 1fr; }
  }

  /* Table */
  .table-shell{border:1px solid var(--bdr);border-radius:14px;overflow:hidden;background:#fff}
  .table-responsive{overflow-x:auto;white-space:nowrap}
  table th,table td{vertical-align:middle!important;text-align:center}
  thead th{
    background:linear-gradient(0deg,#0b5db3 0%,#0b67c5 100%);
    color:#fff;
  }
  .td-wide{max-width:520px;white-space:normal;text-align:right}
  .td-route{max-width:360px;white-space:normal;text-align:left}
  .td-details{max-width:420px;white-space:normal;text-align:left}

  /* Badges */
  .badge-soft{
    display:inline-flex;align-items:center;gap:6px;
    padding:4px 10px;border-radius:999px;font-weight:900;border:1px solid var(--bdr);
    background:#f8fafc;color:#0f172a;font-size:12px;
  }
  .m-get{background:#ecfeff;border-color:#c7f9ff;color:#0369a1}
  .m-post{background:#eef2ff;border-color:#c7d2fe;color:#4338ca}
  .m-put,.m-patch{background:#fff7ed;border-color:#fed7aa;color:#c2410c}
  .m-del{background:#fee2e2;border-color:#fecaca;color:#b91c1c}

  .tag-trashed{background:#fef2f2;border-color:#fecaca;color:#b91c1c}

  .btn-xs{padding:3px 8px;font-size:12px;border-radius:10px;font-weight:900}
  .btn-ghost{background:#fff;border:1px solid var(--bdr);color:#0b5db3}
  .btn-ghost:hover{background:#f6f9fe;border-color:#d8e7ff}

  .hint{
    margin-top:10px;color:var(--muted);font-size:12px;font-weight:800
  }

  /* Modal fixes (bootstrap old theme) */
  .modal-backdrop{z-index:5000!important}
  .modal{z-index:5010!important}
  pre{
    margin:0;
    direction:ltr;
    text-align:left;
    white-space:pre-wrap;
    word-break:break-word;
    font-size:12px;
    background:#0b1220;
    color:#e2e8f0;
    border-radius:12px;
    padding:12px;
    border:1px solid rgba(255,255,255,.08);
  }
</style>

<div class="container-fluid">

  <div class="page-head">
    <h3 class="page-title">
      <i class="fa fa-shield"></i>
      @yield('title')
    </h3>
    <div class="muted">
      إجمالي المعروض: <b>{{ $logs->total() }}</b>
    </div>
  </div>

  {{-- Filters --}}
  <div class="card-clean" style="margin-bottom:12px">
    <div class="card-head">
      <div style="display:flex;align-items:center;gap:8px">
        <i class="fa fa-filter" style="color:#0b5db3"></i>
        <b>فلترة</b>
      </div>
      <div class="muted">ابحثي بكلمة (إضافة/تعديل/زيارة…) أو جزء من Route</div>
    </div>
    <div class="card-body">
      <form method="GET" class="filters">

        <div class="form-group">
          <label>بحث عام</label>
          <input type="text" name="q" class="form-control input-sm"
                 placeholder="وصف / Route / IP / UserAgent"
                 value="{{ request('q') }}">
        </div>

        <div class="form-group">
          <label>Method</label>
          <select name="methodType" class="form-control input-sm" onchange="this.form.submit()">
            <option value="">الكل</option>
            @foreach(['GET','POST','PUT','PATCH','DELETE'] as $m)
              <option value="{{ $m }}" @selected(request('methodType')===$m)>{{ $m }}</option>
            @endforeach
          </select>
        </div>

        <div class="form-group">
          <label>User ID</label>
          <input type="number" name="userId" class="form-control input-sm" value="{{ request('userId') }}" placeholder="مثال: 1">
        </div>

        <div class="form-group">
          <label>من تاريخ</label>
          <input type="date" name="from" class="form-control input-sm" value="{{ request('from') }}">
        </div>

        <div class="form-group">
          <label>إلى تاريخ</label>
          <input type="date" name="to" class="form-control input-sm" value="{{ request('to') }}">
        </div>

        <div class="form-group" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
          <label style="margin:0;display:flex;gap:8px;align-items:center;font-weight:900">
            <input type="checkbox" name="trashed" value="1" onchange="this.form.submit()" {{ request('trashed')?'checked':'' }}>
            عرض المؤرشفة
          </label>

          <button class="btn btn-primary btn-sm"><i class="fa fa-search"></i> تطبيق</button>

          @if(request()->hasAny(['q','methodType','userId','from','to','trashed']))
            <a href="{{ route('audit_logs.index') }}" class="btn btn-link text-danger" style="font-weight:900">مسح</a>
          @endif
        </div>

      </form>
      <div class="hint">
        تلميح: لو تبي “أكثر وضوح” خليه يسجل description بشكل موحّد (مثال: "Patient: Update #12").
      </div>
    </div>
  </div>

  {{-- Table --}}
  <div class="table-shell">
    <div class="table-responsive">
      <table class="table table-striped table-bordered m-0">
        <thead>
          <tr>
            <th>#</th>
            <th>الوصف</th>
            <th>User</th>
            <th>Method</th>
            <th>Route</th>
            <th>IP</th>
            <th>Locale</th>
            <th>التاريخ</th>
            <th>تفاصيل</th>
          </tr>
        </thead>

        <tbody>
        @forelse($logs as $i => $log)
          @php
            $m = strtoupper($log->methodType ?? '');
            $mClass = match($m){
              'GET' => 'm-get',
              'POST' => 'm-post',
              'PUT','PATCH' => 'm-put',
              'DELETE' => 'm-del',
              default => ''
            };
          @endphp

          <tr @if(method_exists($log,'trashed') && $log->trashed()) style="opacity:.65" @endif>
            <td>{{ $logs->firstItem() + $i }}</td>

            <td class="td-wide">
              <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:center">
                <div>
                  <b>{{ $log->description }}</b>
                  @if($log->referer)
                    <div class="muted">Ref: {{ $log->referer }}</div>
                  @endif
                </div>
                @if(method_exists($log,'trashed') && $log->trashed())
                  <span class="badge-soft tag-trashed"><i class="fa fa-archive"></i> مؤرشف</span>
                @endif
              </div>
            </td>

            <td>
              <span class="badge-soft">{{ $log->userType }}</span>
              <div class="muted">#{{ $log->userId ?? '—' }}</div>
            </td>

            <td>
              <span class="badge-soft {{ $mClass }}">{{ $log->methodType ?? '—' }}</span>
            </td>

            <td class="td-route">
              {{ $log->route ?? '—' }}
            </td>

            <td>{{ $log->ipAddress ?? '—' }}</td>
            <td>{{ $log->locale ?? '—' }}</td>

            <td>{{ optional($log->created_at)->format('Y-m-d H:i') }}</td>

            <td class="td-details">
              <div style="display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-start">
                @if($log->details)
                  <button
                    type="button"
                    class="btn btn-ghost btn-xs js-open-details"
                    data-title="تفاصيل النشاط #{{ $log->id }}"
                    data-content="{{ e($log->details) }}">
                    <i class="fa fa-file-text-o"></i> التفاصيل
                  </button>
                @else
                  <span class="muted">—</span>
                @endif

                @if($log->userAgent)
                  <button
                    type="button"
                    class="btn btn-ghost btn-xs js-open-ua"
                    data-title="User Agent #{{ $log->id }}"
                    data-content="{{ e($log->userAgent) }}">
                    <i class="fa fa-desktop"></i> UA
                  </button>
                @endif
              </div>
            </td>

          </tr>
        @empty
          <tr>
            <td colspan="9" class="text-center text-muted" style="padding:16px">لا توجد سجلات لعرضها.</td>
          </tr>
        @endforelse
        </tbody>
      </table>
    </div>

    <div style="padding:10px 12px;border-top:1px solid var(--bdr)">
      {!! $logs->links() !!}
    </div>
  </div>

</div>

{{-- Modal واحد للعرض --}}
<div class="modal fade" id="infoModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document" style="max-width:820px">
    <div class="modal-content">
      <div class="modal-header" style="border-bottom:1px solid #eef2f7">
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        <h4 class="modal-title" id="infoModalTitle" style="font-weight:900"></h4>
      </div>
      <div class="modal-body">
        <pre id="infoModalBody"></pre>
      </div>
      <div class="modal-footer" style="border-top:1px solid #eef2f7">
        <button type="button" class="btn btn-default" data-dismiss="modal">إغلاق</button>
      </div>
    </div>
  </div>
</div>

@endsection

@push('scripts')
<script>
(function(){
  // خلي المودال دايمًا فوق
  $('#infoModal').appendTo('body');

  function openModal(title, content){
    document.getElementById('infoModalTitle').innerText = title || '';
    document.getElementById('infoModalBody').innerText  = content || '';
    $('#infoModal').modal('show');
  }

  $(document).on('click','.js-open-details', function(){
    openModal($(this).data('title'), $(this).data('content'));
  });

  $(document).on('click','.js-open-ua', function(){
    openModal($(this).data('title'), $(this).data('content'));
  });
})();
</script>
@endpush
