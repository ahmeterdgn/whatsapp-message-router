<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Services\WhatsAppService;
use App\Helpers\Logger;

/**
 * Verifies webhook authenticity via signature
 */
class WebhookAuthMiddleware
{
    private WhatsAppService $whatsAppService;
    private Logger $logger;

    public function __construct()
    {
        $this->whatsAppService = new WhatsAppService();
        $this->logger = new Logger();
    }

    /**
     * Handle the middleware check
     * Returns true if request should proceed, false otherwise
     */
    public function handle(): bool
    {
        // Skip verification for GET requests (webhook verification)
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            return true;
        }

        // Check if signature verification is configured
        $secret = $_ENV['WHATSAPP_APP_SECRET'] ?? '';
        if (empty($secret)) {
            // No secret configured, skip verification (development mode)
            $this->logger->debug('Signature verification skipped - no secret configured');
            return true;
        }

        // Get signature from headers
        $signature = $_SERVER['HTTP_X_HUB_SIGNATURE_256']
            ?? $_SERVER['HTTP_X_TWILIO_SIGNATURE']
            ?? '';

        $payload = file_get_contents('php://input');

        if (empty($signature)) {
            $this->logger->warning('Webhook request missing signature');
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Missing signature']);
            return false;
        }

        if (!$this->whatsAppService->verifySignature($payload, $signature)) {
            $this->logger->warning('Webhook signature verification failed');
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Invalid signature']);
            return false;
        }

        $this->logger->debug('Webhook signature verified');
        return true;
    }
}
