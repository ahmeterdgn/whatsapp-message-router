<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

use App\Services\WhatsAppService;

header('Content-Type: application/json');

$mediaId = $_GET['media_id'] ?? '';

if (empty($mediaId)) {
    http_response_code(400);
    echo json_encode(['error' => 'media_id gerekli']);
    exit;
}

$whatsAppService = new WhatsAppService();

// Get media URL
$result = $whatsAppService->getMediaUrl($mediaId);

if (!$result['success']) {
    http_response_code(404);
    echo json_encode(['error' => 'Medya bulunamadı']);
    exit;
}

// Return media info
echo json_encode([
    'success' => true,
    'url' => $result['url'],
    'mime_type' => $result['mime_type'] ?? null,
    'file_size' => $result['file_size'] ?? null
]);
