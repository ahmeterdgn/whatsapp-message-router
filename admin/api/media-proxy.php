<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

use App\Services\WhatsAppService;

$mediaId = $_GET['media_id'] ?? '';
$forceDownload = isset($_GET['download']);

if (empty($mediaId)) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'media_id gerekli']);
    exit;
}

$whatsAppService = new WhatsAppService();

// Get media URL
$result = $whatsAppService->getMediaUrl($mediaId);

if (!$result['success'] || empty($result['url'])) {
    http_response_code(404);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Medya bulunamadı']);
    exit;
}

// Download the media
$accessToken = $_ENV['WHATSAPP_ACCESS_TOKEN'] ?? '';

$ch = curl_init($result['url']);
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
$contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
curl_close($ch);

if ($httpCode !== 200 || empty($data)) {
    http_response_code(404);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Medya indirilemedi']);
    exit;
}

// Determine content type
$mimeType = $contentType ?: $result['mime_type'] ?? 'application/octet-stream';

// Set content type
header('Content-Type: ' . $mimeType);
header('Cache-Control: private, max-age=3600');

// Handle download for documents and audio
if ($forceDownload) {
    // Determine file extension from mime type
    $extensions = [
        'application/pdf' => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/vnd.ms-powerpoint' => 'ppt',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
        'audio/ogg' => 'ogg',
        'audio/mpeg' => 'mp3',
        'audio/mp4' => 'm4a',
        'audio/aac' => 'aac',
        'audio/amr' => 'amr',
        'video/mp4' => 'mp4',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'text/plain' => 'txt',
        'application/zip' => 'zip',
    ];

    $ext = $extensions[$mimeType] ?? 'bin';
    $filename = 'whatsapp_' . substr($mediaId, 0, 8) . '.' . $ext;

    header('Content-Disposition: attachment; filename="' . $filename . '"');
}

header('Content-Length: ' . strlen($data));
echo $data;
