<?php

return [
    // Explicit local test accounts only; production never uses this exception.
    'local_test_login_emails' => array_values(array_filter(array_map(
        fn ($email) => strtolower(trim($email)),
        explode(',', (string) env('LOCAL_TEST_LOGIN_EMAILS', ''))
    ))),
    'captcha' => [
        'enabled' => env('APP_ENV', 'production') === 'production' || env('RECAPTCHA_ENABLED', false),
        'site_key' => env('RECAPTCHA_SITE_KEY', ''),
        'secret_key' => env('RECAPTCHA_SECRET_KEY', ''),
        'hostnames' => array_values(array_filter(array_map('trim', explode(',', (string) env('RECAPTCHA_HOSTNAMES', 'localhost,127.0.0.1'))))),
    ],
];
