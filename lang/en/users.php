<?php

return [
    'model' => 'user',
    'plural' => 'Users',
    'password_helper' => 'Leave empty to keep the current password.',
    'doctor_helper' => 'Optional: link this account to a doctor so they see their own patients and appointments.',
    'no_role' => 'No access',
    'fields' => [
        'name' => 'Name',
        'email' => 'Email',
        'password' => 'Password',
        'role' => 'Role',
        'locale' => 'Language',
        'doctor' => 'Doctor',
    ],
    'roles' => [
        'admin' => 'Admin',
        'receptionist' => 'Receptionist',
        'doctor' => 'Doctor',
    ],
];
