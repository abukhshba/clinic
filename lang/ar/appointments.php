<?php

return [
    'model' => 'موعد',
    'plural' => 'المواعيد',
    'search_placeholder' => 'ابحث باسم المريض أو رقم الهاتف',
    'patient_search_prompt' => 'اكتب رقم الهاتف أو الاسم',
    'fields' => [
        'patient' => 'المريض',
        'doctor' => 'الطبيب',
        'date' => 'التاريخ',
        'time' => 'الوقت',
        'start_time' => 'وقت البداية',
        'end_time' => 'وقت النهاية',
        'status' => 'الحالة',
        'notes' => 'ملاحظات',
        'created_by' => 'حجز بواسطة',
        'created_at' => 'وقت الحجز',
    ],
    'statuses' => [
        'booked' => 'محجوز',
        'checked_in' => 'وصل',
        'cancelled' => 'ملغي',
        'no_show' => 'لم يحضر',
    ],
    'tabs' => [
        'today' => 'اليوم',
        'upcoming' => 'القادمة',
        'past' => 'السابقة',
        'all' => 'الكل',
    ],
    'actions' => [
        'book' => 'حجز موعد',
        'cancel' => 'إلغاء الموعد',
        'mark_no_show' => 'تسجيل عدم الحضور',
    ],
    'notifications' => [
        'updated' => 'تم تحديث الموعد',
    ],
    'hints' => [
        'working_hours' => 'مواعيد العمل يوم :day: :hours',
        'day_off' => 'الطبيب لا يعمل يوم :day.',
    ],
    'errors' => [
        'end_before_start' => 'وقت النهاية يجب أن يكون بعد وقت البداية.',
        'doctor_missing' => 'الطبيب المختار غير موجود.',
        'doctor_inactive' => ':doctor غير نشط ولا يمكن الحجز له.',
        'outside_working_hours' => ':doctor لا يعمل في هذا الوقت. راجع مواعيد عمل الطبيب.',
        'conflict' => ':doctor لديه موعد آخر في :time (:patient).',
    ],
];
