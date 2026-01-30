{{-- Controller لازم يرسل servicesJson --}}
{{-- في Controller: --}}
{{-- $servicesJson = Service::where('active',1)->orderBy('name')
      ->get(['id','name','default_price'])
      ->map(fn($s)=>['id'=>$s->id,'name'=>$s->name,'price'=>(string)$s->default_price])
      ->values();
   return view(..., compact(...,'servicesJson'));
--}}

@extends('layouts.dashboard_app')
@section('title', 'مخطط الأسنان - ' . $patient->full_name)

@php
  $user      = auth()->user();
  $isDoctor  = $user?->hasRole('doctor');
  $canCreate = $user?->can('medical-record-create');
  $canDelete = $user?->can('medical-record-delete');

  $visitId   = $visitId ?? (request()->integer('visit_id') ?: null);

  function toothTypeForPos($pos){
    if(in_array($pos, [1,2,9,10]))  return 'incisor';
    if(in_array($pos, [3,11]))      return 'canine';
    if(in_array($pos, [4,5,12,13])) return 'premolar';
    return 'molar';
  }
@endphp

@push('head')
<script>
  // ✅ نخزن كل الإعدادات هنا، باش ما يتكسرش x-data
  window.__dentalChart = {
    fetchUrl: @js(route('api.patients.dentalChart', encrypt($patient->id))),
    storeUrl: @js(route('api.patients.dentalProcedures.store', encrypt($patient->id))),
    canCreate: {{ $canCreate ? 'true' : 'false' }},
    canDelete: {{ $canDelete ? 'true' : 'false' }},
    isDoctor:  {{ $isDoctor  ? 'true' : 'false' }},
    visitId:   {{ $visitId !== null ? $visitId : 'null' }},
    services:  @js($servicesJson ?? []),
  };

  window.dentalChartSvg = function (fetchUrl, storeUrl, canCreate=false, canDelete=false, isDoctor=false, visitId=null, services=[]){
    return {
      fetchUrl, storeUrl, canCreate, canDelete, isDoctor, visitId, services,

      teeth:{}, show:false, currentTooth:null,

      form:{ service_id:'', tooth_surface:'', status:'planned', notes:'', doctor_id:'' },

      // ✅ UI: سعر الخدمة + أخطاء الفورم
      selectedServicePrice: null,
      errors: [],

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

      toothTypeLabel(n){
        const pos = (n<=16) ? n : (n-16);
        if([1,2,9,10].includes(pos)) return 'قاطع (Incisor)';
        if([3,11].includes(pos))     return 'ناب (Canine)';
        if([4,5,12,13].includes(pos))return 'ضاحك (Premolar)';
        return 'ضرس (Molar)';
      },

      async init(){
        await this.load();
        this.paint();
      },

      // ✅ لما تتغير الخدمة نجيب سعرها
      onServiceChange(){
        const id = parseInt(this.form.service_id || 0);
        if(!id){
          this.selectedServicePrice = null;
          return;
        }
        const s = this.services.find(x => parseInt(x.id) === id);
        this.selectedServicePrice = s ? (s.price ?? null) : null;
      },

      // ✅ Validation داخل المودال (رسالة داخلية)
      validateForm(){
        this.errors = [];

        // الطبيب لو المستخدم مش دكتور
        if(!this.isDoctor && !this.form.doctor_id){
          this.errors.push('الرجاء اختيار الطبيب.');
        }

        // الخدمة مطلوبة (حسب كلامك: ضرورية)
        if(!this.form.service_id){
          this.errors.push('الرجاء اختيار الخدمة.');
        }

        // الحالة مطلوبة
        if(!this.form.status){
          this.errors.push('الرجاء اختيار الحالة.');
        }

        // السن لازم يكون محدد
        if(!this.currentTooth){
          this.errors.push('الرجاء اختيار سن أولاً.');
        }

        return this.errors.length === 0;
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
        const w=320, h=175;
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
        this.errors = [];
        this.selectedServicePrice = null;

        this.form = {
          service_id:'',
          tooth_surface: surface || '',
          status:'planned',
          notes:'',
          doctor_id:''
        };
      },

      async saveProcedure(){
        // ✅ صلاحيات
        if(!this.canCreate){
          this.errors = ['لا تملك صلاحية إضافة إجراء.'];
          return;
        }

        // ✅ Validation داخل المودال
        if(!this.validateForm()){
          return;
        }

        const fd = new FormData();
        fd.append('tooth_number', this.currentTooth);
        if(this.form.tooth_surface) fd.append('tooth_surface', this.form.tooth_surface);
        fd.append('service_id', this.form.service_id);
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
            this.errors = [data.message || 'فشل الحفظ'];
          }
        }catch(e){
          console.error(e);
          this.errors = ['تعذّر الاتصال بالخادم'];
        }
      },

      async removeProcedure(id){
        if(!this.canDelete){
          alert('لا تملك صلاحية حذف إجراء.');
          return;
        }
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
  .page-head{
    background: linear-gradient(135deg,#0ea5e9 0%,#6366f1 60%,#afdbf4 100%);
    border-radius:16px;padding:18px;color:#fff;margin-bottom:14px;
  }
  .page-head .title{font-weight:800;font-size:18px;margin:0}
  .page-head .sub{opacity:.92;font-size:12px;margin:6px 0 0}
  .page-actions{display:flex;gap:10px;flex-wrap:wrap;align-items:center;justify-content:flex-end}
  .chip{
    display:inline-flex;align-items:center;gap:6px;
    background:rgba(255,255,255,.18);
    border:1px solid rgba(255,255,255,.22);
    padding:6px 10px;border-radius:999px;font-size:12px;
    backdrop-filter: blur(6px);
  }

  .cardx{background:#fff;border:1px solid #eef2f7;border-radius:14px;box-shadow:0 8px 18px rgba(15,23,42,.05);}
  .cardx-h{padding:12px 14px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
  .cardx-b{padding:14px}
  .muted{color:#64748b;font-size:12px}

  .legend-pill{display:flex;flex-wrap:wrap;gap:8px}
  .pill{display:inline-flex;align-items:center;gap:8px;border:1px solid #e2e8f0;border-radius:999px;padding:6px 10px;font-size:12px;color:#0f172a;background:#fff;}
  .dot2{width:10px;height:10px;border-radius:999px;display:inline-block}

  .hint{border:1px dashed #e2e8f0;border-radius:12px;padding:12px;background:#f8fafc}
  .hint b{color:#0f172a}
  .hint ul{margin:8px 0 0 0;padding-inline-start:18px}
  .hint li{font-size:12px;color:#334155;margin-bottom:4px}

  .odo-sub{margin:0 0 8px 0;font-size:13px;color:#475569;font-weight:700}
  .odo-section{position:relative;padding:6px 0;border-radius:12px;overflow:hidden;background:#fff}
  .odo-section + .odo-section{margin-top:10px}
  .odo-grid{
    display:grid;
    grid-template-columns: repeat(8, 44px) 6px repeat(8, 44px);
    gap:0 !important; justify-content:center; align-items:end;
    position:relative; z-index:2;
  }
  .odo-grid.lower{align-items:start}
  .midline-col{grid-column:9;height:82px;border-left:1px dashed #cbd5e1;justify-self:center;align-self:end}
  .odo-grid.lower .midline-col{align-self:start}

  .tooth-cell{width:44px;display:flex;flex-direction:column;align-items:center;gap:1px}
  .tooth-num{font-size:11px;line-height:11px;color:#64748b}
  .tooth-svg{width:44px;height:82px;display:block}

  .tooth{cursor:pointer}
  .tooth-outline{fill:#fff;stroke:#cbd5e1;stroke-width:1.8;vector-effect:non-scaling-stroke}
  .tooth-fill{fill:var(--tooth-color,#E5E7EB)}
  .tooth:hover .tooth-fill{filter:drop-shadow(0 3px 10px rgba(0,0,0,.12))}
  .cusp-line{fill:none;stroke:#94a3b8;stroke-width:2;opacity:.35;vector-effect:non-scaling-stroke}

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
  .modal-card{background:#fff;border-radius:12px;box-shadow:0 10px 25px rgba(0,0,0,.15);width:100%;max-width:760px;padding:16px}
  .modal-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:8px}
  .modal-close{background:none;border:none;font-size:22px;line-height:1;cursor:pointer;color:#64748b}
  .history-box{border:1px solid #eee;border-radius:10px;max-height:240px;overflow:auto;padding:10px}
  .history-item{font-size:12px;border-bottom:1px dashed #eee;padding:8px 0}
  .history-item:last-child{border-bottom:none}
</style>

<div
  class="container-fluid"
  x-data="dentalChartSvg(
    window.__dentalChart.fetchUrl,
    window.__dentalChart.storeUrl,
    window.__dentalChart.canCreate,
    window.__dentalChart.canDelete,
    window.__dentalChart.isDoctor,
    window.__dentalChart.visitId,
    window.__dentalChart.services
  )"
  x-init="init()"
>

  {{-- Header --}}
  <div class="page-head d-flex align-items-center justify-content-between" style="gap:12px;flex-wrap:wrap;">
    <div>
      <h3 class="title">🦷 مخطط الأسنان</h3>
      <div class="sub">
        المريض: <b>{{ $patient->full_name }}</b>
        <span class="mx-2">•</span>
        <span class="chip">ID: {{ $patient->id }}</span>
        @if($visitId)
          <span class="chip">زيارة #{{ $visitId }}</span>
        @endif
      </div>
    </div>

    <div class="page-actions">
      @if(($visits ?? collect())->count())
        <select class="form-control form-control-sm" style="min-width:240px" @change="onVisitChange($event.target.value)">
          <option value="" {{ $visitId ? '' : 'selected' }}>كل الزيارات</option>
          @foreach($visits as $v)
            <option value="{{ $v->id }}" {{ (string)$visitId === (string)$v->id ? 'selected' : '' }}>
              زيارة #{{ $v->id }} — {{ optional($v->created_at)->format('Y-m-d') }}
            </option>
          @endforeach
        </select>
      @else
        <span class="chip">لا توجد زيارات</span>
      @endif

      <a href="{{ route('patients.show', encrypt($patient->id)) }}" class="btn btn-light btn-sm">
        ⬅️ رجوع لملف المريض
      </a>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-lg-9">
      <div class="cardx">
        <div class="cardx-h">
          <div>
            <div style="font-weight:800;color:#0f172a">Odontogram (علوي + سفلي)</div>
            <div class="muted">اضغطي على السن أو سطح (M/D/O/B/L) لإضافة إجراء.</div>
          </div>
          <div class="legend-pill">
            <span class="pill"><span class="dot2" style="background:#10B981"></span> منجز/نظيف</span>
            <span class="pill"><span class="dot2" style="background:#3B82F6"></span> حشوة/خطة</span>
            <span class="pill"><span class="dot2" style="background:#F59E0B"></span> قيد العلاج</span>
            <span class="pill"><span class="dot2" style="background:#EF4444"></span> يحتاج علاج</span>
            <span class="pill"><span class="dot2" style="background:#9CA3AF"></span> ملغي</span>
          </div>
        </div>

        <div class="cardx-b">
          {{-- SVG symbols --}}
          <svg width="0" height="0" style="position:absolute">
            <defs>
              <symbol id="sym-upper-incisor" viewBox="0 0 60 92">
                <path class="tooth-outline" d="M30 6 C22 6 17 11 17 20 C17 30 21 39 21 52 C21 74 24 88 28 88 C30 88 29 73 30 64 C31 73 30 88 32 88 C36 88 39 74 39 52 C39 39 43 30 43 20 C43 11 38 6 30 6 Z"/>
                <path class="tooth-fill"    d="M30 9 C24 9 20 13 20 20 C20 29 23 38 23 51 C23 72 25 85 28 85 C29 85 29 72 30 63 C31 72 31 85 32 85 C35 85 37 72 37 51 C37 38 40 29 40 20 C40 13 36 9 30 9 Z"/>
                <path class="cusp-line" d="M22 18 Q30 13 38 18" />
              </symbol>
              <symbol id="sym-upper-canine" viewBox="0 0 60 92">
                <path class="tooth-outline" d="M30 6 C22 6 17 11 17 20 C17 32 22 39 22 50 C22 75 25 88 30 88 C35 88 38 75 38 50 C38 39 43 32 43 20 C43 11 38 6 30 6 Z"/>
                <path class="tooth-fill"    d="M30 9 C24 9 20 13 20 20 C20 31 25 38 25 49 C25 73 27 85 30 85 C33 85 35 73 35 49 C35 38 40 31 40 20 C40 13 36 9 30 9 Z"/>
                <path class="cusp-line" d="M24 20 L30 12 L36 20" />
              </symbol>
              <symbol id="sym-upper-premolar" viewBox="0 0 60 92">
                <path class="tooth-outline" d="M30 6 C19 6 13 13 13 23 C13 37 19 46 19 56 C19 77 23 88 28 88 C30 88 29 74 30 66 C31 74 30 88 32 88 C37 88 41 77 41 56 C41 46 47 37 47 23 C47 13 41 6 30 6 Z"/>
                <path class="tooth-fill"    d="M30 9 C21 9 16 15 16 23 C16 36 21 45 21 55 C21 75 24 85 28 85 C29 85 29 73 30 65 C31 73 31 85 32 85 C36 85 39 75 39 55 C39 45 44 36 44 23 C44 15 39 9 30 9 Z"/>
                <path class="cusp-line" d="M20 23 Q25 14 30 23 Q35 14 40 23" />
              </symbol>
              <symbol id="sym-upper-molar" viewBox="0 0 60 92">
                <path class="tooth-outline" d="M30 6 C16 6 10 14 10 25 C10 41 17 50 17 60 C17 78 21 88 26 88 C29 88 28 75 30 68 C32 75 31 88 34 88 C39 88 43 78 43 60 C43 50 50 41 50 25 C50 14 44 6 30 6 Z"/>
                <path class="tooth-fill"    d="M30 9 C19 9 13 16 13 25 C13 40 20 49 20 59 C20 76 23 85 26 85 C28 85 28 74 30 67 C32 74 32 85 34 85 C37 85 40 76 40 59 C40 49 47 40 47 25 C47 16 41 9 30 9 Z"/>
                <path class="cusp-line" d="M14 25 Q20 15 26 25 Q30 19 34 25 Q40 15 46 25" />
              </symbol>

              <symbol id="sym-lower-incisor" viewBox="0 0 60 92">
                <path class="tooth-outline" d="M30 8 C24 8 20 12 20 18 C20 28 23 36 23 48 C23 78 26 90 30 90 C34 90 37 78 37 48 C37 36 40 28 40 18 C40 12 36 8 30 8 Z"/>
                <path class="tooth-fill"    d="M30 11 C26 11 23 13 23 18 C23 27 26 35 26 47 C26 76 28 87 30 87 C32 87 34 76 34 47 C34 35 37 27 37 18 C37 13 34 11 30 11 Z"/>
                <path class="cusp-line" d="M24 18 Q30 14 36 18" />
              </symbol>
              <symbol id="sym-lower-canine" viewBox="0 0 60 92">
                <path class="tooth-outline" d="M30 8 C23 8 19 12 19 19 C19 31 24 37 24 48 C24 80 27 90 30 90 C33 90 36 80 36 48 C36 37 41 31 41 19 C41 12 37 8 30 8 Z"/>
                <path class="tooth-fill"    d="M30 11 C25 11 22 14 22 19 C22 30 27 36 27 47 C27 78 28 87 30 87 C32 87 33 78 33 47 C33 36 38 30 38 19 C38 14 35 11 30 11 Z"/>
                <path class="cusp-line" d="M25 20 L30 13 L35 20" />
              </symbol>
              <symbol id="sym-lower-premolar" viewBox="0 0 60 92">
                <path class="tooth-outline" d="M30 8 C20 8 14 14 14 23 C14 37 20 44 20 54 C20 80 24 90 30 90 C36 90 40 80 40 54 C40 44 46 37 46 23 C46 14 40 8 30 8 Z"/>
                <path class="tooth-fill"    d="M30 11 C22 11 17 16 17 23 C17 36 23 43 23 53 C23 78 26 87 30 87 C34 87 37 78 37 53 C37 43 43 36 43 23 C43 16 38 11 30 11 Z"/>
                <path class="cusp-line" d="M20 24 Q25 15 30 24 Q35 15 40 24" />
              </symbol>
              <symbol id="sym-lower-molar" viewBox="0 0 60 92">
                <path class="tooth-outline" d="M30 8 C17 8 11 16 11 27 C11 42 18 49 18 60 C18 82 22 90 26 90 C28 90 28 78 30 70 C32 78 32 90 34 90 C38 90 42 82 42 60 C42 49 49 42 49 27 C49 16 43 8 30 8 Z"/>
                <path class="tooth-fill"    d="M30 11 C20 11 14 17 14 27 C14 41 21 48 21 59 C21 80 24 87 26 87 C28 87 28 77 30 69 C32 77 32 87 34 87 C36 87 39 80 39 59 C39 48 46 41 46 27 C46 17 40 11 30 11 Z"/>
                <path class="cusp-line" d="M14 27 Q20 16 26 27 Q30 21 34 27 Q40 16 46 27" />
              </symbol>
            </defs>
          </svg>

          {{-- Upper --}}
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
                  $sym  = "#sym-upper-$type";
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

          {{-- Lower --}}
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
                  $sym  = "#sym-lower-$type";
                  $col  = ($idx<=8) ? $idx : ($idx+1);
                @endphp

                <div class="tooth-cell" style="grid-column: {{ $col }};">
                  <div class="tooth-num">{{ $n }}</div>
                  <svg class="tooth-svg" viewBox="0 0 60 92">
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
      </div>
    </div>

    <div class="col-lg-3">
      <div class="cardx mb-3">
        <div class="cardx-h">
          <b style="color:#0f172a">📌 تعليمات سريعة</b>
        </div>
      <div class="cardx-b">
  <div class="d-flex gap-3 align-items-start flex-wrap">

    {{-- ✅ الصورة على اليسار --}}
    <div style="flex:0 0 140px;">
      <img
        src="{{ asset('assets/images/jaw-chart.jpg') }}"
        alt="Dental chart"
        style="width:100%; max-width:100%; border-radius:12px; border:1px solid #e2e8f0;"
      >
    </div>

    {{-- ✅ التعليمات على اليمين --}}
    <div style="flex:1; min-width:220px;">
      <div class="hint">
        <b>كيف نستخدم المخطط؟</b>
        <ul>
          <li>مرّري الماوس: Tooltip (آخر خدمة + الحالة + النوع).</li>
          <li>اضغطي على السن: يفتح المودال + التاريخ.</li>
          <li>اضغطي على سطح: يختار السطح تلقائي.</li>
          <li>اختاري الخدمة والحالة ثم حفظ.</li>
        </ul>
      </div>

      <div class="hint mt-2">
        <b>اختصارات السطوح</b>
        <ul>
          <li><b>O</b>: Occlusal</li>
          <li><b>M</b>: Mesial</li>
          <li><b>D</b>: Distal</li>
          <li><b>B</b>: Buccal</li>
          <li><b>L</b>: Lingual</li>
        </ul>
      </div>
    </div>

  </div>
</div>

        
      </div>
    </div>
  </div>

  {{-- Tooltip --}}
  <template x-if="tip.show">
    <div class="tooth-tip" :style="`left:${tip.x}px; top:${tip.y}px`">
      <div style="margin-bottom:6px">
        <b>السن #<span x-text="tip.tooth"></span></b>
        <div style="margin-top:4px">
          <small><b>النوع:</b> <span x-text="toothTypeLabel(tip.tooth)"></span></small>
        </div>
      </div>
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

      {{-- ✅ رسائل داخل المودال --}}
      <template x-if="errors.length">
        <div class="alert alert-warning py-2" style="font-size:12px">
          <b>⚠️ تأكدي من الآتي:</b>
          <ul class="m-0 mt-1" style="padding-inline-start:18px">
            <template x-for="(e,idx) in errors" :key="idx">
              <li x-text="e"></li>
            </template>
          </ul>
        </div>
      </template>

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
            <label class="form-label" style="font-size:12px">الطبيب <span class="text-danger">*</span></label>
            <select x-model="form.doctor_id" class="form-control form-control-sm">
              <option value="">— اختر الطبيب —</option>
              @foreach(($doctors ?? []) as $doc)
                <option value="{{ $doc->id }}">{{ $doc->full_name }}</option>
              @endforeach
            </select>
          </div>
          @endunless

          <div class="col-md-6">
            <label class="form-label" style="font-size:12px">الخدمة <span class="text-danger">*</span></label>
            <select x-model="form.service_id" class="form-control form-control-sm"
                    @change="onServiceChange()" @input="onServiceChange()">
              <option value="">— اختر —</option>
              @foreach($services as $svc)
                <option value="{{ $svc->id }}">{{ $svc->name }}</option>
              @endforeach
            </select>

            {{-- ✅ سعر الخدمة --}}
            <div class="mt-1" style="font-size:12px;color:#334155">
              <template x-if="selectedServicePrice !== null">
                <span>💰 السعر: <b x-text="selectedServicePrice"></b> د.ل</span>
              </template>
              <template x-if="selectedServicePrice === null && form.service_id">
                <span class="text-muted">السعر غير متوفر</span>
              </template>
            </div>
          </div>

          <div class="col-md-6">
            <label class="form-label" style="font-size:12px">السطح (اختياري)</label>
            <input x-model="form.tooth_surface" class="form-control form-control-sm" placeholder="M / D / O / B / L">
          </div>
        </div>

        <div class="row g-2 mt-1">
          <div class="col-md-6">
            <label class="form-label" style="font-size:12px">الحالة <span class="text-danger">*</span></label>
            <select x-model="form.status" class="form-control form-control-sm">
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
