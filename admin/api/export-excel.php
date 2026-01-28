<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

use App\Repositories\StatsRepository;
use App\Repositories\MessageLogRepository;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

// Tarih parametreleri
$startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-7 days'));
$endDate = $_GET['end_date'] ?? date('Y-m-d');
$includeRaw = isset($_GET['include_raw']) && $_GET['include_raw'] === '1';

try {
    $statsRepo = new StatsRepository();
    $summary = $statsRepo->getSummary($startDate, $endDate);
    $departments = $statsRepo->getDepartmentPerformance($startDate, $endDate);
    $topKeywords = $statsRepo->getTopKeywords($startDate, $endDate, 20);
    $timeSeries = $statsRepo->getTimeSeries($startDate, $endDate, 'day');

    if ($includeRaw) {
        $logRepo = new MessageLogRepository();
        $rawData = $logRepo->search([
            'date_from' => $startDate,
            'date_to' => $endDate
        ], 1000, 0);
    }
} catch (\Exception $e) {
    http_response_code(500);
    echo "Veri alınamadı: " . $e->getMessage();
    exit;
}

// PhpSpreadsheet kontrolü
if (!class_exists('PhpOffice\PhpSpreadsheet\Spreadsheet')) {
    http_response_code(500);
    echo "PhpSpreadsheet kütüphanesi yüklü değil. Lütfen 'composer install' çalıştırın.";
    exit;
}

// Spreadsheet oluştur
$spreadsheet = new Spreadsheet();

// WhatsApp yeşili
$greenColor = '00A884';
$headerStyle = [
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $greenColor]],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
];

$dataStyle = [
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
];

// =====================
// SAYFA 1: ÖZET
// =====================
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Özet');

// Başlık
$sheet->setCellValue('A1', 'WhatsApp Router - Mesaj İstatistikleri Raporu');
$sheet->mergeCells('A1:D1');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
$sheet->getStyle('A1')->getFont()->getColor()->setRGB($greenColor);

$sheet->setCellValue('A2', 'Tarih Aralığı: ' . date('d.m.Y', strtotime($startDate)) . ' - ' . date('d.m.Y', strtotime($endDate)));
$sheet->mergeCells('A2:D2');

$sheet->setCellValue('A3', 'Oluşturulma: ' . date('d.m.Y H:i'));
$sheet->mergeCells('A3:D3');

// İstatistik tablosu
$row = 5;
$sheet->setCellValue('A' . $row, 'Metrik');
$sheet->setCellValue('B' . $row, 'Değer');
$sheet->getStyle('A' . $row . ':B' . $row)->applyFromArray($headerStyle);

$statsData = [
    ['Toplam Mesaj', $summary['total_messages'] ?? 0],
    ['Gelen Mesaj', $summary['incoming_messages'] ?? 0],
    ['Giden Mesaj', $summary['outgoing_messages'] ?? 0],
    ['Benzersiz Kullanıcı', $summary['unique_users'] ?? 0],
    ['Otomatik Yanıt', $summary['auto_reply_count'] ?? 0],
    ['Email Gönderimi', $summary['email_sent_count'] ?? 0],
];

foreach ($statsData as $stat) {
    $row++;
    $sheet->setCellValue('A' . $row, $stat[0]);
    $sheet->setCellValue('B' . $row, $stat[1]);
    $sheet->getStyle('A' . $row . ':B' . $row)->applyFromArray($dataStyle);
}

// Sütun genişlikleri
$sheet->getColumnDimension('A')->setWidth(25);
$sheet->getColumnDimension('B')->setWidth(20);

// =====================
// SAYFA 2: GÜNLÜK VERİLER
// =====================
$sheet2 = $spreadsheet->createSheet();
$sheet2->setTitle('Günlük Veriler');

$sheet2->setCellValue('A1', 'Tarih');
$sheet2->setCellValue('B1', 'Toplam');
$sheet2->setCellValue('C1', 'Gelen');
$sheet2->setCellValue('D1', 'Giden');
$sheet2->getStyle('A1:D1')->applyFromArray($headerStyle);

$row = 1;
foreach ($timeSeries as $data) {
    $row++;
    $sheet2->setCellValue('A' . $row, $data['period']);
    $sheet2->setCellValue('B' . $row, $data['total'] ?? 0);
    $sheet2->setCellValue('C' . $row, $data['incoming'] ?? 0);
    $sheet2->setCellValue('D' . $row, $data['outgoing'] ?? 0);
    $sheet2->getStyle('A' . $row . ':D' . $row)->applyFromArray($dataStyle);
}

$sheet2->getColumnDimension('A')->setWidth(15);
$sheet2->getColumnDimension('B')->setWidth(12);
$sheet2->getColumnDimension('C')->setWidth(12);
$sheet2->getColumnDimension('D')->setWidth(12);

// =====================
// SAYFA 3: DEPARTMANLAR
// =====================
$sheet3 = $spreadsheet->createSheet();
$sheet3->setTitle('Departmanlar');

$sheet3->setCellValue('A1', 'Departman');
$sheet3->setCellValue('B1', 'Toplam Mesaj');
$sheet3->setCellValue('C1', 'Gelen');
$sheet3->setCellValue('D1', 'Giden');
$sheet3->setCellValue('E1', 'Kullanıcı');
$sheet3->setCellValue('F1', 'Oto. Yanıt');
$sheet3->setCellValue('G1', 'Email');
$sheet3->getStyle('A1:G1')->applyFromArray($headerStyle);

$row = 1;
foreach ($departments as $dept) {
    $row++;
    $sheet3->setCellValue('A' . $row, $dept['name'] ?? 'N/A');
    $sheet3->setCellValue('B' . $row, $dept['total_messages'] ?? 0);
    $sheet3->setCellValue('C' . $row, $dept['incoming_messages'] ?? 0);
    $sheet3->setCellValue('D' . $row, $dept['outgoing_messages'] ?? 0);
    $sheet3->setCellValue('E' . $row, $dept['unique_users'] ?? 0);
    $sheet3->setCellValue('F' . $row, $dept['auto_reply_count'] ?? 0);
    $sheet3->setCellValue('G' . $row, $dept['email_sent_count'] ?? 0);
    $sheet3->getStyle('A' . $row . ':G' . $row)->applyFromArray($dataStyle);
}

$sheet3->getColumnDimension('A')->setWidth(20);
$sheet3->getColumnDimension('B')->setWidth(15);
$sheet3->getColumnDimension('C')->setWidth(12);
$sheet3->getColumnDimension('D')->setWidth(12);
$sheet3->getColumnDimension('E')->setWidth(12);
$sheet3->getColumnDimension('F')->setWidth(12);
$sheet3->getColumnDimension('G')->setWidth(12);

// =====================
// SAYFA 4: ANAHTAR KELİMELER
// =====================
$sheet4 = $spreadsheet->createSheet();
$sheet4->setTitle('Anahtar Kelimeler');

$sheet4->setCellValue('A1', '#');
$sheet4->setCellValue('B1', 'Anahtar Kelime');
$sheet4->setCellValue('C1', 'Kullanım Sayısı');
$sheet4->getStyle('A1:C1')->applyFromArray($headerStyle);

$row = 1;
foreach ($topKeywords as $i => $keyword) {
    $row++;
    $sheet4->setCellValue('A' . $row, $i + 1);
    $sheet4->setCellValue('B' . $row, $keyword['keyword']);
    $sheet4->setCellValue('C' . $row, $keyword['count']);
    $sheet4->getStyle('A' . $row . ':C' . $row)->applyFromArray($dataStyle);
}

$sheet4->getColumnDimension('A')->setWidth(8);
$sheet4->getColumnDimension('B')->setWidth(30);
$sheet4->getColumnDimension('C')->setWidth(18);

// =====================
// SAYFA 5: HAM VERİ (opsiyonel)
// =====================
if ($includeRaw && !empty($rawData)) {
    $sheet5 = $spreadsheet->createSheet();
    $sheet5->setTitle('Ham Veriler');

    $sheet5->setCellValue('A1', 'Tarih');
    $sheet5->setCellValue('B1', 'Telefon');
    $sheet5->setCellValue('C1', 'Gönderici');
    $sheet5->setCellValue('D1', 'Tip');
    $sheet5->setCellValue('E1', 'İçerik');
    $sheet5->setCellValue('F1', 'Departman');
    $sheet5->setCellValue('G1', 'Anahtar Kelime');
    $sheet5->setCellValue('H1', 'Yön');
    $sheet5->getStyle('A1:H1')->applyFromArray($headerStyle);

    $row = 1;
    foreach ($rawData as $log) {
        $row++;
        $sheet5->setCellValue('A' . $row, $log['created_at']);
        $sheet5->setCellValue('B' . $row, $log['phone_number']);
        $sheet5->setCellValue('C' . $row, $log['sender_name'] ?? '');
        $sheet5->setCellValue('D' . $row, $log['message_type'] ?? 'text');
        $sheet5->setCellValue('E' . $row, mb_substr($log['content'] ?? '', 0, 200));
        $sheet5->setCellValue('F' . $row, $log['department_name'] ?? 'N/A');
        $sheet5->setCellValue('G' . $row, $log['matched_keyword'] ?? '');
        $sheet5->setCellValue('H' . $row, $log['direction'] ?? 'incoming');
    }

    $sheet5->getColumnDimension('A')->setWidth(18);
    $sheet5->getColumnDimension('B')->setWidth(15);
    $sheet5->getColumnDimension('C')->setWidth(15);
    $sheet5->getColumnDimension('D')->setWidth(10);
    $sheet5->getColumnDimension('E')->setWidth(50);
    $sheet5->getColumnDimension('F')->setWidth(15);
    $sheet5->getColumnDimension('G')->setWidth(15);
    $sheet5->getColumnDimension('H')->setWidth(10);
}

// İlk sayfaya dön
$spreadsheet->setActiveSheetIndex(0);

// Excel dosyasını indir
$filename = 'whatsapp_rapor_' . date('Ymd_His') . '.xlsx';

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
