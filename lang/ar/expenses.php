<?php

return [
    'model' => 'مصروف',
    'plural' => 'المصروفات',
    'uncategorized' => 'بدون تصنيف',
    'category_suggestions' => ['إيجار', 'رواتب', 'كهرباء ومياه', 'مستلزمات طبية', 'صيانة', 'نظافة'],
    'fields' => [
        'description' => 'الوصف',
        'amount' => 'المبلغ',
        'category' => 'التصنيف',
        'date' => 'التاريخ',
        'payment_method' => 'طريقة الدفع',
        'notes' => 'ملاحظات',
        'created_by' => 'سجّله',
    ],
];
