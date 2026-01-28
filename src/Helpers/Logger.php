<?php

declare(strict_types=1);

namespace App\Helpers;

use Monolog\Logger as MonologLogger;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Formatter\LineFormatter;

/**
 * Application logging wrapper using Monolog
 */
class Logger
{
    private MonologLogger $logger;

    public function __construct(string $channel = 'app')
    {
        $this->logger = new MonologLogger($channel);

        $logPath = __DIR__ . '/../../storage/logs/app.log';

        // Use rotating file handler (new file each day, keep 30 days)
        $handler = new RotatingFileHandler($logPath, 30, MonologLogger::DEBUG);

        // Custom format
        $formatter = new LineFormatter(
            "[%datetime%] %channel%.%level_name%: %message% %context%\n",
            'Y-m-d H:i:s'
        );
        $handler->setFormatter($formatter);

        $this->logger->pushHandler($handler);
    }

    public function info(string $message, array $context = []): void
    {
        $this->logger->info($message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        $this->logger->warning($message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->logger->error($message, $context);
    }

    public function debug(string $message, array $context = []): void
    {
        $this->logger->debug($message, $context);
    }
}
