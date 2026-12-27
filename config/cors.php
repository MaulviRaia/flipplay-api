<?php

$defaultOrigins = [
    'http://127.0.0.1:5500',
    'http://localhost:5500',
    'http://127.0.0.1:5501',
    'http://localhost:5501',
    'http://127.0.0.1:5173',
    'http://localhost:5173',
];

$configuredOrigins = env('CORS_ALLOWED_ORIGINS');

$allowedOrigins = is_string($configuredOrigins) && trim($configuredOrigins) !== ''
    ? array_values(array_filter(array_map('trim', explode(',', $configuredOrigins))))
    : $defaultOrigins;

return [

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => $allowedOrigins,

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
