<?php

return [
    // مهلة السماح بعد "نهاية" الموعد (بالدقائق)
    'no_show_grace_minutes' => (int) env('APPOINTMENT_NO_SHOW_GRACE', 15),

    // الحالات التي تعتبر "نشِطة" وقابلة للتحويل إلى no_show
    'active_statuses' => ['scheduled'],

    // استثناء المواعيد التي لها MedicalRecord (زيارة تمت غالبًا)
    'no_show_skip_if_has_record' => true,
];
