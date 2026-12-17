<?php

return [
    'model' => 'expense',
    'plural' => 'Expenses',
    'uncategorized' => 'Uncategorized',
    'category_suggestions' => ['Rent', 'Salaries', 'Utilities', 'Medical supplies', 'Maintenance', 'Cleaning'],
    'fields' => [
        'description' => 'Description',
        'amount' => 'Amount',
        'category' => 'Category',
        'date' => 'Date',
        'payment_method' => 'Payment method',
        'notes' => 'Notes',
        'created_by' => 'Recorded by',
    ],
];
