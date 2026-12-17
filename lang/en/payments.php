<?php

return [
    'model' => 'payment',
    'plural' => 'Payments',
    'paid_in_full' => 'Paid',
    'partly_paid' => 'Paid :paid · Due :balance',
    'balance_line' => 'Charged :charged · Paid :paid · Due :balance',
    'fields' => [
        'paid_at' => 'Paid at',
        'patient' => 'Patient',
        'doctor' => 'Doctor',
        'service' => 'Service',
        'amount' => 'Amount',
        'payment_method' => 'Payment method',
        'received_by' => 'Recorded by',
        'type' => 'Type',
        'notes' => 'Notes',
    ],
    'types' => [
        'payment' => 'Payment',
        'refund' => 'Refund',
    ],
    'actions' => [
        'collect' => 'Collect payment',
    ],
    'notifications' => [
        'recorded' => 'Payment recorded',
    ],
    'errors' => [
        'more_than_balance' => 'The amount is more than what is due (:balance).',
        'charged_below_paid' => 'The amount charged cannot be less than what was already paid (:paid).',
    ],
];
