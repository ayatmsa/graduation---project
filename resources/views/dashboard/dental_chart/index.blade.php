@extends('layouts.dashboard_app')

@section('title', 'مخطط الأسنان - ' . $patient->full_name)

@section('content')
<style>
  .dental-legend{display:flex;flex-wrap:wrap;gap:10px;margin:10px 0}
  .legend-item{display:inline-flex;align-items:center;gap:6px;font-size:12px}
  .legend-color{width:14px;height:14px;border-radius:3px;border:1px solid #ddd}

  .jaw-wrap{display:flex;flex-direction:column;gap:24px}
  .svg-card{background:#fff;border:1px solid #e8e8e8;border-radius:12px;padding:16px}
  .svg-title{font-weight:700;margin-bottom:8px;color:#444}

  svg{width:100%;height:auto;max-width:980px;display:block;margin-inline:auto}

  /* السن ثابت: بدون أي تحريك/تكبير على :hover */
  .tooth{
    cursor:pointer;
    transform-box: fill-box;
    transform-origin:center;
    transition: filter .15s ease, opacity .15s ease; /* بدون transition على transform */
  }
  .tooth-outline{ fill:#fff; stroke:#cbd5e1; stroke-width:1; vector-effect:non-scaling-stroke }
  .tooth-fill{ transition: filter .15s ease }

  /* إبراز ثابت بدون حركة */
  .tooth:hover .tooth-outline{
    stroke:#334155; /* أغمق شوية */
    stroke-width:1.2; /* ما يتغيّرش بصريًا مع non-scaling-stroke */
  }
  .tooth:hover .tooth-fill{
    filter: drop-shadow(0 1px 2px rgba(0,0,0,.20));
  }

  .gum{fill:#ffe8e8;stroke:#f2b8b8}

  .modal-mask{position:fixed;inset:0;background:rgba(0,0,0,.45);display:flex;align-items:center;justify-content:center;padding:16px;z-index:999}
  .modal-card{background:#fff;border-radius:10px;box-shadow:0 10px 25px rgba(0,0,0,.15);width:100%;max-width:720px;padding:16px}
  .modal-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:8px}
  .modal-close{background:none;border:none;font-size:22px;line-height:1;cursor:pointer;color:#666}
  .history-box{border:1px solid #eee;border-radius:8px;max-height:240px;overflow:auto;padding:8px}
  .history-item{font-size:12px;border-bottom:1px dashed #eee;padding:6px 0}
  .history-item:last-child{border-bottom:none}

  /* أشرطة الحالة داخل السن */
  .status-badge{ vector-effect:non-scaling-stroke }

  /* Tooltip */
  .tooth-tip{
    position:fixed;z-index:1000;pointer-events:none;
    background:#111;color:#fff;border-radius:8px;padding:10px 12px;
    box-shadow:0 10px 20px rgba(0,0,0,.25);max-width:280px;font-size:12px;line-height:1.35
  }
  .tooth-tip .dot{display:inline-block;width:10px;height:10px;border-radius:50%;margin-inline-end:6px;vertical-align:middle}
</style>

@php
  $user = auth()->user();
  $isDoctor = $user?->hasRole('doctor');
  $canCreate = $user?->can('medical-record-create');
  $canDelete = $user?->can('medical-record-delete');
@endphp

<div
  x-data="dentalChartSvg(
            '{{ route('api.patients.dentalChart', encrypt($patient->id)) }}',
            '{{ route('api.patients.dentalProcedures.store', encrypt($patient->id)) }}',
            @json($canCreate),
            @json($canDelete),
            @json($isDoctor)
          )"
  x-init="init()"
  class="container-fluid"
>
  <div class="d-flex align-items-center justify-content-between mb-3">
    <h3 class="m-0">🦷 مخطط الأسنان — {{ $patient->full_name }}</h3>
    <a href="{{ route('patients.show', encrypt($patient->id)) }}" class="btn btn-secondary">رجوع لملف المريض</a>
  </div>

  {{-- الأسطورة --}}
  <div class="dental-legend">
    <span class="legend-item"><span class="legend-color" style="background:#10B981"></span> منجز/نظيف</span>
    <span class="legend-item"><span class="legend-color" style="background:#3B82F6"></span> حشوة/خطة</span>
    <span class="legend-item"><span class="legend-color" style="background:#F59E0B"></span> قيد العلاج</span>
    <span class="legend-item"><span class="legend-color" style="background:#EF4444"></span> يحتاج علاج</span>
    <span class="legend-item"><span class="legend-color" style="background:#9CA3AF"></span> ملغي</span>
  </div>

  <div class="jaw-wrap">
    {{-- الفك العلوي (1..16) --}}
    <div class="svg-card">
      <div class="svg-title">الفك العلوي (1 → 16)</div>
      <svg viewBox="0 0 1000 260" xmlns="http://www.w3.org/2000/svg">
        @php
          $cx = 500;  $rx = 400;  $ry = 90;
          $cyUpper = 150; $count = 16;

          $anglesUpper = [];
          for ($i=0; $i<$count; $i++) { $anglesUpper[] = M_PI - ($i * (M_PI/($count-1))); }

          $gumPts = [];
          foreach ($anglesUpper as $th) {
            $x = $cx + $rx * cos($th);
            $y = $cyUpper - $ry * sin($th);
            $gumPts[] = [$x,$y];
          }
          function pathFromPoints($pts){
            if (count($pts)<2) return '';
            $d = 'M '.$pts[0][0].','.$pts[0][1].' ';
            for ($i=1; $i<count($pts); $i++) { $d .= 'L '.$pts[$i][0].','.$pts[$i][1].' '; }
            return $d;
          }
        @endphp

        <path class="gum" d="{{ pathFromPoints($gumPts) }}" />

        @for($i=0; $i<$count; $i++)
          @php
            $toothNum = $i + 1;
            $th = $anglesUpper[$i];
            $x = $cx + $rx * cos($th);
            $y = $cyUpper - $ry * sin($th);
            $w = 34; $h = 48; $rxCorner = 8;
            $deg = rad2deg(M_PI/2 - $th) * 0.35;
          @endphp
          <g id="tooth-{{ $toothNum }}" class="tooth"
             @click="openTooth({{ $toothNum }})"
             @mouseenter="showTipFor({{ $toothNum }})"
             @mousemove="moveTip($event)"
             @mouseleave="hideTip()"
             transform="translate({{ $x }}, {{ $y }}) rotate({{ $deg }}) translate({{ -$w/2 }}, {{ -$h/2 }})">
            <rect class="tooth-outline" width="{{ $w }}" height="{{ $h }}" rx="{{ $rxCorner }}"></rect>
            <rect class="tooth-fill" x="2" y="2" width="{{ $w-4 }}" height="{{ $h-4 }}" rx="{{ max(0,$rxCorner-2) }}" fill="#E5E7EB"></rect>
            <text x="{{ $w/2 }}" y="{{ $h + 14 }}" text-anchor="middle" font-size="11" fill="#444">{{ $toothNum }}</text>
          </g>
        @endfor
      </svg>
    </div>

    {{-- الفك السفلي (17..32) --}}
    <div class="svg-card">
      <div class="svg-title">الفك السفلي (17 → 32)</div>
      <svg viewBox="0 0 1000 260" xmlns="http://www.w3.org/2000/svg">
        @php
          $cyLower = 110;
          $anglesLower = [];
          for ($i=0; $i<$count; $i++) { $anglesLower[] = M_PI - ($i * (M_PI/($count-1))); }

          $gumPtsL = [];
          foreach ($anglesLower as $th) {
            $x = $cx + $rx * cos($th);
            $y = $cyLower + $ry * sin($th);
            $gumPtsL[] = [$x,$y];
          }
        @endphp

        <path class="gum" d="{{ pathFromPoints($gumPtsL) }}" />

        @for($i=0; $i<$count; $i++)
          @php
            $toothNum = 17 + $i;
            $th = $anglesLower[$i];
            $x = $cx + $rx * cos($th);
            $y = $cyLower + $ry * sin($th);
            $w = 34; $h = 48; $rxCorner = 8;
            $deg = rad2deg(-M_PI/2 + $th) * 0.35;
          @endphp
          <g id="tooth-{{ $toothNum }}" class="tooth"
             @click="openTooth({{ $toothNum }})"
             @mouseenter="showTipFor({{ $toothNum }})"
             @mousemove="moveTip($event)"
             @mouseleave="hideTip()"
             transform="translate({{ $x }}, {{ $y }}) rotate({{ $deg }}) translate({{ -$w/2 }}, {{ -$h/2 }})">
            <rect class="tooth-outline" width="{{ $w }}" height="{{ $h }}" rx="{{ $rxCorner }}"></rect>
            <rect class="tooth-fill" x="2" y="2" width="{{ $w-4 }}" height="{{ $h-4 }}" rx="{{ max(0,$rxCorner-2) }}" fill="#E5E7EB"></rect>
            <text x="{{ $w/2 }}" y="{{ -6 }}" text-anchor="middle" font-size="11" fill="#444">{{ $toothNum }}</text>
          </g>
        @endfor
      </svg>
    </div>
  </div>

  {{-- Tooltip --}}
  <template x-if="tip.show">
    <div class="tooth-tip" :style="`left:${tip.x}px; top:${tip.y}px`">
      <div style="margin-bottom:6px"><b>السن #<span x-text="tip.tooth"></span></b></div>

      <template x-if="(tip.items||[]).length">
        <div>
          <template x-for="(it,idx) in tip.items" :key="it.id">
            <div style="margin-bottom:6px">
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

  {{-- المودال --}}
  <div x-show="show" class="modal-mask" style="display:none">
    <div class="modal-card">
      <div class="modal-head">
        <h5 class="m-0">تفاصيل السن: <span x-text="currentTooth"></span></h5>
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
                        @click="removeProcedure(item.id)">
                  حذف
                </button>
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

          <div class="col-md-{{ $isDoctor ? '6' : '6' }}">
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
            <input x-model="form.tooth_surface" class="form-control form-control-sm" placeholder="M / D / O / I / B / P">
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
{{-- AlpineJS (لو مش محمّل في الـ layout) --}}
<script src="https://unpkg.com/alpinejs" defer></script>
@endpush

@push('scripts')
<script>
function dentalChartSvg(fetchUrl, storeUrl, canCreate = false, canDelete = false, isDoctor = false){
  return {
    fetchUrl, storeUrl, canCreate, canDelete, isDoctor,
    teeth:{}, show:false, currentTooth:null,
    form:{ service_id:'', tooth_surface:'', status:'planned', notes:'', doctor_id:'' },
    colors:{
      clear:'#E5E7EB', done:'#10B981', planned:'#3B82F6',
      in_progress:'#F59E0B', needs_treatment:'#EF4444', cancelled:'#9CA3AF'
    },
    tip:{ show:false, x:0, y:0, tooth:null, items:[] },

    statusLabel(s){
      switch(s){
        case 'done': return 'منجز/نظيف 🟢';
        case 'planned': return 'حشوة/خطة 🔵';
        case 'in_progress': return 'قيد العلاج 🟡';
        case 'needs_treatment': return 'يحتاج علاج 🔴';
        case 'cancelled': return 'ملغي ⚪';
        default: return 'لا إجراء';
      }
    },

    async init(){ await this.load(); this.paint(); },

    async load(){
      try{
        const res = await fetch(this.fetchUrl);
        const data = await res.json();
        if(data.success){ this.teeth = data.teeth; }
      }catch(e){ console.error(e); }
    },

    /* تلوين الخلفية حسب آخر حالة + شرائط ألوان للحالات المختلفة (بدون تحريك) */
    paint(){
      for(let i=1;i<=32;i++){
        const g = document.getElementById('tooth-'+i);
        if(!g) continue;

        const fill = g.querySelector('.tooth-fill');
        const t = this.teeth[i] || {status:'clear', history:[]};
        fill?.setAttribute('fill', this.colors[t.status] || this.colors.clear);

        // امسح الشرائط القديمة
        g.querySelectorAll('.status-badge').forEach(n => n.remove());

        // حالات فريدة من التاريخ (أحدث → أقدم)
        const uniq = [];
        const seen = new Set();
        (t.history||[]).forEach(h => {
          if(!seen.has(h.status)){
            seen.add(h.status);
            uniq.push(h.status);
          }
        });

        // ارسم حتى 4 شرائط من أعلى السن لأسفل
        const max = Math.min(uniq.length, 4);
        if(max > 0){
          const W = 34, H = 48;
          const pad = 2, barH = 4, gap = 2;
          for(let k=0;k<max;k++){
            const y = pad + k*(barH+gap);
            const rect = document.createElementNS('http://www.w3.org/2000/svg','rect');
            rect.setAttribute('x', pad);
            rect.setAttribute('y', y);
            rect.setAttribute('width', W - pad*2);
            rect.setAttribute('height', barH);
            rect.setAttribute('rx', 2);
            rect.setAttribute('class','status-badge');
            rect.setAttribute('fill', this.colors[uniq[k]] || '#999');
            g.appendChild(rect);
          }
        }
      }
    },

    /* Tooltip ثابت */
    showTipFor(n){
      this.tip.tooth = n;
      const t = this.teeth[n];
      this.tip.items = (t && t.history) ? t.history.slice(0,5) : [];
      this.tip.show = true;
    },
    moveTip(evt){
      const pad = 14;
      this.tip.x = evt.clientX + pad;
      this.tip.y = evt.clientY + pad;
    },
    hideTip(){ this.tip.show = false; },

    openTooth(n){
      this.currentTooth = n;
      this.show = true;
      this.form = { service_id:'', tooth_surface:'', status:'planned', notes:'', doctor_id:'' };
    },

    async saveProcedure(){
      if(!this.canCreate){
        alert('لا تملك صلاحية إضافة إجراء.');
        return;
      }
      if(!this.isDoctor && !this.form.doctor_id){
        alert('الرجاء اختيار الطبيب قبل الحفظ.');
        return;
      }

      const fd=new FormData();
      fd.append('tooth_number', this.currentTooth);
      if(this.form.tooth_surface) fd.append('tooth_surface', this.form.tooth_surface);
      if(this.form.service_id)   fd.append('service_id', this.form.service_id);
      fd.append('status', this.form.status);
      if(this.form.notes)        fd.append('notes', this.form.notes);
      if(!this.isDoctor)         fd.append('doctor_id', this.form.doctor_id);

      try{
        const res = await fetch(this.storeUrl, {
          method:'POST',
          headers:{'X-CSRF-TOKEN':'{{ csrf_token() }}'},
          body:fd
        });
        const data = await res.json();
        if(data.success){ await this.load(); this.paint(); this.show=false; }
        else { alert(data.message || 'فشل الحفظ'); }
      }catch(e){ console.error(e); alert('تعذّر الاتصال بالخادم'); }
    },

    async removeProcedure(id){
      if(!this.canDelete){
        alert('لا تملك صلاحية حذف إجراء.');
        return;
      }
      if(!confirm('متأكدة من حذف هذا الإجراء؟')) return;
      try{
        const res = await fetch('{{ url('/api/dental-procedures') }}/'+id, {
          method:'DELETE',
          headers:{'X-CSRF-TOKEN':'{{ csrf_token() }}'}
        });
        const data = await res.json();
        if(data.success){ await this.load(); this.paint(); }
        else { alert('فشل الحذف'); }
      }catch(e){ console.error(e); alert('تعذّر الاتصال بالخادم'); }
    }
  }
}
</script>
@endpush
