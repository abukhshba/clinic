<?php

return [
    'model' => 'دفعة',
    'plural' => 'المدفوعات',
    'paid_in_full' => 'مدفوع',
    'partly_paid' => 'مدفوع :paid · متبقٍ :balance',
    'balance_line' => 'المطلوب :charged · المدفوع :paid · المتبقي :balance',
    'fields' => [
        'paid_at' => 'وقت الدفع',
        'patient' => 'المريض',
        'doctor' => 'الطبيب',
        'service' => 'الخدمة',
        'amount' => 'المبلغ',
        'payment_method' => 'طريقة الدفع',
        'received_by' => 'سجّلها',
        'type' => 'النوع',
        'notes' => 'ملاحظات',
    ],
    'types' => [
        'payment' => 'دفعة',
        'refund' => 'استرداد',
    ],
    'actions' => [
        'collect' => 'تحصيل مبلغ',
    ],
    'notifications' => [
        'recorded' => 'تم تسجيل الدفعة',
    ],
    'errors' => [
        'more_than_balance' => 'المبلغ أكبر من المتبقي (:balance).',
        'charged_below_paid' => 'لا يمكن أن يقل المبلغ المطلوب عما تم دفعه بالفعل (:paid).',
    ],
];
