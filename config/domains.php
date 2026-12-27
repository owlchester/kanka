<?php

return [
    'api' => env('API_DOMAIN', 'api.kanka.io'),
    'app' => env('APP_DOMAIN', 'app.kanka.io'),
    'front' => env('FRONT_DOMAIN', 'kanka.io'),
    'custom' => [
        'enabled' => env('CUSTOM_DOMAINS_ENABLED', true),
        'cname_target' => env('CUSTOM_DOMAIN_CNAME_TARGET', 'custom.kanka.io'),
        'grace_days' => (int) env('CUSTOM_DOMAIN_GRACE_DAYS', 14),
        'remember_lifetime' => (int) env('CUSTOM_DOMAIN_REMEMBER_LIFETIME', 60 * 24 * 30),
        'admin_url' => env('ADMIN_URL', 'https://admin.kanka.io'),
    ],
];
