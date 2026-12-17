<?php

return [
    'model' => 'مريض',
    'plural' => 'المرضى',
    'new_patient' => 'مريض جديد',
    'search_placeholder' => 'ابحث برقم الهاتف أو الاسم',
    'phone_helper' => 'يمكن أن يشترك أكثر من مريض (مثل أفراد الأسرة) في رقم الهاتف نفسه.',
    'fields' => [
        'name' => 'الاسم',
        'phone' => 'رقم الهاتف',
        'gender' => 'النوع',
        'date_of_birth' => 'تاريخ الميلاد',
        'age' => 'العمر',
        'address' => 'العنوان',
        'notes' => 'ملاحظات',
        'appointments_count' => 'المواعيد',
        'created_at' => 'تاريخ التسجيل',
        'medical_history' => 'التاريخ المرضي',
    ],
    'genders' => [
        'male' => 'ذكر',
        'female' => 'أنثى',
    ],
    'sections' => [
        'basic' => 'البيانات الأساسية',
    ],
    'tabs' => [
        'profile' => 'الملف',
    ],
    'actions' => [
        'edit' => 'تعديل',
        'edit_basic' => 'تعديل البيانات الأساسية',
        'edit_medical_history' => 'تعديل التاريخ المرضي',
    ],
    'medical_history_helper' => 'الأمراض المزمنة، الحساسية، العمليات، تاريخ الولادة... يظهر للأطباء فقط.',
    'no_medical_history' => 'لا يوجد تاريخ مرضي مسجل.',
    'notifications' => [
        'medical_history_saved' => 'تم حفظ التاريخ المرضي',
    ],
];
