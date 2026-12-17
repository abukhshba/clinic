<?php

return [
    'model' => 'doctor',
    'plural' => 'Doctors',
    'sections' => [
        'details' => 'Doctor',
        'working_hours' => 'Working hours',
    ],
    'fields' => [
        'name' => 'Name',
        'specialty' => 'Specialty',
        'phone' => 'Phone',
        'is_active' => 'Active',
        'handles_pregnancies' => 'Follows pregnancies',
        'services' => 'Services',
        'day' => 'Day',
        'start_time' => 'From',
        'end_time' => 'To',
    ],
    'specialty_suggestions' => ['Obstetrics & Gynecology', 'Pediatrics'],
    'is_active_helper' => 'Inactive doctors cannot receive new appointments. Their history is kept.',
    'working_hours_description' => 'Weekly shifts. Add more than one row for the same day for split shifts (e.g. morning and evening).',
    'add_shift' => 'Add shift',
    'no_services' => 'No services yet',
    'no_schedule' => 'No working hours defined: appointments cannot be booked for this doctor.',
    'handles_pregnancies_helper' => 'Shows the pregnancy records and follow-up tools to this doctor (e.g. OB/GYN).',
];
