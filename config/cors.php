<?php

return [

    'paths' => ['api/*', 'health'],

    'allowed_methods' => ['*'],

    // Orígenes del frontend, separados por comas.
    'allowed_origins' => array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGINS', 'http://localhost:5173'))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 3600,

    'supports_credentials' => false,

];
