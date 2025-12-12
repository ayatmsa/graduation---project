<!doctype html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="utf-8">
  <title>تنبيه بخصوص موعدك</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    /* ستايل بسيط متوافق مع أغلب عملاء البريد */
    body{margin:0;background:#f7f7f9;font-family:Tahoma, Arial, sans-serif;direction:rtl}
    .wrap{max-width:640px;margin:0 auto;padding:20px}
    .card{background:#ffffff;border:1px solid #eee;border-radius:10px;overflow:hidden}
    .header{background:#0b5db3;color:#fff;padding:16px 20px;font-weight:700}
    .content{padding:20px;color:#111827;line-height:1.8}
    .row{margin:6px 0}
    .k{display:inline-block;min-width:120px;color:#6b7280}
    .v{display:inline-block;font-weight:600}
    .pill{display:inline-block;background:#eaf3ff;color:#0b5db3;padding:2px 8px;border-radius:999px;font-size:12px}
    .footer{padding:14px 20px;color:#6b7280;background:#fafafa;border-top:1px solid #eee;font-size:12px}
    .btn{display:inline-block;text-decoration:none;padding:10px 14px;border-radius:8px;border:1px solid #0b5db3}
    .btn-primary{background:#0b5db3;color:#fff}
    .muted{color:#6b7280}
  </style>
</head>
<body>
  <div class="wrap">
    <div class="card">
      <div class="header">تنبيه بخصوص موعدك</div>

      <div class="content">
        <p>مرحبًا {{ $a->patient->full_name ?? 'عميلنا الكريم' }},</p>

        @php
          $dt      = optional($a->scheduled_at)->format('Y-m-d H:i');
          $doctor  = $a->doctor->full_name ?? 'الطبيب';
          $service = $a->service->name ?? 'خدمة';
          $status  = [
            'scheduled' => 'محجوز',
            'completed' => 'مكتمل',
            'cancelled' => 'ملغى',
            'no_show'   => 'لم يحضر',
          ][$a->status] ?? $a->status;
        @endphp

        <p>هذا تنبيه/تأكيد بخصوص موعدك الموضّح أدناه:</p>

        <div class="row">
          <span class="k">التاريخ والوقت:</span>
          <span class="v">{{ $dt ?: '—' }}</span>
        </div>
        <div class="row">
          <span class="k">الطبيب:</span>
          <span class="v">{{ $doctor }}</span>
        </div>
        <div class="row">
          <span class="k">الخدمة:</span>
          <span class="v">{{ $service }}</span>
        </div>
        <div class="row">
          <span class="k">حالة الموعد:</span>
          <span class="v"><span class="pill">{{ $status }}</span></span>
        </div>

        @if(!empty($a->notes))
          <div class="row" style="margin-top:10px">
            <div class="k" style="vertical-align:top">ملاحظات:</div>
            <div class="v" style="white-space:pre-line">{{ $a->notes }}</div>
          </div>
        @endif

        {{-- CTA اختياري: رابط للاتصال بالعيادة/تأكيد الحضور --}}
        @if(config('app.url'))
          <p style="margin-top:18px">
            <a class="btn btn-primary" href="{{ url('/') }}" target="_blank" rel="noopener">زيارة موقع العيادة</a>
            {{-- <a class="btn" href="{{ url('/appointments/'.$a->id) }}">عرض تفاصيل الموعد</a> --}}
          </p>
        @endif

        <p class="muted" style="margin-top:18px">
          لو الموعد لا يناسبك، نرجو الرد على هذه الرسالة أو التواصل معنا لإعادة الجدولة.
        </p>
      </div>

      <div class="footer">
        تم الإرسال من نظام إدارة العيادة — {{ config('app.name') }}
        <br>
        @if(config('mail.from.address'))
          المرسل: {{ config('mail.from.address') }}
        @endif
      </div>
    </div>
  </div>
</body>
</html>
