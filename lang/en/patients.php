<?php

return [
    'model' => 'patient',
    'plural' => 'Patients',
    'new_patient' => 'New patient',
    'search_placeholder' => 'Search by phone or name',
    'phone_helper' => 'Several patients (e.g. family members) may share the same phone number.',
    'fields' => [
        'name' => 'Name',
        'phone' => 'Phone',
        'gender' => 'Gender',
        'date_of_birth' => 'Date of birth',
        'age' => 'Age',
        'address' => 'Address',
        'notes' => 'Notes',
        'appointments_count' => 'Appointments',
        'created_at' => 'Registered',
        'medical_history' => 'Medical history',
    ],
    'genders' => [
        'male' => 'Male',
        'female' => 'Female',
    ],
    'sections' => [
        'basic' => 'Basic information',
    ],
    'tabs' => [
        'profile' => 'Profile',
    ],
    'actions' => [
        'edit' => 'Edit',
        'edit_basic' => 'Edit basic information',
        'edit_medical_history' => 'Edit medical history',
    ],
    'medical_history_helper' => 'Chronic conditions, allergies, surgeries, birth history... Visible to doctors only.',
    'no_medical_history' => 'No medical history recorded.',
    'notifications' => [
        'medical_history_saved' => 'Medical history saved',
    ],
];
