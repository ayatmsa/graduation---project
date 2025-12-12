<!doctype html><html dir="rtl" lang="ar"><body>
  <h3>تأكيد الموعد</h3>
  <p>تم حجز موعدك بتاريخ <b>{{ optional($a->scheduled_at)->format('Y-m-d H:i') }}</b>.</p>
  <p>الطبيب: {{ $a->doctor->full_name ?? '-' }} • الخدمة: {{ $a->service->name ?? '-' }}</p>
  <p>شكرًا لاختياركم عيادتنا.</p>
</body></html>
