<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

use App\Services\WhatsAppService;
use App\Repositories\MessageLogRepository;

header('Content-Type: application/json');

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

$phoneNumber = $input['phone_number'] ?? '';
$message = $input['message'] ?? '';

if (empty($phoneNumber) || empty($message)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Phone number and message are required']);
    exit;
}

try {
    $whatsAppService = new WhatsAppService();
    $logRepo = new MessageLogRepository();

    // Send message via WhatsApp
    $result = $whatsAppService->sendMessage($phoneNumber, $message);

    if ($result['success']) {
        // Log the outgoing message
        $logRepo->logOutgoing([
            'phone_number' => $phoneNumber,
            'sender_name' => $currentUser['username'] ?? 'Admin',
            'message_type' => 'text',
            'content' => $message,
            'department_id' => null,
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Message sent successfully',
            'message_id' => $result['message_id'] ?? null
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => $result['error'] ?? 'Failed to send message'
        ]);
    }
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
