<?php

return [
    'api_keys' => array_values(array_unique(array_filter(array_map(
        'trim',
        explode(',', (string) env('GEMINI_API_KEYS', ''))
    )))),
    'model' => env('GEMINI_MODEL') ?: 'gemini-3.5-flash-lite',
    'timeout_seconds' => (int) env('GEMINI_TIMEOUT_SECONDS', 30),
    'key_cooldown_seconds' => (int) env('GEMINI_KEY_COOLDOWN_SECONDS', 60),
    'requests_per_user_per_minute' => (int) env('AI_REQUESTS_PER_USER_PER_MINUTE', 2),
    'requests_per_project_per_minute' => (int) env('AI_REQUESTS_PER_PROJECT_PER_MINUTE', 8),
    'requests_per_user_per_day' => (int) env('AI_REQUESTS_PER_USER_PER_DAY', 20),
    'requests_per_project_per_day' => (int) env('AI_REQUESTS_PER_PROJECT_PER_DAY', 100),
    'request_cooldown_seconds' => (int) env('AI_REQUEST_COOLDOWN_SECONDS', 15),
    'max_concurrent_requests' => (int) env('AI_MAX_CONCURRENT_REQUESTS', 2),
];
