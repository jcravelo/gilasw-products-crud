<?php

// Origins from CORS_ALLOWED_ORIGINS (comma-separated); '*' for local dev. In dev
// the Vite proxy makes requests same-origin, so this matters only for direct access.
return [
    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_map('trim', explode(',', env('CORS_ALLOWED_ORIGINS', '*'))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,
];
