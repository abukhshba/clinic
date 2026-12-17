<?php

return [
    'model' => 'visit',
    'plural' => 'Visits',
    'history' => 'Visit history',
    'fields' => [
        'date' => 'Date',
        'doctor' => 'Doctor',
        'visit_type' => 'Visit type',
        'status' => 'Status',
        'notes' => 'Consultation notes',
        'durations' => 'Timing',
    ],
    'statuses' => [
        'in_progress' => 'In progress',
        'completed' => 'Completed',
    ],
    'types' => [
        'new_consultation' => 'New consultation',
        'follow_up' => 'Follow-up',
    ],
    'notifications' => [
        'saved' => 'Notes saved',
    ],
];
