<!doctype html><html dir="rtl" lang="ar"><body>
  <h3>تحديث الموعد</h3>
  <p>تم تعديل موعدك إلى <b>{{ optional($a->scheduled_at)->format('Y-m-d H:i') }}</b>.</p>
  <p>الطبيب: {{ $a->doctor->full_name ?? '-' }} • الخدمة: {{ $a->service->name ?? '-' }}</p>
</body></html>
