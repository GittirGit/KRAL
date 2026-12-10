<?php
declare(strict_types=1);
return [
    'name' => 'KRAL',
    'env' => getenv('APP_ENV') ?: 'local',
    'debug' => filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOL),
    'url' => rtrim(getenv('APP_URL') ?: 'http://127.0.0.1:8002', '/'),
    'timezone' => getenv('APP_TIMEZONE') ?: 'Europe/Istanbul',
    'key' => getenv('APP_KEY') ?: '',
    'session_name' => 'KRAL_SESSION',
];
