@extends('layouts.dashboard_app')
@section('title','إدارة مواعيد المرضى')

@section('content')
<style>
  .action-group{display:flex;flex-wrap:wrap;gap:6px;justify-content:center}
  .action-btn{min-width:80px;font-size:13px;padding:5px 10px;border-radius:6px}
  .table-responsive{display:block;width:100%;overflow-x:auto;white-space:nowrap}
  .notice{display:inline-block;padding:2px 8px;border-radius:10px;font-weight:700}
  .badge{display:inline-block;padding:4px 8px;border-radius:8px;font-weight:700;font-size:12px}
  .badge-scheduled{background:#dbeafe;color:#111}
  .badge-completed{background:#dcfce7;color:#111}
  .badge-cancelled{background:#fee2e2;color:#111}
  .badge-noshow{background:#e5e7eb;color:#111}
</style>

<div class="container-fluid">
  <div class="pull-right">
    <a class="btn btn-primary" href="{{ route('appointments.index') }}">
      <i class="fa fa-list"></i> قائمة المواعيد
    </a>

    @if(isset($patient) && $patient)
      @can('medical-record-list')
        <a class="btn btn-outline-primary" style="margin-inline-start:6px"
           href="{{ route('patients.dentalChart', encrypt($patient->id)) }}">🦷 مخطط الأسنان</a>
      @endcan
    @endif
  </div>
</div>

<br><br>

{{-- البحث --}}
<div class="row small-spacing">
  <div class="col-lg-10 col-xs-12">
    <div class="box-content card white">
      <h3 class="box-title"><i class="fa fa-search"></i> بحث عن مريض</h3>
      <div class="card-content">
        <form method="GET" action="{{ route('appointments.manageByPatient') }}">
          <div class="row">
            <div class="col-md-9">
              <div class="form-group">
                <label>اسم المريض أو رقم الهاتف</label>
                <input type="text" name="q" class="form-control"
                       value="{{ $query }}"
                       placeholder="اكتب الاسم أو الهاتف">
              </div>
            </div>
            <div class="col-md-3" style="margin-top:22px;">
              <button type="submit" class="btn btn-info btn-block">
                <i class="fa fa-search"></i> بحث
              </button>
            </div>
          </div>
        </form>

        @if($query && !$patient)
          <div class="alert alert-warning" style="margin-top:15px;">
            لم يتم العثور على مريض يطابق (<strong>{{ $query }}</strong>).
          </div>
        @endif
      </div>
    </div>
  </div>
</div>

@if($patient)
  {{-- بيانات المريض + إضافة موعد --}}
  <div class="row small-spacing">
    <div class="col-lg-10 col-xs-12">
      <div class="box-content card white">
        <h3 class="box-title"><i class="fa fa-user"></i> بيانات المريض</h3>

        <div class="text-right" style="margin:8px 0 4px;">
          @can('medical-record-list')
            <a class="btn btn-outline-primary"
               href="{{ route('patients.dentalChart', encrypt($patient->id)) }}">🦷 مخطط الأسنان</a>
          @endcan
        </div>

        <div class="card-content">
          <div class="row">
            <div class="col-md-6">
              <div class="row">
                <div class="col-xs-4"><strong>الاسم:</strong></div>
                <div class="col-xs-8">{{ $patient->full_name }}</div>
              </div>
            </div>
            <div class="col-md-3">
              <div class="row">
                <div class="col-xs-5"><strong>الهاتف:</strong></div>
                <div class="col-xs-7">{{ $patient->phone ?? '-' }}</div>
              </div>
            </div>
            <div class="col-md-3">
              <div class="row">
                <div class="col-xs-5"><strong>الحالة:</strong></div>
                <div class="col-xs-7">
                  @if($patient->active)
                    <span class="notice" style="background:#e7f9ef">مفعل</span>
                  @else
                    <span class="notice" style="background:#ffecec">معطل</span>
                  @endif
                </div>
              </div>
            </div>
          </div>

          @can('appointment-create')
          <hr>
          <h4 class="text-primary">إضافة موعد جديد لهذا المريض</h4>

          <form id="appointmentAddForm"
                method="POST"
                action="{{ route('appointments.storeForPatient', $patient->id) }}">
            @csrf

            <div class="row">
              {{-- ✅ الخدمة (مع data-duration) --}}
              <div class="col-md-4">
                <div class="form-group">
                  <label>الخدمة / العلاج</label>
                  <select name="service_id" class="form-control" id="serviceSelect">
                    <option value="">-- اختر الخدمة (اختياري) --</option>
                    @foreach($services as $service)
                      <option
                        value="{{ $service->id }}"
                        data-duration="{{ (int)($service->default_duration_minutes ?? 30) }}"
                        {{ old('service_id')==$service->id?'selected':'' }}
                      >
                        {{ $service->name }}
                      </option>
                    @endforeach
                  </select>
                  @error('service_id')<span class="text-danger">{{ $message }}</span>@enderror
                </div>
              </div>

              {{-- التاريخ --}}
              <div class="col-md-4">
                <div class="form-group">
                  <label>تاريخ الموعد <span class="text-danger">*</span></label>
                  <input type="date" name="date" id="dateInput" class="form-control" value="{{ old('date') }}">
                  @error('date')<span class="text-danger">{{ $message }}</span>@enderror
                </div>
              </div>

              {{-- ✅ المدة --}}
              <div class="col-md-4">
                <div class="form-group">
                  <label>المدة (دقيقة)</label>
                  <input type="number"
                         name="duration_minutes"
                         id="durationInput"
                         class="form-control"
                         value="{{ old('duration_minutes',30) }}"
                         min="10" max="480">
                  @error('duration_minutes')<span class="text-danger">{{ $message }}</span>@enderror
                </div>
              </div>
            </div>

            <div class="row">
              {{-- ✅ الطبيب (يتعبّى حسب التاريخ) --}}
              <div class="col-md-6">
                <div class="form-group">
                  <label>الطبيب <span class="text-danger">*</span></label>
                  <select name="doctor_id" class="form-control" id="doctorSelect">
                    <option value="">-- اختر الطبيب --</option>
                  </select>
                  <small class="text-muted">اختر التاريخ أولاً ليتم عرض الدكاترة المتاحين.</small>
                  @error('doctor_id')<span class="text-danger">{{ $message }}</span>@enderror
                </div>
              </div>

              {{-- ✅ الوقت (Slots) --}}
              <div class="col-md-6">
                <div class="form-group">
                  <label>الوقت المتاح <span class="text-danger">*</span></label>
                  <select name="slot_start" class="form-control" id="slotSelect">
                    <option value="">-- اختر الوقت المتاح --</option>
                  </select>
                  <small class="text-muted">الأوقات تُعرض حسب دوام الطبيب والمواعيد الموجودة.</small>
                  @error('slot_start')<span class="text-danger">{{ $message }}</span>@enderror
                </div>
              </div>
            </div>

            <div class="form-group">
              <label>ملاحظات (اختياري)</label>
              <textarea name="notes" class="form-control" rows="2"
                        placeholder="تفاصيل إضافية">{{ old('notes') }}</textarea>
              @error('notes')<span class="text-danger">{{ $message }}</span>@enderror
            </div>

            {{-- جدول مواعيد الطبيب في اليوم المختار --}}
            <div class="form-group">
              <label class="text-primary">مواعيد الطبيب في هذا اليوم</label>
              <div id="doctor-day-schedule-empty" class="text-muted">اختر الطبيب والتاريخ لعرض مواعيده.</div>
              <div id="doctor-day-schedule-box" style="display:none; margin-top:10px;">
                <div class="table-responsive">
                  <table class="table table-bordered table-striped">
                    <thead>
                      <tr><th>#</th><th>المريض</th><th>من</th><th>إلى</th><th>الحالة</th></tr>
                    </thead>
                    <tbody id="doctor-day-schedule-body"></tbody>
                  </table>
                </div>
              </div>
            </div>

            <button type="submit" class="btn btn-success" id="submitBtn">
              <i class="fa fa-check-circle"></i> إضافة الموعد
            </button>
          </form>
          @endcan

        </div>
      </div>
    </div>
  </div>

  {{-- مواعيد المريض --}}
  <div class="row small-spacing">
    <div class="col-lg-10 col-xs-12">
      <div class="box-content card white">
        <h3 class="box-title"><i class="fa fa-calendar"></i> مواعيد هذا المريض</h3>
        <div class="card-content">
          @if($appointments->isEmpty())
            <p class="text-muted text-center">لا توجد مواعيد لهذا المريض.</p>
          @else
            <div class="table-responsive">
              <table class="table table-striped table-bordered">
                <thead class="bg-primary text-white">
                  <tr>
                    <th>#</th>
                    <th>الطبيب</th>
                    <th>الخدمة</th>
                    <th>التاريخ</th>
                    <th>الوقت</th>
                    <th>المدة</th>
                    <th>الحالة</th>
                    <th>إجراءات</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($appointments as $index => $appointment)
                    @php
                      $map = [
                        'scheduled'=>['محجوز','badge-scheduled'],
                        'completed'=>['مكتمل','badge-completed'],
                        'cancelled'=>['ملغى','badge-cancelled'],
                        'no_show'  =>['لم يحضر','badge-noshow'],
                      ];
                      [$sTxt,$sBadge] = $map[$appointment->status] ?? [$appointment->status,'badge-scheduled'];
                    @endphp
                    <tr>
                      <td>{{ $index + 1 }}</td>
                      <td>{{ $appointment->doctor?->full_name ?? '-' }}</td>
                      <td>{{ $appointment->service?->name ?? '-' }}</td>
                      <td>{{ $appointment->scheduled_at?->format('Y-m-d') }}</td>
                      <td>{{ $appointment->scheduled_at?->format('H:i') }}</td>
                      <td>{{ $appointment->duration_minutes }} دقيقة</td>
                      <td><span class="badge {{ $sBadge }}">{{ $sTxt }}</span></td>
                      <td>
                        <div class="action-group">
                          @can('appointment-edit')
                            <a href="{{ route('appointments.edit', encrypt($appointment->id)) }}"
                               class="btn btn-primary btn-sm action-btn">تعديل</a>
                          @endcan

                          @can('appointment-edit')
                            @if($appointment->status !== 'cancelled')
                              <form action="{{ route('appointments.cancel', encrypt($appointment->id)) }}"
                                    method="POST" class="d-inline cancel-form">
                                @csrf
                                <input type="hidden" name="cancel_reason">
                                <button type="button"
                                        class="btn btn-warning btn-sm action-btn cancel-btn"
                                        data-id="{{ $appointment->id }}">
                                  إلغاء
                                </button>
                              </form>
                            @endif
                          @endcan

                          @can('appointment-delete')
                            <form action="{{ route('appointments.destroy', encrypt($appointment->id)) }}"
                                  method="POST" class="d-inline delete-form">
                              @csrf @method('DELETE')
                              <button type="button"
                                      class="btn btn-danger btn-sm action-btn delete-btn"
                                      data-id="{{ $appointment->id }}">
                                حذف
                              </button>
                            </form>
                          @endcan

                          @can('medical-record-list')
                            <a href="{{ route('patients.dentalChart', encrypt($patient->id)) }}"
                               class="btn btn-outline-primary btn-sm action-btn">🦷 مخطط</a>
                          @endcan
                        </div>
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endif
        </div>
      </div>
    </div>
  </div>
@endif

<script>
document.addEventListener('DOMContentLoaded',function(){

  const addForm        = document.getElementById('appointmentAddForm');
  const serviceSelect  = document.getElementById('serviceSelect');
  const durationInput  = document.getElementById('durationInput');
  const doctorSelect   = document.getElementById('doctorSelect');
  const dateInput      = document.getElementById('dateInput');
  const slotSelect     = document.getElementById('slotSelect');
  const submitBtn      = document.getElementById('submitBtn');

  const doctorScheduleUrl    = "{{ route('appointments.doctorSchedule') }}";
  const availableDoctorsUrl  = "{{ route('appointments.availableDoctors') }}";
  const availableSlotsUrl    = "{{ route('appointments.availableSlots') }}";

  const scheduleBox   = document.getElementById('doctor-day-schedule-box');
  const scheduleBody  = document.getElementById('doctor-day-schedule-body');
  const scheduleEmpty = document.getElementById('doctor-day-schedule-empty');

  function setSubmitDisabled(disabled){
    if(!submitBtn) return;
    submitBtn.disabled = !!disabled;
  }

  /* ✅ AUTO DURATION FROM SERVICE */
  function applyServiceDuration(){
    if(!serviceSelect || !durationInput) return;
    const opt = serviceSelect.options[serviceSelect.selectedIndex];
    const dur = opt ? parseInt(opt.getAttribute('data-duration') || '0', 10) : 0;

    if (!durationInput.dataset.touched) {
      if(dur > 0) durationInput.value = dur;
    }
  }

  if(durationInput){
    durationInput.addEventListener('input', () => {
      durationInput.dataset.touched = '1';
    });
  }

  if(serviceSelect){
    serviceSelect.addEventListener('change', () => {
      if(durationInput) durationInput.dataset.touched = '';
      applyServiceDuration();
      loadAvailableDoctors();
    });
    applyServiceDuration();
  }

  function resetDoctorsAndSlots(){
    if(doctorSelect) doctorSelect.innerHTML = `<option value="">-- اختر الطبيب --</option>`;
    if(slotSelect)   slotSelect.innerHTML   = `<option value="">-- اختر الوقت المتاح --</option>`;
    scheduleBox.style.display='none';
    scheduleEmpty.style.display='block';
    scheduleEmpty.textContent='اختر الطبيب والتاريخ لعرض مواعيده.';
    setSubmitDisabled(false);
  }

  /* ✅ Load Doctors by date (and duration) */
  async function loadAvailableDoctors(){
    resetDoctorsAndSlots();

    const dateVal   = dateInput?.value;
    const duration  = parseInt(durationInput?.value || '30', 10);

    if(!dateVal) return;

    setSubmitDisabled(true);

    try{
      const url  = `${availableDoctorsUrl}?date=${encodeURIComponent(dateVal)}&duration=${encodeURIComponent(duration)}`;
      const resp = await fetch(url, {cache:'no-store'});
      const data = await resp.json();

      if(data.success && data.doctors && data.doctors.length){
        data.doctors.forEach(d=>{
          const opt = document.createElement('option');
          opt.value = d.id;
          opt.textContent = d.full_name;
          doctorSelect.appendChild(opt);
        });
      }else{
        const opt = document.createElement('option');
        opt.value = '';
        opt.textContent = 'لا يوجد أطباء متاحين في هذا التاريخ';
        doctorSelect.appendChild(opt);
      }
    }catch(e){
      console.error(e);
      const opt = document.createElement('option');
      opt.value = '';
      opt.textContent = 'تعذّر تحميل الدكاترة';
      doctorSelect.appendChild(opt);
    }finally{
      setSubmitDisabled(false);
    }
  }

  /* ✅ Load Slots by doctor + date + duration */
  async function loadAvailableSlots(){
    if(slotSelect) slotSelect.innerHTML = `<option value="">-- اختر الوقت المتاح --</option>`;

    const doctorId = doctorSelect?.value;
    const dateVal  = dateInput?.value;
    const duration = parseInt(durationInput?.value || '30', 10);

    scheduleBox.style.display='none';
    scheduleEmpty.style.display='block';
    scheduleEmpty.textContent='اختر الطبيب والتاريخ لعرض مواعيده.';

    if(!doctorId || !dateVal) return;

    setSubmitDisabled(true);

    try{
      const url  = `${availableSlotsUrl}?doctor_id=${encodeURIComponent(doctorId)}&date=${encodeURIComponent(dateVal)}&duration=${encodeURIComponent(duration)}&step=15`;
      const resp = await fetch(url, {cache:'no-store'});
      const data = await resp.json();

      if(data.success && data.slots && data.slots.length){
        data.slots.forEach(s=>{
          const opt = document.createElement('option');
          opt.value = s.start_time;      // will post as slot_start
          opt.textContent = s.label;     // "10:00 - 10:30"
          slotSelect.appendChild(opt);
        });
      }else{
        const opt = document.createElement('option');
        opt.value = '';
        opt.textContent = 'لا توجد أوقات متاحة';
        slotSelect.appendChild(opt);
      }

      // update doctor day schedule table
      await loadDoctorDaySchedule();

    }catch(e){
      console.error(e);
      const opt = document.createElement('option');
      opt.value = '';
      opt.textContent = 'تعذّر تحميل الأوقات';
      slotSelect.appendChild(opt);
    }finally{
      setSubmitDisabled(false);
    }
  }

  /* Load Doctor Day Schedule table */
  async function loadDoctorDaySchedule(){
    const doctorId = doctorSelect?.value;
    const dateVal  = dateInput?.value;

    if(!doctorId || !dateVal){
      scheduleBox.style.display='none';
      scheduleEmpty.style.display='block';
      scheduleEmpty.textContent='اختر الطبيب والتاريخ لعرض مواعيده.';
      return;
    }

    try{
      const resp = await fetch(doctorScheduleUrl+`?doctor_id=${doctorId}&date=${dateVal}`, {cache:'no-store'});
      const data = await resp.json();
      scheduleBody.innerHTML='';

      if(!data.success || !data.appointments || !data.appointments.length){
        scheduleBox.style.display='none';
        scheduleEmpty.style.display='block';
        scheduleEmpty.textContent='لا توجد مواعيد لهذا اليوم.';
        return;
      }

      data.appointments.forEach((a,idx)=>{
        let statusText=a.status;
        if(a.status==='scheduled')statusText='محجوز';
        else if(a.status==='completed')statusText='مكتمل';
        else if(a.status==='no_show')statusText='لم يحضر';
        else if(a.status==='cancelled')statusText='ملغى';

        const tr=document.createElement('tr');
        tr.innerHTML=`<td>${idx+1}</td><td>${a.patient}</td><td>${a.start_time}</td><td>${a.end_time}</td><td>${statusText}</td>`;
        scheduleBody.appendChild(tr);
      });

      scheduleEmpty.style.display='none';
      scheduleBox.style.display='block';

    }catch(e){
      console.error(e);
      scheduleBox.style.display='none';
      scheduleEmpty.style.display='block';
      scheduleEmpty.textContent='تعذّر التحميل.';
    }
  }

  // events
  if(dateInput) dateInput.addEventListener('change', loadAvailableDoctors);
  if(durationInput) durationInput.addEventListener('input', loadAvailableDoctors);
  if(doctorSelect) doctorSelect.addEventListener('change', loadAvailableSlots);

  // Optional: confirm submit (SweetAlert)
  if(addForm){
    addForm.addEventListener('submit', function(e){
      const doctorId = doctorSelect?.value;
      const dateVal  = dateInput?.value;
      const slotVal  = slotSelect?.value;

      if(!doctorId || !dateVal || !slotVal){
        e.preventDefault();
        if(window.Swal){
          Swal.fire({
            title:'البيانات ناقصة',
            text:'الرجاء اختيار التاريخ والطبيب والوقت المتاح.',
            icon:'warning',
            confirmButtonText:'حسناً'
          });
        }
        return;
      }

      if(window.Swal){
        e.preventDefault();
        Swal.fire({
          title:'تأكيد الحجز',
          text:'هل تريد إضافة الموعد؟',
          icon:'question',
          showCancelButton:true,
          confirmButtonText:'نعم، حجز',
          cancelButtonText:'إلغاء',
          confirmButtonColor:'#28a745',
          cancelButtonColor:'#6c757d'
        }).then(r=>{ if(r.isConfirmed) addForm.submit(); });
      }
    });
  }

  // cancel + delete (your old code)
  document.querySelectorAll('.cancel-btn').forEach(btn=>{
    btn.addEventListener('click',e=>{
      e.preventDefault();
      const form=btn.closest('.cancel-form');
      const hidden=form.querySelector('input[name="cancel_reason"]');
      if(window.Swal){
        Swal.fire({
          title:'إلغاء الموعد',
          text:'سبب الإلغاء (اختياري):',
          input:'text',
          showCancelButton:true,
          confirmButtonText:'تأكيد',
          cancelButtonText:'رجوع',
          confirmButtonColor:'#f0ad4e',
          cancelButtonColor:'#6c757d',
        }).then(r=>{ if(r.isConfirmed){ hidden.value=r.value||''; form.submit(); }});
      }else{
        form.submit();
      }
    });
  });

  document.querySelectorAll('.delete-btn').forEach(btn=>{
    btn.addEventListener('click',e=>{
      e.preventDefault();
      const form=btn.closest('.delete-form');
      const id=btn.dataset.id;
      if(window.Swal){
        Swal.fire({
          title:'حذف نهائي',
          text:`هل تريد حذف (${id})؟`,
          icon:'warning',
          showCancelButton:true,
          confirmButtonText:'حذف',
          cancelButtonText:'إلغاء',
          confirmButtonColor:'#d33',
          cancelButtonColor:'#3085d6'
        }).then(r=>{ if(r.isConfirmed) form.submit(); });
      }else{
        form.submit();
      }
    });
  });

});
</script>
@endsection
