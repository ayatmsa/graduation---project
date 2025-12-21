@extends('layouts.dashboard_app')
@section('title', 'مخطط الأسنان - ' . $patient->full_name)

@php
  $user      = auth()->user();
  $isDoctor  = $user?->hasRole('doctor');
  $canCreate = $user?->can('medical-record-create');
  $canDelete = $user?->can('medical-record-delete');
  $visitId   = request()->integer('visit_id') ?: null;

  // Helper: نوع السن حسب مكانه داخل الفك (1..16)
  // 1-2 قواطع، 3 ناب، 4-5 ضواحك، 6-8 أضراس، 9-11 أضراس، 12-13 ضواحك، 14 ناب، 15-16 قواطع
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
      colors:{ clear:'#E5E7EB', done:'#10B981', planned:'#3B82F6', in_progress:'#F59E0B', needs_treatment:'#EF4444', cancelled:'#9CA3AF' },
      tip:{ show:false, x:0, y:0, tooth:null, items:[] },

      statusLabel(s){
        return ({done:'منجز/نظيف 🟢', planned:'حشوة/خطة 🔵', in_progress:'قيد العلاج 🟡', needs_treatment:'يحتاج علاج 🔴', cancelled:'ملغي ⚪'})[s] || 'لا إجراء';
      },

      async init(){ await this.load(); this.paint(); },

      async load(){
        try{
          const url = this.visitId ? `${this.fetchUrl}?visit_id=${this.visitId}` : this.fetchUrl;
          const res = await fetch(url);
          const data = await res.json();
          if(data.success){ this.teeth = data.teeth || {}; }
        }catch(e){ console.error(e); }
      },

      paint(){
        for(let i=1;i<=32;i++){
          const g = document.getElementById('tooth-'+i); if(!g) continue;
          const fill = g.querySelector('.tooth-fill');
          const t = this.teeth[i] || {status:'clear', history:[]};
          fill?.setAttribute('fill', this.colors[t.status] || this.colors.clear);
        }
      },

      showTipFor(n){
        this.tip.tooth = n;
        const t = this.teeth[n];
        this.tip.items = (t && t.history) ? t.history.slice(0,5) : [];
        this.tip.show = true;
      },
      moveTip(evt){ const pad=14; this.tip.x = evt.clientX + pad; this.tip.y = evt.clientY + pad; },
      hideTip(){ this.tip.show = false; },

      openTooth(n, surface=null){
        this.currentTooth = n;
        this.show = true;
        this.form = { service_id:'', tooth_surface: surface || '', status:'planned', notes:'', doctor_id:'' };
      },

      async saveProcedure(){
        if(!this.canCreate){ alert('لا تملك صلاحية إضافة إجراء.'); return; }
        if(!this.isDoctor && !this.form.doctor_id){ alert('الرجاء اختيار الطبيب.'); return; }

        const fd=new FormData();
        fd.append('tooth_number', this.currentTooth);
        if(this.form.tooth_surface) fd.append('tooth_surface', this.form.tooth_surface);
        if(this.form.service_id)   fd.append('service_id', this.form.service_id);
        fd.append('status', this.form.status);
        if(this.form.notes)        fd.append('notes', this.form.notes);
        if(!this.isDoctor)         fd.append('doctor_id', this.form.doctor_id);
        if(this.visitId)           fd.append('visit_id', this.visitId);

        try{
          const res = await fetch(this.storeUrl, { method:'POST', headers:{'X-CSRF-TOKEN':'{{ csrf_token() }}'}, body:fd });
          const data = await res.json();
          if(data.success){ await this.load(); this.paint(); this.show=false; }
          else { alert(data.message || 'فشل الحفظ'); }
        }catch(e){ console.error(e); alert('تعذّر الاتصال بالخادم'); }
      },

      async removeProcedure(id){
        if(!this.canDelete){ alert('لا تملك صلاحية حذف إجراء.'); return; }
        if(!confirm('متأكدة من حذف هذا الإجراء؟')) return;
        try{
          const res = await fetch('{{ url('/api/dental-procedures') }}/'+id, { method:'DELETE', headers:{'X-CSRF-TOKEN':'{{ csrf_token() }}'} });
          const data = await res.json();
          if(data.success){ await this.load(); this.paint(); }
          else { alert('فشل الحذف'); }
        }catch(e){ console.error(e); alert('تعذّر الاتصال بالخادم'); }
      }
    }
  }
</script>
@endpush

@section('content')
<style>
  .svg-card{background:#fff;border:1px solid #eef2f7;border-radius:14px;padding:18px}
  .svg-title{font-weight:700;margin-bottom:10px;color:#334155}
  .dental-legend{display:flex;flex-wrap:wrap;gap:10px;margin:10px 0}
  .legend-item{display:inline-flex;align-items:center;gap:6px;font-size:12px}
  .legend-color{width:14px;height:14px;border-radius:4px;border:1px solid #e5e7eb}

  /* Odontogram layout */
  .odo-wrap{display:flex;flex-direction:column;gap:18px}
  .odo-row{display:grid;grid-template-columns:repeat(8,1fr) 40px repeat(8,1fr);gap:10px;align-items:end}
  .midline{height:90px;border-left:2px dashed #cbd5e1;justify-self:center}

  .tooth-cell{display:flex;flex-direction:column;align-items:center;gap:6px}
  .tooth-num{font-size:12px;color:#64748b}

  .tooth-svg{width:56px;height:auto}
  .tooth{cursor:pointer}
  .tooth-outline{fill:#fff;stroke:#cbd5e1;stroke-width:1.8;vector-effect:non-scaling-stroke}
  .tooth-fill{fill:#E5E7EB}
  .tooth:hover .tooth-fill{filter:drop-shadow(0 3px 10px rgba(0,0,0,.12))}
  .surface{fill:transparent;cursor:pointer}
  .surface:hover{fill:rgba(2,6,23,.06)}

  /* Tooltip */
  .tooth-tip{position:fixed;z-index:1000;pointer-events:none;background:#0f172a;color:#fff;border-radius:10px;padding:10px 12px;box-shadow:0 12px 24px rgba(0,0,0,.25);max-width:300px;font-size:12px;line-height:1.35}
  .tooth-tip .dot{display:inline-block;width:10px;height:10px;border-radius:50%;margin-inline-end:6px;vertical-align:middle}

  /* Modal */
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
  <div class="d-flex align-items-center justify-content-between mb-3">
    <h3 class="m-0">🦷 مخطط الأسنان — {{ $patient->full_name }}</h3>
    <div class="d-flex align-items-center gap-2">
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

  <div class="svg-card">
    <div class="svg-title">Odontogram (نظيف وقريب للي يخدموا به الدكاترة)</div>

    {{-- defs مرة واحدة (موجودة داخل أول SVG نستعمله كمرجع) --}}
    <svg width="0" height="0" style="position:absolute">
      <defs>
        <!-- Incisor -->
        <symbol id="sym-incisor" viewBox="0 0 60 92">
          <path class="tooth-outline" d="M30 4 C20 4 14 10 14 20 C14 32 19 40 19 54 C19 70 23 88 28 88 C30 88 29 72 30 64 C31 72 30 88 32 88 C37 88 41 70 41 54 C41 40 46 32 46 20 C46 10 40 4 30 4 Z"/>
          <path class="tooth-fill"   d="M30 7 C22 7 17 12 17 20 C17 31 21 39 21 53 C21 68 24 85 28 85 C29 85 29 72 30 63 C31 72 31 85 32 85 C36 85 39 68 39 53 C39 39 43 31 43 20 C43 12 38 7 30 7 Z"/>
        </symbol>
        <!-- Canine -->
        <symbol id="sym-canine" viewBox="0 0 60 92">
          <path class="tooth-outline" d="M30 4 C21 4 14 10 14 21 C14 33 20 41 20 52 C20 70 24 88 30 88 C36 88 40 70 40 52 C40 41 46 33 46 21 C46 10 39 4 30 4 Z"/>
          <path class="tooth-fill"   d="M30 7 C23 7 17 12 17 21 C17 32 22 40 22 51 C22 68 25 85 30 85 C35 85 38 68 38 51 C38 40 43 32 43 21 C43 12 37 7 30 7 Z"/>
        </symbol>
        <!-- Premolar -->
        <symbol id="sym-premolar" viewBox="0 0 60 92">
          <path class="tooth-outline" d="M30 4 C19 4 12 11 12 22 C12 36 18 46 18 56 C18 74 22 88 28 88 C30 88 29 74 30 66 C31 74 30 88 32 88 C38 88 42 74 42 56 C42 46 48 36 48 22 C48 11 41 4 30 4 Z"/>
          <path class="tooth-fill"   d="M30 7 C21 7 15 13 15 22 C15 35 20 44 20 55 C20 72 23 85 28 85 C29 85 29 74 30 65 C31 74 31 85 32 85 C37 85 40 72 40 55 C40 44 45 35 45 22 C45 13 39 7 30 7 Z"/>
        </symbol>
        <!-- Molar -->
        <symbol id="sym-molar" viewBox="0 0 60 92">
          <path class="tooth-outline" d="M30 4 C17 4 9 12 9 24 C9 40 16 50 16 60 C16 76 20 88 26 88 C29 88 28 74 30 67 C32 74 31 88 34 88 C40 88 44 76 44 60 C44 50 51 40 51 24 C51 12 43 4 30 4 Z"/>
          <path class="tooth-fill"   d="M30 7 C19 7 12 14 12 24 C12 39 18 49 18 59 C18 74 22 85 26 85 C28 85 28 73 30 66 C32 73 32 85 34 85 C38 85 42 74 42 59 C42 49 48 39 48 24 C48 14 41 7 30 7 Z"/>
        </symbol>
      </defs>
    </svg>

    <div class="odo-wrap">
      {{-- UPPER: 1..16 --}}
      <div class="svg-title" style="margin:0 0 6px 0;font-size:13px;color:#475569">الفك العلوي</div>
      <div class="odo-row">
        @for($n=1; $n<=16; $n++)
          @php
            $pos = $n;
            $type = toothTypeForPos($pos);
            $sym  = "#sym-$type";
          @endphp

          {{-- نعمل فراغ للـ midline بعد 8 أسنان --}}
          @if($n==9)
            <div class="midline" aria-hidden="true"></div>
          @endif

          <div class="tooth-cell">
            <svg class="tooth-svg" viewBox="0 0 60 92">
              <g id="tooth-{{ $n }}" class="tooth"
                 @mouseenter="showTipFor({{ $n }})" @mousemove="moveTip($event)" @mouseleave="hideTip()">
                <use href="{{ $sym }}"></use>

                {{-- Surfaces (تقسيم واضح) --}}
                <path class="surface" @click.stop="openTooth({{ $n }}, 'O')" d="M22 26 L38 26 L36 42 L24 42 Z"/>
                <path class="surface" @click.stop="openTooth({{ $n }}, 'M')" d="M14 22 L22 26 L24 42 L16 40 Z"/>
                <path class="surface" @click.stop="openTooth({{ $n }}, 'D')" d="M38 26 L46 22 L44 40 L36 42 Z"/>
                <path class="surface" @click.stop="openTooth({{ $n }}, 'B')" d="M16 40 L24 42 L23 62 L15 58 Z"/>
                <path class="surface" @click.stop="openTooth({{ $n }}, 'L')" d="M36 42 L44 40 L45 58 L37 62 Z"/>

                {{-- click on body --}}
                <rect x="8" y="2" width="44" height="86" fill="transparent" @click="openTooth({{ $n }})"></rect>
              </g>
            </svg>
            <div class="tooth-num">{{ $n }}</div>
          </div>
        @endfor
      </div>

      {{-- LOWER: 17..32 --}}
      <div class="svg-title" style="margin:10px 0 6px 0;font-size:13px;color:#475569">الفك السفلي</div>
      <div class="odo-row" style="align-items:start">
        @for($n=17; $n<=32; $n++)
          @php
            $pos = $n-16;
            $type = toothTypeForPos($pos);
            $sym  = "#sym-$type";
          @endphp

          @if($n==25)
            <div class="midline" aria-hidden="true"></div>
          @endif

          <div class="tooth-cell">
            <div class="tooth-num">{{ $n }}</div>
            <svg class="tooth-svg" viewBox="0 0 60 92">
              <g id="tooth-{{ $n }}" class="tooth"
                 @mouseenter="showTipFor({{ $n }})" @mousemove="moveTip($event)" @mouseleave="hideTip()"
                 transform="translate(60,92) scale(-1,-1)">
                {{-- نقلب السن بصرياً للفك السفلي (يطلع طبيعي) --}}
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
      <template x-if="(tip.items||[]).length">
        <div>
          <template x-for="it in tip.items" :key="it.id">
            <div style="margin-bottom:8px">
              <span class="dot" :style="`background:${colors[it.status]||'#999'}`"></span>
              <b x-text="statusLabel(it.status)"></b>
              <div><small><b>الخدمة:</b> <span x-text="it.service || '-'"></span></small></div>
              <div><small><b>السطح:</b> <span x-text="it.surface || '-'"></span></small></div>
              <div><small class="text-muted" x-text="it.created_at"></small></div>
            </div>
          </template>
        </div>
      </template>
      <template x-if="!(tip.items||[]).length">
        <div><small class="text-muted">لا يوجد تاريخ للإجراءات.</small></div>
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
