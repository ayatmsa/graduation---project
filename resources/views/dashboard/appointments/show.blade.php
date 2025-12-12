@extends('layouts.dashboard_app')
@section('title','عرض بيانات موعد')

@section('content')
<style>
  .kv{display:flex;gap:6px;align-items:center;margin-bottom:6px}
  .kv .k{min-width:110px;font-weight:600}
  .badge{display:inline-block;padding:4px 8px;border-radius:8px;font-weight:700;font-size:12px}
  .badge-scheduled{background:#e8f1ff}
  .badge-completed{background:#e7f9ef}
  .badge-cancelled{background:#ffecec}
  .badge-noshow{background:#f2f2f2}
</style>

<div class="container-fluid">
  <div class="pull-right" style="display:flex;gap:8px;flex-wrap:wrap">
    <a class="btn btn-primary" href="{{ route('appointments.index') }}">الرجوع لقائمة المواعيد</a>

    @can('medical-record-list')
      <a class="btn btn-outline-primary" href="{{ route('patients.dentalChart', encrypt($appointment->patient->id)) }}">🦷 مخطط الأسنان</a>
    @endcan

    @can('appointment-edit')
      <a class="btn btn-info" href="{{ route('appointments.edit', encrypt($appointment->id)) }}">تعديل</a>
    @endcan

    @can('medical-record-create')
      <a class="btn btn-success" href="{{ route('medical-records.create', ['appointment_id'=>$appointment->id]) }}">
        <i class="fa fa-file-medical"></i> إضافة سجل طبي
      </a>
    @endcan

    {{-- زر الإشعار الفوري (Quick Notify) --}}
    @can('appointment-edit')
      <button id="quickNotifyBtn" class="btn btn-warning">
        <i class="fa fa-paper-plane"></i> إشعار فوري (SMS/Email)
      </button>
    @endcan
  </div>
</div>
<br><br>

<div class="row small-spacing">
  <div class="col-lg-10 col-xs-12">
    {{-- بيانات المريض --}}
    <div class="box-content card">
      <h3 class="box-title"><i class="fa fa-user"></i> بيانات المريض</h3>
      <div class="card-content">
        <div class="row">
          <div class="col-md-6">
            <div class="kv"><div class="k">الاسم:</div><div class="v">{{ $appointment->patient?->full_name ?? '-' }}</div></div>
          </div>
          <div class="col-md-3">
            <div class="kv"><div class="k">الهاتف:</div><div class="v">{{ $appointment->patient?->phone ?? '-' }}</div></div>
          </div>
          <div class="col-md-3">
            <div class="kv">
              <div class="k">حالة الملف:</div>
              <div class="v">
                @if(optional($appointment->patient)->active)
                  <span class="badge" style="background:#e7f9ef">مفعل</span>
                @else
                  <span class="badge" style="background:#ffecec">معطل</span>
                @endif
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    {{-- تفاصيل الموعد --}}
    <div class="box-content card">
      <h3 class="box-title"><i class="fa fa-calendar"></i> تفاصيل الموعد</h3>
      <div class="card-content">
        @php
          $map = [
            'scheduled'=>['محجوز','badge-scheduled'],
            'completed'=>['مكتمل','badge-completed'],
            'cancelled'=>['ملغى','badge-cancelled'],
            'no_show'  =>['لم يحضر','badge-noshow'],
          ];
          [$sTxt,$sBadge] = $map[$appointment->status] ?? [$appointment->status,'badge-scheduled'];
        @endphp

        <div class="row">
          <div class="col-md-6"><div class="kv"><div class="k">الطبيب:</div><div class="v">{{ $appointment->doctor?->full_name ?? '-' }}</div></div></div>
          <div class="col-md-6"><div class="kv"><div class="k">الخدمة:</div><div class="v">{{ $appointment->service?->name ?? '-' }}</div></div></div>

          <div class="col-md-4" style="margin-top:10px;"><div class="kv"><div class="k">التاريخ:</div><div class="v">{{ $appointment->scheduled_at?->format('Y-m-d') }}</div></div></div>
          <div class="col-md-4" style="margin-top:10px;"><div class="kv"><div class="k">الوقت:</div><div class="v">{{ $appointment->scheduled_at?->format('H:i') }}</div></div></div>
          <div class="col-md-4" style="margin-top:10px;"><div class="kv"><div class="k">المدة:</div><div class="v">{{ $appointment->duration_minutes }} دقيقة</div></div></div>

          <div class="col-md-4" style="margin-top:10px;"><div class="kv"><div class="k">الحالة:</div><div class="v"><span class="badge {{ $sBadge }}">{{ $sTxt }}</span></div></div></div>

          @if($appointment->status === 'cancelled' && $appointment->cancel_reason)
            <div class="col-md-8" style="margin-top:10px;">
              <div class="kv"><div class="k">سبب الإلغاء:</div><div class="v">{{ $appointment->cancel_reason }}</div></div>
            </div>
          @endif

          @if($appointment->status === 'no_show' && $appointment->no_show_reason)
            <div class="col-md-8" style="margin-top:10px;">
              <div class="kv"><div class="k">سبب عدم الحضور:</div><div class="v">{{ $appointment->no_show_reason }}</div></div>
            </div>
          @endif

          <div class="col-md-12" style="margin-top:10px;">
            <div class="kv"><div class="k">ملاحظات:</div><div class="v">{{ $appointment->notes ?: 'لا توجد ملاحظات.' }}</div></div>
          </div>

          <div class="col-md-6" style="margin-top:10px;"><div class="kv"><div class="k">تمّ الحجز بواسطة:</div><div class="v">{{ $appointment->creator?->username ?? $appointment->creator?->name ?? '-' }}</div></div></div>

          @if($appointment->canceller)
            <div class="col-md-6" style="margin-top:10px;"><div class="kv"><div class="k">ألغاه:</div><div class="v">{{ $appointment->canceller->username ?? $appointment->canceller->name ?? '-' }}</div></div></div>
          @endif

          <div class="col-md-6" style="margin-top:10px;"><div class="kv"><div class="k">تاريخ الإنشاء:</div><div class="v">{{ $appointment->created_at?->format('Y-m-d H:i') }}</div></div></div>

          @if($appointment->updated_at)
            <div class="col-md-6" style="margin-top:10px;"><div class="kv"><div class="k">آخر تحديث:</div><div class="v">{{ $appointment->updated_at->format('Y-m-d H:i') }}</div></div></div>
          @endif

          @if($appointment->rescheduled_at)
            <div class="col-md-6" style="margin-top:10px;"><div class="kv"><div class="k">أعيدت الجدولة:</div><div class="v">{{ $appointment->rescheduled_at->format('Y-m-d H:i') }}</div></div></div>
            <div class="col-md-6" style="margin-top:10px;"><div class="kv"><div class="k">بواسطة:</div><div class="v">{{ $appointment->rescheduler?->username ?? $appointment->rescheduler?->name ?? '-' }}</div></div></div>
          @endif
        </div>
      </div>
    </div>
  </div>
</div>

{{-- SweetAlert2 (لو مش موجود باللايアウト) --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

@can('appointment-edit')
<script>
document.addEventListener('DOMContentLoaded', function(){
  const btn = document.getElementById('quickNotifyBtn');
  if(!btn) return;

  btn.addEventListener('click', async function(){
    const { value: formValues } = await Swal.fire({
      title: 'إشعار فوري',
      html: `
        <div style="text-align:right;direction:rtl">
          <div class="mb-2">
            <label class="form-label">القناة</label>
            <select id="qn_channel" class="swal2-select">
              <option value="both">SMS + Email</option>
              <option value="sms">SMS فقط</option>
              <option value="email">Email فقط</option>
            </select>
          </div>
          <div class="mb-2">
            <label class="form-label">العنوان (Email)</label>
            <input id="qn_subject" class="swal2-input" placeholder="تنبيه بخصوص موعدك">
          </div>
          <div class="mb-2">
            <label class="form-label">النص (SMS/Email)</label>
            <textarea id="qn_message" class="swal2-textarea" rows="4" placeholder="نص قصير واضح للرسالة..."></textarea>
          </div>
        </div>
      `,
      focusConfirm: false,
      showCancelButton: true,
      confirmButtonText: 'إرسال الآن',
      cancelButtonText: 'إلغاء',
      preConfirm: () => {
        const channel = document.getElementById('qn_channel').value;
        const subject = document.getElementById('qn_subject').value.trim();
        const message = document.getElementById('qn_message').value.trim();
        return { channel, subject, message };
      }
    });

    if(!formValues) return;

    try{
      const url = "{{ route('appointments.notifyNow', encrypt($appointment->id)) }}";
      const res = await fetch(url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}'
        },
        body: JSON.stringify(formValues)
      });

      const json = await res.json();
      if(!res.ok || !json.ok){
        Swal.fire({ icon:'error', title:'فشل الإرسال', text: json.msg || 'تحقق من بيانات المريض.' });
      }else{
        Swal.fire({ icon:'success', title:'تمت الجدولة', text: 'تم إرسال الطلب إلى طوابير المعالجة.' });
      }

    }catch(e){
      console.error(e);
      Swal.fire({ icon:'error', title:'خطأ غير متوقع', text:'يرجى المحاولة مجددًا.' });
    }
  });
});
</script>
@endcan
@endsection
