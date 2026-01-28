<?php

declare(strict_types=1);

/**
 * Front Controller - Single entry point for all HTTP requests
 */

// Ensure we're running PHP 8.1+
if (version_compare(PHP_VERSION, '8.1.0', '<')) {
    die('PHP 8.1 or higher is required.');
}

// Load the bootstrap file
require_once __DIR__ . '/../bootstrap/app.php';

// Initialize and run the application
$app = new App\Application();
$app->run();
