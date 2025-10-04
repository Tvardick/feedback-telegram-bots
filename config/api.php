<?php

return [
    'feedback_url' => env('FEEDBACK_URL'),
    'informer_url' => env('INFORMER_URL'),
    'timeout' => env('API_TIMEOUT', 30),
    'retry_attempts' => env('API_RETRY_ATTEMPTS', 3),
    'retry_delay' => env('API_RETRY_DELAY', 1000), // in milliseconds
    'billing_api' => [
        'host' => env('BILLING_API_HOST', 'https://my.dominet.com.ua/api.php'),
        'timeout' => env('BILLING_API_TIMEOUT', 3),
    ],
];
