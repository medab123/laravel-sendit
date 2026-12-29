<?php

return [
    // Created in Sendit under "Modifier mon profil" → "Intégration API".
    'public_key' => env('SENDIT_PUBLIC_KEY'),
    'secret_key' => env('SENDIT_SECRET_KEY'),

    'base_url' => env('SENDIT_BASE_URL', 'https://app.sendit.ma/api/v1'),

    // Seconds to wait for an answer.
    'timeout' => (int) env('SENDIT_TIMEOUT', 20),

    // Where the login token (encrypted) and the webhook ids already handled are kept. Null: the
    // default store. It must be shared by all your servers and support locks.
    'cache_store' => env('SENDIT_CACHE_STORE'),

    'webhook' => [
        // Off: no route is added.
        'enabled' => (bool) env('SENDIT_WEBHOOK_ENABLED', true),
        // The address to give Sendit under "Intégration Webhooks": https://your-site/{path}
        'path' => env('SENDIT_WEBHOOK_PATH', 'sendit/webhook'),
        'middleware' => [],
    ],
];
