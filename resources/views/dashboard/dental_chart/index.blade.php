@extends('layouts.dashboard_app')
@section('title', 'مخطط الأسنان - ' . $patient->full_name)

@php
  $user      = auth()->user();
  $isDoctor  = $user?->hasRole('doctor');
  $canCreate = $user?->can('medical-record-create');
  $canDelete = $user?->can('medical-record-delete');

  $visitId   = $visitId ?? (request()->integer('visit_id') ?: null);

  function toothTypeForPos($pos){
    if(in_array($pos,[1,2,15,16])) return 'incisor';
    if(in_array($pos,[3,14]))      return 'canine';
    if(in_array($pos,[4,5,12,13])) return 'premolar';
    return 'molar';
  }
@endphp

@push('head')
<script>
  window.dentalChartSvg = function (fetchUrl, storeUrl, canCreate=false, canDelete=false, isDoctor=false, visitId=null){
    return {
      fetchUrl, storeUrl, canCreate, canDelete, isDoctor, visitId,

      teeth:{}, show:false, currentTooth:null,
      form:{ service_id:'', tooth_surface:'', status:'planned', notes:'', doctor_id:'' },

      colors:{
        clear:'#E5E7EB',
        done:'#10B981',
        planned:'#3B82F6',
        in_progress:'#F59E0B',
        needs_treatment:'#EF4444',
        cancelled:'#9CA3AF'
      },

      tip:{ show:false, x:0, y:0, tooth:null, last:null },

      statusLabel(s){
        return ({
          done:'منجز/نظيف 🟢',
          planned:'حشوة/خطة 🔵',
          in_progress:'قيد العلاج 🟡',
          needs_treatment:'يحتاج علاج 🔴',
          cancelled:'ملغي ⚪'
        })[s] || 'لا إجراء';
      },

      async init(){
        await this.load();
        this.paint();
      },

      async onVisitChange(v){
        this.visitId = v ? parseInt(v) : null;

        const url = new URL(window.location.href);
        if(this.visitId) url.searchParams.set('visit_id', this.visitId);
        else url.searchParams.delete('visit_id');
        window.history.replaceState({}, '', url.toString());

        await this.load();
        this.paint();
      },

      async load(){
        try{
          const url = this.visitId ? `${this.fetchUrl}?visit_id=${this.visitId}` : this.fetchUrl;
          const res = await fetch(url, { headers:{'Accept':'application/json'} });
          const data = await res.json();
          if(data.success){ this.teeth = data.teeth || {}; }
        }catch(e){ console.error(e); }
      },

      paint(){
        for(let i=1;i<=32;i++){
          const g = document.getElementById('tooth-'+i);
          if(!g) continue;
          const t = this.teeth[i] || {status:'clear', history:[]};
          const c = this.colors[t.status] || this.colors.clear;
          g.style.setProperty('--tooth-color', c);
        }
      },

      showTipFor(n){
        this.tip.tooth = n;
        const t = this.teeth[n] || { status:'clear', history:[] };
        const last = (Array.isArray(t.history) && t.history.length) ? t.history[0] : null;

        this.tip.last = last ? {
          status: last.status || t.status || 'clear',
          service: last.service || '-',
          created_at: last.created_at || '-',
        } : {
          status: t.status || 'clear',
          service: '-',
          created_at: '-',
        };

        this.tip.show = true;
      },

      moveTip(evt){
        const pad=14;
        const w=320, h=140;
        let x = evt.clientX + pad;
        let y = evt.clientY + pad;

        if(x + w > window.innerWidth) x = evt.clientX - w - pad;
        if(y + h > window.innerHeight) y = evt.clientY - h - pad;

        this.tip.x = x;
        this.tip.y = y;
      },

      hideTip(){ this.tip.show = false; },

      openTooth(n, surface=null){
        this.currentTooth = n;
        this.show = true;
        this.form = { service_id:'', tooth_surface: surface || '', status:'planned', notes:'', doctor_id:'' };
      },

      async saveProcedure(){
        if(!this.canCreate){ alert('لا تملك صلاحية إضافة إجراء.'); return; }
        if(!this.isDoctor && !this.form.doctor_id){ alert('الرجاء اختيار الطبيب.'); return; }

        const fd = new FormData();
        fd.append('tooth_number', this.currentTooth);
        if(this.form.tooth_surface) fd.append('tooth_surface', this.form.tooth_surface);
        if(this.form.service_id)   fd.append('service_id', this.form.service_id);
        fd.append('status', this.form.status);
        if(this.form.notes)        fd.append('notes', this.form.notes);
        if(!this.isDoctor)         fd.append('doctor_id', this.form.doctor_id);
        if(this.visitId)           fd.append('visit_id', this.visitId);

        try{
          const res = await fetch(this.storeUrl, {
            method:'POST',
            headers:{ 'X-CSRF-TOKEN':'{{ csrf_token() }}' },
            body: fd
          });

          const data = await res.json();
          if(data.success){
            await this.load();
            this.paint();
            this.show = false;
          }else{
            alert(data.message || 'فشل الحفظ');
          }
        }catch(e){
          console.error(e);
          alert('تعذّر الاتصال بالخادم');
        }
      },

      async removeProcedure(id){
        if(!this.canDelete){ alert('لا تملك صلاحية حذف إجراء.'); return; }
        if(!confirm('متأكدة من حذف هذا الإجراء؟')) return;

        try{
          const res = await fetch('{{ url('/api/dental-procedures') }}/' + id, {
            method:'DELETE',
            headers:{ 'X-CSRF-TOKEN':'{{ csrf_token() }}' }
          });

          const data = await res.json();
          if(data.success){
            await this.load();
            this.paint();
          }else{
            alert('فشل الحذف');
          }
        }catch(e){
          console.error(e);
          alert('تعذّر الاتصال بالخادم');
        }
      }
    }
  }
</script>
@endpush

@section('content')
<style>
  .dental-legend{display:flex;flex-wrap:wrap;gap:10px;margin:10px 0}
  .legend-item{display:inline-flex;align-items:center;gap:6px;font-size:12px}
  .legend-color{width:14px;height:14px;border-radius:4px;border:1px solid #e5e7eb}

  .odo-panel{background:#fff;border:1px solid #eef2f7;border-radius:14px;padding:18px}
  .odo-title{font-weight:700;color:#334155;margin-bottom:10px}
  .odo-sub{margin:0 0 8px 0;font-size:13px;color:#475569;font-weight:700}

  /* ✅ قللنا padding باش ما يعطيش فراغ */
  .odo-section{
    position:relative;
    padding:6px 0;      /* كان 14px 10px */
    border-radius:12px;
    overflow:hidden;
    background:#fff
  }
  .odo-section + .odo-section{margin-top:10px}

  /* ✅✅✅ لصق كامل: gap = 0 */
  .odo-grid{
    display:grid;
    grid-template-columns: repeat(8, 44px) 6px repeat(8, 44px);
    column-gap:0 !important;
    row-gap:0 !important;
    gap:0 !important;
    justify-content:center;
    align-items:end;
    position:relative;
    z-index:2;
  }
  .odo-grid.lower{align-items:start}

  .midline-col{
    grid-column:9;
    height:82px;
    border-left:1px dashed #cbd5e1;
    justify-self:center;
    align-self:end;
    margin:0 !important;
    padding:0 !important;
  }
  .odo-grid.lower .midline-col{align-self:start}

  .tooth-cell{
    width:44px;
    margin:0 !important;
    padding:0 !important;
    display:flex;
    flex-direction:column;
    align-items:center;
    gap:1px; /* رقم السن فقط */
  }
  .tooth-num{
    font-size:11px;
    line-height:11px;
    margin:0 !important;
    padding:0 !important;
    color:#64748b
  }
  .tooth-svg{
    width:44px;
    height:82px;
    display:block;
    margin:0 !important;
    padding:0 !important;
  }

  .tooth{cursor:pointer}
  .tooth-outline{fill:#fff;stroke:#cbd5e1;stroke-width:1.8;vector-effect:non-scaling-stroke}
  .tooth-fill{fill:var(--tooth-color,#E5E7EB)}
  .tooth:hover .tooth-fill{filter:drop-shadow(0 3px 10px rgba(0,0,0,.12))}

  .surface{fill:transparent;cursor:pointer}
  .surface:hover{fill:rgba(2,6,23,.06)}

  .jaw-abs{position:absolute;inset:0;z-index:1;pointer-events:none;display:flex;align-items:center;justify-content:center}
  .jaw-abs svg{width:100%;max-width:1200px;height:160px;display:block}

  .tooth-tip{
    position:fixed;z-index:1000;pointer-events:none;
    background:#0f172a;color:#fff;border-radius:10px;
    padding:10px 12px;box-shadow:0 12px 24px rgba(0,0,0,.25);
    max-width:320px;font-size:12px;line-height:1.35
  }
  .tooth-tip .dot{display:inline-block;width:10px;height:10px;border-radius:50%;margin-inline-end:6px;vertical-align:middle}

  .modal-mask{position:fixed;inset:0;background:rgba(0,0,0,.45);display:flex;align-items:center;justify-content:center;padding:16px;z-index:999}
  .modal-card{background:#fff;border-radius:12px;box-shadow:0 10px 25px rgba(0,0,0,.15);width:100%;max-width:720px;padding:16px}
  .modal-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:8px}
  .modal-close{background:none;border:none;font-size:22px;line-height:1;cursor:pointer;color:#64748b}
  .history-box{border:1px solid #eee;border-radius:10px;max-height:240px;overflow:auto;padding:10px}
  .history-item{font-size:12px;border-bottom:1px dashed #eee;padding:8px 0}
  .history-item:last-child{border-bottom:none}
</style>

<div
  x-data='dentalChartSvg(
            "{{ route('api.patients.dentalChart', encrypt($patient->id)) }}",
            "{{ route('api.patients.dentalProcedures.store', encrypt($patient->id)) }}",
            {{ $canCreate ? 'true' : 'false' }},
            {{ $canDelete ? 'true' : 'false' }},
            {{ $isDoctor  ? 'true' : 'false' }},
            {{ $visitId !== null ? $visitId : 'null' }}
          )'
  x-init="init()"
  class="container-fluid"
>

  <div class="d-flex align-items-center justify-content-between mb-3" style="gap:10px;flex-wrap:wrap;">
    <h3 class="m-0">🦷 مخطط الأسنان — {{ $patient->full_name }}</h3>

    <div class="d-flex align-items-center" style="gap:10px;flex-wrap:wrap;">
      @if(($visits ?? collect())->count())
        <select class="form-control" style="min-width:220px" @change="onVisitChange($event.target.value)">
          <option value="" {{ $visitId ? '' : 'selected' }}>كل الزيارات</option>
          @foreach($visits as $v)
            <option value="{{ $v->id }}" {{ (string)$visitId === (string)$v->id ? 'selected' : '' }}>
              زيارة #{{ $v->id }} — {{ optional($v->created_at)->format('Y-m-d') }}
            </option>
          @endforeach
        </select>
      @else
        <span class="badge badge-warning">لا توجد زيارات لهذا المريض</span>
      @endif

      @if($visitId)
        <span class="badge badge-info">#زيارة: {{ $visitId }}</span>
      @endif

      <a href="{{ route('patients.show', encrypt($patient->id)) }}" class="btn btn-secondary">رجوع لملف المريض</a>
    </div>
  </div>

  <div class="dental-legend">
    <span class="legend-item"><span class="legend-color" style="background:#10B981"></span> منجز/نظيف</span>
    <span class="legend-item"><span class="legend-color" style="background:#3B82F6"></span> حشوة/خطة</span>
    <span class="legend-item"><span class="legend-color" style="background:#F59E0B"></span> قيد العلاج</span>
    <span class="legend-item"><span class="legend-color" style="background:#EF4444"></span> يحتاج علاج</span>
    <span class="legend-item"><span class="legend-color" style="background:#9CA3AF"></span> ملغي</span>
  </div>

  <div class="odo-panel">
    <div class="odo-title">Odontogram + فك (مساوي + تلوين صحيح)</div>

    {{-- SVG symbols --}}
    <svg width="0" height="0" style="position:absolute">
      <defs>
        <symbol id="sym-incisor" viewBox="0 0 60 92">
          <path class="tooth-outline" d="M30 4 C20 4 14 10 14 20 C14 32 19 40 19 54 C19 70 23 88 28 88 C30 88 29 72 30 64 C31 72 30 88 32 88 C37 88 41 70 41 54 C41 40 46 32 46 20 C46 10 40 4 30 4 Z"/>
          <path class="tooth-fill" d="M30 7 C22 7 17 12 17 20 C17 31 21 39 21 53 C21 68 24 85 28 85 C29 85 29 72 30 63 C31 72 31 85 32 85 C36 85 39 68 39 53 C39 39 43 31 43 20 C43 12 38 7 30 7 Z"/>
        </symbol>

        <symbol id="sym-canine" viewBox="0 0 60 92">
          <path class="tooth-outline" d="M30 4 C21 4 14 10 14 21 C14 33 20 41 20 52 C20 70 24 88 30 88 C36 88 40 70 40 52 C40 41 46 33 46 21 C46 10 39 4 30 4 Z"/>
          <path class="tooth-fill" d="M30 7 C23 7 17 12 17 21 C17 32 22 40 22 51 C22 68 25 85 30 85 C35 85 38 68 38 51 C38 40 43 32 43 21 C43 12 37 7 30 7 Z"/>
        </symbol>

        <symbol id="sym-premolar" viewBox="0 0 60 92">
          <path class="tooth-outline" d="M30 4 C19 4 12 11 12 22 C12 36 18 46 18 56 C18 74 22 88 28 88 C30 88 29 74 30 66 C31 74 30 88 32 88 C38 88 42 74 42 56 C42 46 48 36 48 22 C48 11 41 4 30 4 Z"/>
          <path class="tooth-fill" d="M30 7 C21 7 15 13 15 22 C15 35 20 44 20 55 C20 72 23 85 28 85 C29 85 29 74 30 65 C31 74 31 85 32 85 C37 85 40 72 40 55 C40 44 45 35 45 22 C45 13 39 7 30 7 Z"/>
        </symbol>

        <symbol id="sym-molar" viewBox="0 0 60 92">
          <path class="tooth-outline" d="M30 4 C17 4 9 12 9 24 C9 40 16 50 16 60 C16 76 20 88 26 88 C29 88 28 74 30 67 C32 74 31 88 34 88 C40 88 44 76 44 60 C44 50 51 40 51 24 C51 12 43 4 30 4 Z"/>
          <path class="tooth-fill" d="M30 7 C19 7 12 14 12 24 C12 39 18 49 18 59 C18 74 22 85 26 85 C28 85 28 73 30 66 C32 73 32 85 34 85 C38 85 42 74 42 59 C42 49 48 39 48 24 C48 14 41 7 30 7 Z"/>
        </symbol>
      </defs>
    </svg>

    {{-- UPPER --}}
    <div class="odo-sub">الفك العلوي</div>
    <div class="odo-section">
      <div class="jaw-abs">
        <svg viewBox="0 0 1200 180">
          <path d="M70,120 C200,20 400,15 600,30 C800,15 1000,20 1130,120
                   C1010,160 860,168 600,165 C340,168 190,160 70,120 Z"
                fill="#f8fafc" stroke="#cbd5e1" stroke-width="3"/>
          <path d="M120,118 C240,40 420,35 600,48 C780,35 960,40 1080,118"
                fill="none" stroke="#e2e8f0" stroke-width="3"/>
          <path d="M140,112 C260,55 430,50 600,62 C770,50 940,55 1060,112"
                fill="none" stroke="#fecdd3" stroke-width="6" stroke-linecap="round" opacity=".9"/>
        </svg>
      </div>

      <div class="odo-grid">
        <div class="midline-col" aria-hidden="true"></div>

        @for($n=1; $n<=16; $n++)
          @php
            $type = toothTypeForPos($n);
            $sym  = "#sym-$type";
            $col  = ($n<=8) ? $n : ($n+1);
          @endphp

          <div class="tooth-cell" style="grid-column: {{ $col }};">
            <svg class="tooth-svg" viewBox="0 0 60 92">
              <g id="tooth-{{ $n }}" class="tooth"
                 @mouseenter="showTipFor({{ $n }})" @mousemove="moveTip($event)" @mouseleave="hideTip()">
                <use href="{{ $sym }}"></use>

                <path class="surface" @click.stop="openTooth({{ $n }}, 'O')" d="M22 26 L38 26 L36 42 L24 42 Z"/>
                <path class="surface" @click.stop="openTooth({{ $n }}, 'M')" d="M14 22 L22 26 L24 42 L16 40 Z"/>
                <path class="surface" @click.stop="openTooth({{ $n }}, 'D')" d="M38 26 L46 22 L44 40 L36 42 Z"/>
                <path class="surface" @click.stop="openTooth({{ $n }}, 'B')" d="M16 40 L24 42 L23 62 L15 58 Z"/>
                <path class="surface" @click.stop="openTooth({{ $n }}, 'L')" d="M36 42 L44 40 L45 58 L37 62 Z"/>

                <rect x="8" y="2" width="44" height="86" fill="transparent" @click="openTooth({{ $n }})"></rect>
              </g>
            </svg>
            <div class="tooth-num">{{ $n }}</div>
          </div>
        @endfor
      </div>
    </div>

    {{-- LOWER --}}
    <div class="odo-sub" style="margin-top:10px;">الفك السفلي</div>
    <div class="odo-section">
      <div class="jaw-abs">
        <svg viewBox="0 0 1200 180">
          <path d="M70,60 C200,160 400,165 600,150 C800,165 1000,160 1130,60
                   C1010,20 860,12 600,15 C340,12 190,20 70,60 Z"
                fill="#f8fafc" stroke="#cbd5e1" stroke-width="3"/>
          <path d="M120,62 C240,140 420,145 600,132 C780,145 960,140 1080,62"
                fill="none" stroke="#e2e8f0" stroke-width="3"/>
          <path d="M140,68 C260,125 430,130 600,118 C770,130 940,125 1060,68"
                fill="none" stroke="#fecdd3" stroke-width="6" stroke-linecap="round" opacity=".9"/>
        </svg>
      </div>

      <div class="odo-grid lower">
        <div class="midline-col" aria-hidden="true"></div>

        @for($n=17; $n<=32; $n++)
          @php
            $idx  = $n-16;
            $type = toothTypeForPos($idx);
            $sym  = "#sym-$type";
            $col  = ($idx<=8) ? $idx : ($idx+1);
          @endphp

          <div class="tooth-cell" style="grid-column: {{ $col }};">
            <div class="tooth-num">{{ $n }}</div>
            <svg class="tooth-svg" viewBox="0 0 60 92">
              {{-- ✅ قلب X فقط (يمين/يسار) بدون قلب Y --}}
              <g id="tooth-{{ $n }}" class="tooth"
                 @mouseenter="showTipFor({{ $n }})" @mousemove="moveTip($event)" @mouseleave="hideTip()"
                 transform="translate(60,0) scale(-1,1)">
                <use href="{{ $sym }}"></use>

                <path class="surface" @click.stop="openTooth({{ $n }}, 'O')" d="M22 26 L38 26 L36 42 L24 42 Z"/>
                <path class="surface" @click.stop="openTooth({{ $n }}, 'M')" d="M14 22 L22 26 L24 42 L16 40 Z"/>
                <path class="surface" @click.stop="openTooth({{ $n }}, 'D')" d="M38 26 L46 22 L44 40 L36 42 Z"/>
                <path class="surface" @click.stop="openTooth({{ $n }}, 'B')" d="M16 40 L24 42 L23 62 L15 58 Z"/>
                <path class="surface" @click.stop="openTooth({{ $n }}, 'L')" d="M36 42 L44 40 L45 58 L37 62 Z"/>

                <rect x="8" y="2" width="44" height="86" fill="transparent" @click="openTooth({{ $n }})"></rect>
              </g>
            </svg>
          </div>
        @endfor
      </div>
    </div>
  </div>

  {{-- Tooltip --}}
  <template x-if="tip.show">
    <div class="tooth-tip" :style="`left:${tip.x}px; top:${tip.y}px`">
      <div style="margin-bottom:6px"><b>السن #<span x-text="tip.tooth"></span></b></div>
      <template x-if="tip.last">
        <div>
          <div style="margin-bottom:6px">
            <span class="dot" :style="`background:${colors[tip.last.status]||'#999'}`"></span>
            <b x-text="statusLabel(tip.last.status)"></b>
          </div>
          <div><small><b>آخر خدمة:</b> <span x-text="tip.last.service"></span></small></div>
          <div><small class="text-muted" x-text="tip.last.created_at"></small></div>
        </div>
      </template>
    </div>
  </template>

  {{-- Modal --}}
  <div x-show="show" class="modal-mask" style="display:none">
    <div class="modal-card">
      <div class="modal-head">
        <h5 class="m-0">
          تفاصيل السن: <span x-text="currentTooth"></span>
          <template x-if="form.tooth_surface">
            <small class="text-muted">— سطح: <b x-text="form.tooth_surface"></b></small>
          </template>
        </h5>
        <button class="modal-close" @click="show=false">&times;</button>
      </div>

      @cannot('medical-record-create')
        <div class="alert alert-info py-2" style="font-size:12px">
          🔒 عرض تاريخ الإجراءات فقط — لا تملك صلاحية إضافة إجراء جديد.
        </div>
      @endcannot

      <template x-if="teeth[currentTooth]">
        <div class="mb-3">
          <p class="mb-2">الحالة الحالية: <b x-text="statusLabel(teeth[currentTooth].status)"></b></p>

          <div class="history-box">
            <template x-if="teeth[currentTooth].history.length === 0">
              <p class="text-muted m-0" style="font-size:12px">لا يوجد تاريخ للإجراءات.</p>
            </template>

            <template x-for="item in teeth[currentTooth].history" :key="item.id">
              <div class="history-item d-flex justify-content-between align-items-start">
                <div>
                  <div><b>الخدمة:</b> <span x-text="item.service || '-'"></span></div>
                  <div><b>السطح:</b> <span x-text="item.surface || '-'"></span></div>
                  <div><b>الحالة:</b> <span x-text="statusLabel(item.status)"></span></div>
                  <div><b>ملاحظة:</b> <span x-text="item.notes || '-'"></span></div>
                  <div class="text-muted" x-text="item.created_at"></div>
                </div>

                @can('medical-record-delete')
                  <button class="btn btn-link text-danger p-0 mt-1" style="font-size:12px"
                          @click="removeProcedure(item.id)">حذف</button>
                @endcan
              </div>
            </template>
          </div>
        </div>
      </template>

      @can('medical-record-create')
      <form @submit.prevent="saveProcedure">
        <div class="row g-2">
          @unless($isDoctor)
          <div class="col-md-6">
            <label class="form-label" style="font-size:12px">الطبيب</label>
            <select x-model="form.doctor_id" class="form-control form-control-sm" required>
              <option value="">— اختر الطبيب —</option>
              @foreach(($doctors ?? []) as $doc)
                <option value="{{ $doc->id }}">{{ $doc->full_name }}</option>
              @endforeach
            </select>
          </div>
          @endunless

          <div class="col-md-6">
            <label class="form-label" style="font-size:12px">الخدمة</label>
            <select x-model="form.service_id" class="form-control form-control-sm">
              <option value="">— اختر —</option>
              @foreach($services as $svc)
                <option value="{{ $svc->id }}">{{ $svc->name }}</option>
              @endforeach
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label" style="font-size:12px">السطح (اختياري)</label>
            <input x-model="form.tooth_surface" class="form-control form-control-sm" placeholder="M / D / O / B / L">
          </div>
        </div>

        <div class="row g-2 mt-1">
          <div class="col-md-6">
            <label class="form-label" style="font-size:12px">الحالة</label>
            <select x-model="form.status" class="form-control form-control-sm" required>
              <option value="planned">حشوة/خطة 🔵</option>
              <option value="in_progress">قيد العلاج 🟡</option>
              <option value="done">منجز/نظيف 🟢</option>
              <option value="needs_treatment">يحتاج علاج 🔴</option>
              <option value="cancelled">ملغي ⚪</option>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label" style="font-size:12px">ملاحظات</label>
            <textarea x-model="form.notes" class="form-control form-control-sm" rows="1"></textarea>
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-3">
          <button type="button" class="btn btn-secondary" @click="show=false">إغلاق</button>
          <button type="submit" class="btn btn-primary">حفظ</button>
        </div>
      </form>
      @endcan

    </div>
  </div>

</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/alpinejs" defer></script>
@endpush
