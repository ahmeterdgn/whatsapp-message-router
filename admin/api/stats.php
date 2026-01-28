<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

use App\Repositories\StatsRepository;

header('Content-Type: application/json');

// Only accept GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$type = $_GET['type'] ?? 'summary';
$startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-7 days'));
$endDate = $_GET['end_date'] ?? date('Y-m-d');
$groupBy = $_GET['group_by'] ?? 'day';
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;

try {
    $statsRepo = new StatsRepository();
    $data = [];

    switch ($type) {
        case 'summary':
            // Genel özet istatistikleri
            $data = $statsRepo->getSummary($startDate, $endDate);
            break;

        case 'quick':
            // Dashboard için hızlı özet
            $data = $statsRepo->getQuickSummary();
            break;

        case 'timeseries':
            // Zaman serisi verileri
            $data = $statsRepo->getTimeSeries($startDate, $endDate, $groupBy);
            break;

        case 'departments':
            // Departman performans metrikleri
            $data = $statsRepo->getDepartmentPerformance($startDate, $endDate);
            break;

        case 'hourly':
            // Saat bazlı dağılım
            $data = $statsRepo->getHourlyDistribution($startDate, $endDate);
            break;

        case 'weekday':
            // Hafta günlerine göre dağılım
            $data = $statsRepo->getWeekdayDistribution($startDate, $endDate);
            break;

        case 'message_types':
            // Mesaj tipi dağılımı
            $data = $statsRepo->getMessageTypeDistribution($startDate, $endDate);
            break;

        case 'keywords':
            // En çok kullanılan anahtar kelimeler
            $data = $statsRepo->getTopKeywords($startDate, $endDate, $limit);
            break;

        case 'top_users':
            // En aktif kullanıcılar
            $data = $statsRepo->getTopUsers($startDate, $endDate, $limit);
            break;

        case 'response_time':
            // Yanıt süresi dağılımı
            $data = $statsRepo->getResponseTimeDistribution($startDate, $endDate);
            break;

        case 'comparison':
            // Dönem karşılaştırması
            $previousStart = $_GET['previous_start'] ?? date('Y-m-d', strtotime('-14 days'));
            $previousEnd = $_GET['previous_end'] ?? date('Y-m-d', strtotime('-8 days'));
            $data = $statsRepo->getComparison($startDate, $endDate, $previousStart, $previousEnd);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid type parameter']);
            exit;
    }

    echo json_encode([
        'success' => true,
        'data' => $data,
        'params' => [
            'type' => $type,
            'start_date' => $startDate,
            'end_date' => $endDate
        ]
    ]);

} catch (\PDOException $e) {
    // Veritabanı hatası (tablo henüz oluşturulmamış olabilir)
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Veritabanı hatası. Lütfen migration\'ları çalıştırın.',
        'details' => $e->getMessage()
    ]);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
