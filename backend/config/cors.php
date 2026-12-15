<?php

// Frontend berjalan di domain lain, jadi asalnya harus diizinkan di sini (FRONTEND_URL, pisahkan dengan koma).
return [
    'paths' => ['api/*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env('FRONTEND_URL', 'http://localhost:5173'))))),
    'allowed_origins_patterns' => array_values(array_filter([env('FRONTEND_URL_PATTERN')])),
    'allowed_headers' => ['Content-Type', 'Authorization', 'Accept', 'X-Requested-With'],
    'exposed_headers' => ['Content-Disposition'],
    'max_age' => 86400,
    'supports_credentials' => false,
];
