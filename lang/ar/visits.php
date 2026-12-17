<?php

return [
    'model' => 'زيارة',
    'plural' => 'الزيارات',
    'history' => 'سجل الزيارات',
    'fields' => [
        'date' => 'التاريخ',
        'doctor' => 'الطبيب',
        'visit_type' => 'نوع الزيارة',
        'status' => 'الحالة',
        'notes' => 'ملاحظات الكشف',
        'durations' => 'التوقيت',
    ],
    'statuses' => [
        'in_progress' => 'جارية',
        'completed' => 'مكتملة',
    ],
    'types' => [
        'new_consultation' => 'كشف جديد',
        'follow_up' => 'متابعة',
    ],
    'notifications' => [
        'saved' => 'تم حفظ الملاحظات',
    ],
];
