<?php

declare(strict_types=1);

return [
    'admin' => [
        'name' => env('ADMIN_NAME', 'Zamzam Mohammed'),
        'email' => strtolower((string) env('ADMIN_EMAIL', 'Zamzammoha100@gmail.com')),
        'password' => env('ADMIN_PASSWORD'),
    ],

    'cv' => [
        'default_path' => base_path('assets/Zamzam_Mohammed_CV.pdf'),
        'download_filename' => 'Zamzam_Mohammed_CV.pdf',
    ],

    'contact' => [
        'retention_months' => 12,
        'rate_limit' => [
            'max_attempts' => 3,
            'decay_seconds' => 600,
        ],
    ],
];
