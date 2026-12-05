<?php

return [
    'menu_enabled' => env('SEED_DEMO_MENU', false),
    'users_enabled' => env('SEED_DEMO_USERS', false),

    'admin' => [
        'email' => env('DEMO_ADMIN_EMAIL'),
        'password' => env('DEMO_ADMIN_PASSWORD'),
    ],

    'customer' => [
        'email' => env('DEMO_CUSTOMER_EMAIL'),
        'password' => env('DEMO_CUSTOMER_PASSWORD'),
    ],
];
