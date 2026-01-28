<?php

declare(strict_types=1);

/**
 * Mail configuration
 */
return [
    'host' => $_ENV['MAIL_HOST'] ?? 'smtp.example.com',
    'port' => (int) ($_ENV['MAIL_PORT'] ?? 587),
    'username' => $_ENV['MAIL_USERNAME'] ?? '',
    'password' => $_ENV['MAIL_PASSWORD'] ?? '',
    'encryption' => $_ENV['MAIL_ENCRYPTION'] ?? 'tls',
    'from_address' => $_ENV['MAIL_FROM_ADDRESS'] ?? 'noreply@example.com',
    'from_name' => $_ENV['MAIL_FROM_NAME'] ?? 'WhatsApp Router',
    'debug' => ($_ENV['APP_DEBUG'] ?? 'false') === 'true',
];
