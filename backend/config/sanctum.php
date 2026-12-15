<?php

$frontend = parse_url((string) env('FRONTEND_URL', env('APP_URL', 'http://localhost')));
$frontendHost = ($frontend['host'] ?? 'localhost').(isset($frontend['port']) ? ':'.$frontend['port'] : '');

return [
    'stateful' => array_values(array_unique(array_filter(array_map('trim', explode(',', (string) env('SANCTUM_STATEFUL_DOMAINS', 'localhost:5173,127.0.0.1:5173,localhost:8000,127.0.0.1:8000,'.$frontendHost)))))),
    'guard' => ['web'],
    'expiration' => 7 * 24 * 60,
];
