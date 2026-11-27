<?php

return [
    'seed_admin' => [
        'enabled' => (bool) env('SEED_DEVELOPMENT_ADMIN', false),
        'name' => env('DEVELOPMENT_ADMIN_NAME', 'Development Administrator'),
        'email' => env('DEVELOPMENT_ADMIN_EMAIL'),
        'password' => env('DEVELOPMENT_ADMIN_PASSWORD'),
    ],
    'seed_operators' => [
        'enabled' => (bool) env('SEED_DEVELOPMENT_OPERATORS', false),
        'email_domain' => env('DEVELOPMENT_OPERATOR_EMAIL_DOMAIN', 'srv-ops.test'),
        'password' => env('DEVELOPMENT_OPERATOR_PASSWORD'),
    ],
    'seed_technicians' => [
        'enabled' => (bool) env('SEED_DEVELOPMENT_TECHNICIANS', false),
        'email_domain' => env('DEVELOPMENT_TECHNICIAN_EMAIL_DOMAIN', 'srv-ops.test'),
        'password' => env('DEVELOPMENT_TECHNICIAN_PASSWORD'),
    ],
];
