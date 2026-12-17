<?php

return [
    'model' => 'appointment',
    'plural' => 'Appointments',
    'search_placeholder' => 'Search patient name or phone',
    'patient_search_prompt' => 'Type a phone number or a name',
    'fields' => [
        'patient' => 'Patient',
        'doctor' => 'Doctor',
        'date' => 'Date',
        'time' => 'Time',
        'start_time' => 'Start time',
        'end_time' => 'End time',
        'status' => 'Status',
        'notes' => 'Notes',
        'created_by' => 'Booked by',
        'created_at' => 'Booked at',
    ],
    'statuses' => [
        'booked' => 'Booked',
        'checked_in' => 'Arrived',
        'cancelled' => 'Cancelled',
        'no_show' => 'No-show',
    ],
    'tabs' => [
        'today' => 'Today',
        'upcoming' => 'Upcoming',
        'past' => 'Past',
        'all' => 'All',
    ],
    'actions' => [
        'book' => 'Book appointment',
        'cancel' => 'Cancel',
        'mark_no_show' => 'Mark as no-show',
    ],
    'notifications' => [
        'updated' => 'Appointment updated',
    ],
    'hints' => [
        'working_hours' => 'Working hours on :day: :hours',
        'day_off' => 'The doctor does not work on :day.',
    ],
    'errors' => [
        'end_before_start' => 'The end time must be after the start time.',
        'doctor_missing' => 'The selected doctor does not exist.',
        'doctor_inactive' => ':doctor is inactive and cannot receive appointments.',
        'outside_working_hours' => ':doctor is not working during this time. Check the doctor\'s working hours.',
        'conflict' => ':doctor already has an appointment at :time (:patient).',
    ],
];
