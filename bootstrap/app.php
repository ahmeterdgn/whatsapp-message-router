<?php

declare(strict_types=1);

/**
 * Application Bootstrap
 * - Loads Composer autoloader
 * - Initializes environment variables
 * - Sets up error handling
 */

// Load Composer autoloader
require_once __DIR__ . '/../vendor/autoload.php';

// Load environment variables
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();

// Set error reporting based on environment
if (($_ENV['APP_DEBUG'] ?? 'false') === 'true') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

// Set default timezone
date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'Europe/Istanbul');

// Register global exception handler
set_exception_handler(function (Throwable $e) {
    $logger = new App\Helpers\Logger();
    $logger->error($e->getMessage(), [
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString()
    ]);

    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Internal server error']);
});
