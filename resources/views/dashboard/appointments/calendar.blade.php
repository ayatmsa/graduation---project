@extends('layouts.dashboard_app')
@section('title','تقويم المواعيد')

@section('content')

<style>
:root{
  --bg:#f8fafc;
  --card:#ffffff;
  --border:#e5e7eb;
  --text:#111827;
  --muted:#6b7280;

  /* ألوان الحالات */
  --st-scheduled:#6ea8ff;
  --st-completed:#4ccf85;
  --st-cancelled:#ff6b6b;
  --st-noshow:#9e9e9e;

  --primary:#0b5db3;
  --primary-soft:#e3f2ff;
}

body{background:var(--bg);}
.fc{direction:rtl; font-family:Cairo, sans-serif}

/* الكرت */
#appointmentsCalendar{
  background:var(--card);
  border:1px solid var(--border);
  border-radius:14px;
  padding:14px;
  box-shadow:0 10px 30px rgba(0,0,0,0.05);
}

/* شريط الأدوات */
.fc .fc-toolbar.fc-header-toolbar{
  margin-bottom:12px;
  gap:10px;
  flex-wrap:wrap;
}

.fc .fc-button{
  border-radius:8px;
  border-color:var(--border);
  background:#fff;
  color:#111;
  font-weight:600;
  padding:6px 10px;
}
.fc .fc-button-primary:not(:disabled).fc-button-active,
.fc .fc-button-primary:not(:disabled):active{
  background:var(--primary); color:#fff;
}

/* اليوم الحالي */
.fc .fc-day-today{
  background:rgba(11,93,179,0.10) !important;
}

/* الحدث */
.fc-event{
  border-radius:10px !important;
  border:0 !important;
  padding:0 !important;
  overflow:hidden;
}

.ev-row{display:flex;align-items:center;gap:6px;}
.ev-dot{width:9px;height:9px;border-radius:50%}
.dot-scheduled{background:var(--st-scheduled)}
.dot-completed{background:var(--st-completed)}
.dot-cancelled{background:var(--st-cancelled)}
.dot-noshow{background:var(--st-noshow)}

.ev-time{
  margin-inline-start:auto;
  padding:1px 6px;
  background:#fff;
  border:1px solid #d1d5db;
  border-radius:999px;
  font-size:11px;
  font-weight:700;
}

/* Badge للحالة */
.ev-badge{
  display:inline-block;
  padding:2px 6px;
  border-radius:999px;
  font-size:11px;
  border:1px solid #d1d5db;
  margin-inline-start:6px;
  background:#fff;
}

/* Tooltip */
.fc-tooltip{
  position:fixed;
  z-index:9999;
  background:#111827;
  color:#fff;
  padding:8px 10px;
  border-radius:8px;
  font-size:12px;
  max-width:260px;
  display:none;
  box-shadow:0 4px 20px rgba(0,0,0,0.25);
}

/* ✅ تنبيه خفيف للفترة الكبيرة */
.range-alert{
  display:none;
  background:#fff7ed;
  border:1px solid #fed7aa;
  color:#9a3412;
  border-radius:12px;
  padding:10px 12px;
  font-weight:800;
  margin-bottom:10px;
}
.range-alert .small{font-weight:700;color:#b45309;font-size:12px}

/* طباعة */
@media print{
  .no-print{display:none!important}
  #appointmentsCalendar{box-shadow:none; border:0}
}
</style>

<div class="box-content">

  {{-- ✅ تنبيه الفترة (Limit 60 يوم) --}}
  <div id="rangeAlert" class="range-alert no-print">
    <div id="rangeAlertMsg">الفترة كبيرة.</div>
    <div class="small">نصيحة: اختاري شهر أو أسبوع باش يكون سريع.</div>
  </div>

  {{-- العنوان + الفلاتر --}}
  <div class="no-print" style="display:flex;justify-content:space-between;flex-wrap:wrap;align-items:end;margin-bottom:10px">
    <h3><i class="fa fa-calendar"></i> تقويم المواعيد</h3>

    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:end">

      <div>
        <label>الطبيب</label>
        <select id="fDoctor" class="form-control" style="min-width:180px">
          <option value="">الكل</option>
          @foreach($doctors as $d)
            <option value="{{ $d->id }}">{{ $d->full_name }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label>الحالة</label>
        <select id="fStatus" class="form-control" style="min-width:150px">
          <option value="">الكل</option>
          <option value="scheduled">محجوز</option>
          <option value="completed">مكتمل</option>
          <option value="cancelled">ملغى</option>
          <option value="no_show">لم يحضر</option>
        </select>
      </div>

      <div>
        <label>من</label>
        <input type="date" id="fFrom" class="form-control">
      </div>

      <div>
        <label>إلى</label>
        <input type="date" id="fTo" class="form-control">
      </div>

      <button id="applyRange" class="btn btn-primary"><i class="fa fa-filter"></i> تطبيق</button>
      <button id="resetRange" class="btn btn-default"><i class="fa fa-undo"></i> إعادة</button>

      {{-- Excel --}}
      @can('report-appointments')
      <a id="exportXlsx" href="#" class="btn btn-info">
        <i class="fa fa-file-excel-o"></i> Excel
      </a>
      <button id="printBtn" class="btn btn-success"><i class="fa fa-print"></i> طباعة</button>
      @endcan
    </div>
  </div>

  {{-- الأسطورة --}}
  <div class="no-print" style="display:flex;gap:12px;margin-bottom:10px">
    <div><span style="background:var(--st-scheduled);width:12px;height:12px;display:inline-block;border-radius:3px"></span> محجوز</div>
    <div><span style="background:var(--st-completed);width:12px;height:12px;display:inline-block;border-radius:3px"></span> مكتمل</div>
    <div><span style="background:var(--st-cancelled);width:12px;height:12px;display:inline-block;border-radius:3px"></span> ملغى</div>
    <div><span style="background:var(--st-noshow);width:12px;height:12px;display:inline-block;border-radius:3px"></span> لم يحضر</div>
  </div>

  <div id="appointmentsCalendar"></div>

</div>

{{-- FullCalendar --}}
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function(){

  /* عناصر DOM */
  const el=document.getElementById('appointmentsCalendar');
  const fDoctor=document.getElementById('fDoctor');
  const fStatus=document.getElementById('fStatus');
  const fFrom=document.getElementById('fFrom');
  const fTo=document.getElementById('fTo');
  const applyBtn=document.getElementById('applyRange');
  const resetBtn=document.getElementById('resetRange');
  const exportXlsx=document.getElementById('exportXlsx');
  const printBtn=document.getElementById('printBtn');

  const rangeAlert = document.getElementById('rangeAlert');
  const rangeAlertMsg = document.getElementById('rangeAlertMsg');
  const showRangeAlert = (msg)=>{
    if(!rangeAlert) return;
    rangeAlertMsg.textContent = msg || 'الفترة كبيرة.';
    rangeAlert.style.display = 'block';
  };
  const hideRangeAlert = ()=>{
    if(!rangeAlert) return;
    rangeAlert.style.display = 'none';
  };

  /* Tooltip */
  const tip=document.createElement('div');
  tip.className='fc-tooltip';
  document.body.appendChild(tip);

  const showTip=(h,x,y)=>{ tip.innerHTML=h; tip.style.left=(x+12)+'px'; tip.style.top=(y+12)+'px'; tip.style.display='block';}
  const hideTip=()=> tip.style.display='none';

  /* Helpers */
  const statusClass=(s)=>{
    const k=String(s||'').toLowerCase();
    return {
      scheduled:'dot-scheduled',
      completed:'dot-completed',
      cancelled:'dot-cancelled',
      no_show:'dot-noshow',
      noshow:'dot-noshow'
    }[k]||'dot-scheduled';
  };

  const statusLabel=(s)=>{
    const k=String(s||'').toLowerCase();
    return ({
      scheduled:'محجوز',
      booked:'محجوز',
      confirmed:'مؤكّد',
      completed:'مكتمل',
      done:'مكتمل',
      cancelled:'ملغى',
      no_show:'لم يحضر',
      noshow:'لم يحضر'
    })[k] || s || 'محجوز';
  };

  const getName=(v)=> (typeof v==='object' && v!==null) ? (v.full_name||v.name||'-') : (v||'-');
  const getService=(v)=> (typeof v==='object' && v!==null) ? (v.name||'-') : (v||'-');

  /* URL التصدير */
  const buildExcelUrl=()=> {
    const p=new URLSearchParams({
      from:fFrom.value||'',
      to:fTo.value||'',
      doctor_id:fDoctor.value||'',
      status:fStatus.value||''
    });
    return "{{ route('reports.appointments.xlsx') }}?"+p.toString();
  };

  /* FullCalendar */
  const cal=new FullCalendar.Calendar(el,{
    locale:'ar',
    direction:'rtl',
    initialView:'dayGridMonth',
    height:'auto',
    dayMaxEvents:true,
    moreLinkText:n=>`+${n} أخرى`,

    headerToolbar:{
      start:'prev,next today',
      center:'title',
      end:'dayGridMonth,timeGridWeek,timeGridDay'
    },

    eventTimeFormat:{hour:'2-digit',minute:'2-digit',hour12:false},

    /* محتوى الحدث */
    eventContent:function(arg){
      const ep=arg.event.extendedProps||{};
      const status=ep.status||'scheduled';
      const dotClass=statusClass(status);
      const patient=getName(ep.patient||ep.patient_name);
      const doctor =getName(ep.doctor||ep.doctor_name);
      const service=getService(ep.service||ep.service_name);

      const start=arg.event.start, end=arg.event.end;
      const fmt=d=>d?d.toLocaleTimeString('ar-LY',{hour:'2-digit',minute:'2-digit',hour12:false}):'';

      const wrap=document.createElement('div');
      wrap.className='ev-row';

      const primary = patient && patient!=='-' ? patient : (arg.event.title||'موعد');

      wrap.innerHTML=`
        <span class="ev-dot ${dotClass}"></span>
        <span>${primary}</span>
        <span class="ev-badge">${statusLabel(status)}</span>
        ${start?`<span class="ev-time">${fmt(start)}${end?'–'+fmt(end):''}</span>`:''}
      `;

      const sub=document.createElement('div');
      sub.style.fontSize='12px';
      sub.style.opacity='0.9';
      sub.style.marginTop='2px';
      sub.textContent = `${service !== '-' ? service : ''}${(doctor && doctor!=='-' ) ? (' • '+doctor) : ''}`;
      wrap.appendChild(sub);

      return { domNodes:[wrap] };
    },

    eventDidMount:function(info){
      const ep=info.event.extendedProps||{};
      const s=String(ep.status||'').toLowerCase();
      const bg={
        scheduled:'var(--st-scheduled)',
        completed:'var(--st-completed)',
        cancelled:'var(--st-cancelled)',
        no_show:'var(--st-noshow)',
        noshow:'var(--st-noshow)'
      }[s] || 'var(--st-scheduled)';
      info.el.style.background=bg;
      info.el.style.borderColor=bg;
      info.el.style.color='#111';

      /* Tooltip */
      const patient=getName(ep.patient||ep.patient_name);
      const phone   =(typeof ep.patient==='object' && ep.patient)? (ep.patient.phone||'') : (ep.phone||'');
      const doctor  =getName(ep.doctor||ep.doctor_name);
      const service =getService(ep.service||ep.service_name);
      const notes   =ep.notes||'';
      const start   =info.event.start;
      const end     =info.event.end;
      const t=(d)=>d?d.toLocaleTimeString('ar-LY',{hour:'2-digit',minute:'2-digit',hour12:false}):'';

      const html=`
        <div style="text-align:right;direction:rtl">
          <div><b>المريض:</b> ${patient}</div>
          ${phone?`<div><b>الهاتف:</b> ${phone}</div>`:''}
          ${doctor&&doctor!=='-'?`<div><b>الطبيب:</b> ${doctor}</div>`:''}
          ${service&&service!=='-'?`<div><b>الخدمة:</b> ${service}</div>`:''}
          <div><b>الحالة:</b> ${statusLabel(ep.status)}</div>
          ${start?`<div><b>الوقت:</b> ${t(start)}${end?' – '+t(end):''}</div>`:''}
          ${notes?`<div style="margin-top:6px"><b>ملاحظات:</b> ${notes}</div>`:''}
        </div>
      `;
      const onEnter=(e)=>showTip(html,e.clientX,e.clientY);
      const onMove=(e)=>showTip(html,e.clientX,e.clientY);
      const onLeave=()=>hideTip();

      info.el.addEventListener('mouseenter',onEnter);
      info.el.addEventListener('mousemove',onMove);
      info.el.addEventListener('mouseleave',onLeave);
    },

    /* ✅ جلب الأحداث + handling 422 */
    events: async(range, success, failure)=>{
      try{
        hideRangeAlert();

        const params=new URLSearchParams({
          from:fFrom.value || range.startStr.slice(0,10),
          to:fTo.value   || range.endStr.slice(0,10),
          doctor_id:fDoctor.value || '',
          status:fStatus.value || ''
        }).toString();

        const res = await fetch("{{ route('appointments.calendar.api') }}?"+params);

        // ✅ لو Limit رجع 422 نطلع رسالة ونرجع events فاضية
        if(res.status === 422){
          let msg = 'الفترة كبيرة، رجاء اختاري فترة أصغر.';
          try{
            const err = await res.json();
            msg = err.message || msg;
          }catch(e){}
          showRangeAlert(msg);
          success([]); // مهم: نفرغ التقويم بدل ما يعلق
          return;
        }

        const data = await res.json();
        success(Array.isArray(data)?data:[]);
      }catch(e){
        failure(e);
      }
    },

    eventClick:function(e){
      window.location='/appointments/'+encodeURIComponent(e.event.id);
    }
  });

  cal.render();

  /* فلاتر */
  const refetch=()=> cal.refetchEvents();
  applyBtn.addEventListener('click',refetch);
  resetBtn.addEventListener('click',()=>{
    fFrom.value='';
    fTo.value='';
    hideRangeAlert();
    refetch();
  });
  fDoctor.addEventListener('change',refetch);
  fStatus.addEventListener('change',refetch);

  /* Excel */
  if(exportXlsx){
    exportXlsx.addEventListener('click',function(e){
      e.preventDefault();
      window.location = buildExcelUrl();
    });
  }

  /* Print */
  if(printBtn){
    printBtn.addEventListener('click',()=> window.print());
  }

});
</script>

@endsection
