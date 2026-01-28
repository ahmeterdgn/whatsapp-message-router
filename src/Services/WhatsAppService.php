<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Message;
use App\Exceptions\ValidationException;

/**
 * Handles WhatsApp message parsing and validation
 * Supports multiple webhook formats (Meta, Twilio, generic)
 */
class WhatsAppService
{
    /**
     * Parse incoming webhook payload into a Message object
     */
    public function parseWebhook(string $payload): ?Message
    {
        $data = json_decode($payload, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new ValidationException('Invalid JSON payload');
        }

        // Try different webhook formats
        return $this->parseMetaFormat($data)
            ?? $this->parseTwilioFormat($data)
            ?? $this->parseGenericFormat($data);
    }

    /**
     * Parse Meta/Facebook WhatsApp Cloud API format
     */
    private function parseMetaFormat(array $data): ?Message
    {
        $entry = $data['entry'][0] ?? null;
        $changes = $entry['changes'][0] ?? null;
        $value = $changes['value'] ?? null;
        $messages = $value['messages'] ?? null;

        if (empty($messages)) {
            return null;
        }

        $messageData = $messages[0];
        $contact = $value['contacts'][0] ?? [];

        // Extract media info if present
        $mediaInfo = $this->extractMediaInfo($messageData);

        return new Message(
            id: $messageData['id'] ?? uniqid(),
            from: $messageData['from'] ?? 'unknown',
            fromName: $contact['profile']['name'] ?? 'Unknown',
            type: $messageData['type'] ?? 'text',
            content: $this->extractMetaContent($messageData),
            timestamp: (int) ($messageData['timestamp'] ?? time()),
            mediaId: $mediaInfo['id'],
            mediaUrl: $mediaInfo['url']
        );
    }

    /**
     * Extract media ID and URL from message data
     */
    private function extractMediaInfo(array $messageData): array
    {
        $type = $messageData['type'] ?? 'text';
        $mediaData = $messageData[$type] ?? [];

        if (in_array($type, ['image', 'video', 'audio', 'document', 'sticker'])) {
            $mediaId = $mediaData['id'] ?? null;
            $mediaUrl = null;

            // Try to get the media URL immediately
            if ($mediaId) {
                $urlResult = $this->getMediaUrl($mediaId);
                if ($urlResult['success']) {
                    $mediaUrl = $urlResult['url'];
                }
            }

            return [
                'id' => $mediaId,
                'url' => $mediaUrl
            ];
        }

        return ['id' => null, 'url' => null];
    }

    /**
     * Get media URL from WhatsApp API using media ID
     */
    public function getMediaUrl(string $mediaId): array
    {
        $accessToken = $_ENV['WHATSAPP_ACCESS_TOKEN'] ?? '';

        if (empty($accessToken)) {
            return ['success' => false, 'error' => 'Missing access token'];
        }

        $url = "https://graph.facebook.com/v22.0/{$mediaId}";

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $accessToken
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            return ['success' => false, 'error' => 'Failed to get media URL'];
        }

        $data = json_decode($response, true);

        return [
            'success' => true,
            'url' => $data['url'] ?? null,
            'mime_type' => $data['mime_type'] ?? null,
            'sha256' => $data['sha256'] ?? null,
            'file_size' => $data['file_size'] ?? null
        ];
    }

    /**
     * Download media file from WhatsApp
     */
    public function downloadMedia(string $mediaUrl): ?string
    {
        $accessToken = $_ENV['WHATSAPP_ACCESS_TOKEN'] ?? '';

        if (empty($accessToken)) {
            return null;
        }

        $ch = curl_init($mediaUrl);
        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $accessToken
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 60
        ]);

        $data = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            return null;
        }

        return base64_encode($data);
    }

    /**
     * Parse Twilio WhatsApp format
     */
    private function parseTwilioFormat(array $data): ?Message
    {
        if (!isset($data['From']) || !str_starts_with($data['From'], 'whatsapp:')) {
            return null;
        }

        $phone = str_replace('whatsapp:', '', $data['From']);

        return new Message(
            id: $data['MessageSid'] ?? uniqid(),
            from: $phone,
            fromName: $data['ProfileName'] ?? 'Unknown',
            type: isset($data['MediaUrl0']) ? 'media' : 'text',
            content: $data['Body'] ?? '',
            timestamp: time()
        );
    }

    /**
     * Parse generic webhook format (fallback)
     */
    private function parseGenericFormat(array $data): ?Message
    {
        // Minimum required fields
        if (empty($data['from']) && empty($data['phone']) && empty($data['sender'])) {
            return null;
        }

        return new Message(
            id: $data['id'] ?? $data['message_id'] ?? uniqid(),
            from: $data['from'] ?? $data['phone'] ?? $data['sender'] ?? 'unknown',
            fromName: $data['name'] ?? $data['sender_name'] ?? 'Unknown',
            type: $data['type'] ?? 'text',
            content: $data['content'] ?? $data['message'] ?? $data['body'] ?? $data['text'] ?? '',
            timestamp: (int) ($data['timestamp'] ?? $data['time'] ?? time())
        );
    }

    /**
     * Extract message content based on Meta message type
     */
    private function extractMetaContent(array $messageData): string
    {
        return match ($messageData['type'] ?? 'text') {
            'text' => $messageData['text']['body'] ?? '',
            'image' => '[Görsel: ' . ($messageData['image']['caption'] ?? 'Açıklama yok') . ']',
            'document' => '[Dosya: ' . ($messageData['document']['filename'] ?? 'Bilinmeyen') . ']',
            'audio' => '[Sesli mesaj]',
            'video' => '[Video: ' . ($messageData['video']['caption'] ?? 'Açıklama yok') . ']',
            'location' => '[Konum: ' . ($messageData['location']['name'] ?? 'Paylaşıldı') . ']',
            'contacts' => '[Kişi bilgisi paylaşıldı]',
            'interactive' => $this->extractInteractiveResponse($messageData),
            'button' => $messageData['button']['text'] ?? '',
            default => '[Desteklenmeyen mesaj tipi: ' . ($messageData['type'] ?? 'unknown') . ']'
        };
    }

    /**
     * Extract interactive button/list response
     */
    private function extractInteractiveResponse(array $messageData): string
    {
        $interactive = $messageData['interactive'] ?? [];
        $type = $interactive['type'] ?? '';

        if ($type === 'button_reply') {
            return $interactive['button_reply']['id'] ?? '';
        }

        if ($type === 'list_reply') {
            return $interactive['list_reply']['id'] ?? '';
        }

        return '';
    }

    /**
     * Check if message is a button/interactive response
     */
    public function isButtonResponse(string $type): bool
    {
        return in_array($type, ['interactive', 'button']);
    }

    /**
     * Verify webhook signature (for security)
     */
    public function verifySignature(string $payload, string $signature): bool
    {
        $secret = $_ENV['WHATSAPP_APP_SECRET'] ?? '';

        if (empty($secret)) {
            // No secret configured, skip verification
            return true;
        }

        $expectedSignature = 'sha256=' . hash_hmac('sha256', $payload, $secret);

        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Send a WhatsApp message reply
     */
    public function sendMessage(string $to, string $message): array
    {
        $accessToken = $_ENV['WHATSAPP_ACCESS_TOKEN'] ?? '';
        $phoneNumberId = $_ENV['WHATSAPP_PHONE_NUMBER_ID'] ?? '';

        if (empty($accessToken) || empty($phoneNumberId)) {
            return [
                'success' => false,
                'error' => 'Missing access token or phone number ID'
            ];
        }

        $url = "https://graph.facebook.com/v22.0/{$phoneNumberId}/messages";

        $data = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'text',
            'text' => [
                'preview_url' => false,
                'body' => $message
            ]
        ];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: application/json'
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        $responseData = json_decode($response, true);

        return [
            'success' => $httpCode >= 200 && $httpCode < 300,
            'http_code' => $httpCode,
            'response' => $responseData,
            'curl_error' => $curlError,
            'sent_to' => $to
        ];
    }

    /**
     * Send interactive button message
     */
    public function sendButtonMessage(string $to, string $bodyText, array $buttons, ?string $headerText = null, ?string $footerText = null): array
    {
        $accessToken = $_ENV['WHATSAPP_ACCESS_TOKEN'] ?? '';
        $phoneNumberId = $_ENV['WHATSAPP_PHONE_NUMBER_ID'] ?? '';

        if (empty($accessToken) || empty($phoneNumberId)) {
            return [
                'success' => false,
                'error' => 'Missing access token or phone number ID'
            ];
        }

        $url = "https://graph.facebook.com/v22.0/{$phoneNumberId}/messages";

        // Build buttons array (max 3 buttons)
        $buttonRows = [];
        foreach (array_slice($buttons, 0, 3) as $button) {
            $buttonRows[] = [
                'type' => 'reply',
                'reply' => [
                    'id' => $button['id'],
                    'title' => mb_substr($button['title'], 0, 20) // Max 20 chars
                ]
            ];
        }

        $interactive = [
            'type' => 'button',
            'body' => [
                'text' => $bodyText
            ],
            'action' => [
                'buttons' => $buttonRows
            ]
        ];

        if ($headerText) {
            $interactive['header'] = [
                'type' => 'text',
                'text' => $headerText
            ];
        }

        if ($footerText) {
            $interactive['footer'] = [
                'text' => $footerText
            ];
        }

        $data = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'interactive',
            'interactive' => $interactive
        ];

        return $this->sendApiRequest($url, $data, $accessToken);
    }

    /**
     * Send interactive list message (up to 10 options)
     */
    public function sendListMessage(string $to, string $bodyText, string $buttonText, array $sections, ?string $headerText = null, ?string $footerText = null): array
    {
        $accessToken = $_ENV['WHATSAPP_ACCESS_TOKEN'] ?? '';
        $phoneNumberId = $_ENV['WHATSAPP_PHONE_NUMBER_ID'] ?? '';

        if (empty($accessToken) || empty($phoneNumberId)) {
            return [
                'success' => false,
                'error' => 'Missing access token or phone number ID'
            ];
        }

        $url = "https://graph.facebook.com/v22.0/{$phoneNumberId}/messages";

        $interactive = [
            'type' => 'list',
            'body' => [
                'text' => $bodyText
            ],
            'action' => [
                'button' => mb_substr($buttonText, 0, 20),
                'sections' => $sections
            ]
        ];

        if ($headerText) {
            $interactive['header'] = [
                'type' => 'text',
                'text' => $headerText
            ];
        }

        if ($footerText) {
            $interactive['footer'] = [
                'text' => $footerText
            ];
        }

        $data = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'interactive',
            'interactive' => $interactive
        ];

        return $this->sendApiRequest($url, $data, $accessToken);
    }

    /**
     * Generic API request helper
     */
    private function sendApiRequest(string $url, array $data, string $accessToken): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: application/json'
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        $responseData = json_decode($response, true);

        return [
            'success' => $httpCode >= 200 && $httpCode < 300,
            'http_code' => $httpCode,
            'response' => $responseData,
            'curl_error' => $curlError
        ];
    }
}
