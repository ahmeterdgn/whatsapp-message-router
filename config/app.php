<?php

declare(strict_types=1);

/**
 * Application configuration
 */
return [
    'name' => $_ENV['APP_NAME'] ?? 'WhatsApp Router',
    'env' => $_ENV['APP_ENV'] ?? 'production',
    'debug' => ($_ENV['APP_DEBUG'] ?? 'false') === 'true',
    'timezone' => $_ENV['APP_TIMEZONE'] ?? 'Europe/Istanbul',
    'url' => $_ENV['APP_URL'] ?? 'http://localhost',
];
