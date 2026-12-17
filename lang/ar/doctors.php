<?php

return [
    'model' => 'طبيب',
    'plural' => 'الأطباء',
    'sections' => [
        'details' => 'بيانات الطبيب',
        'working_hours' => 'مواعيد العمل',
    ],
    'fields' => [
        'name' => 'الاسم',
        'specialty' => 'التخصص',
        'phone' => 'رقم الهاتف',
        'is_active' => 'نشط',
        'handles_pregnancies' => 'متابعة الحمل',
        'services' => 'الخدمات',
        'day' => 'اليوم',
        'start_time' => 'من',
        'end_time' => 'إلى',
    ],
    'specialty_suggestions' => ['أمراض النساء والتوليد', 'طب الأطفال'],
    'is_active_helper' => 'الطبيب غير النشط لا يمكن الحجز له، ويظل سجله محفوظًا.',
    'working_hours_description' => 'فترات العمل الأسبوعية. أضف أكثر من فترة لليوم نفسه عند وجود فترتين (صباحية ومسائية مثلًا).',
    'add_shift' => 'إضافة فترة',
    'no_services' => 'لا توجد خدمات بعد',
    'no_schedule' => 'لم تُحدد مواعيد عمل: لا يمكن الحجز لهذا الطبيب.',
    'handles_pregnancies_helper' => 'يُظهر سجلات الحمل وأدوات المتابعة لهذا الطبيب (مثل طبيب النساء والتوليد).',
];
