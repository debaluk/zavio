<?php

return [
    'bootstrap' => [
        'platform_admin' => [
            'name' => env('ZAVIO_PLATFORM_ADMIN_NAME', 'ZAVIO Platform Admin'),
            'email' => env('ZAVIO_PLATFORM_ADMIN_EMAIL'),
            'password' => env('ZAVIO_PLATFORM_ADMIN_PASSWORD'),
        ],
        'tenant_admin' => [
            'name' => env('ZAVIO_TENANT_ADMIN_NAME', 'ZAVIO Demo Tenant Admin'),
            'email' => env('ZAVIO_TENANT_ADMIN_EMAIL'),
            'password' => env('ZAVIO_TENANT_ADMIN_PASSWORD'),
        ],
    ],
];
