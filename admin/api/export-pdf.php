<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

use App\Repositories\StatsRepository;
use TCPDF;

// Tarih parametreleri
$startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-7 days'));
$endDate = $_GET['end_date'] ?? date('Y-m-d');

try {
    $statsRepo = new StatsRepository();
    $summary = $statsRepo->getSummary($startDate, $endDate);
    $departments = $statsRepo->getDepartmentPerformance($startDate, $endDate);
    $topKeywords = $statsRepo->getTopKeywords($startDate, $endDate, 10);
} catch (\Exception $e) {
    http_response_code(500);
    echo "Veri alınamadı: " . $e->getMessage();
    exit;
}

// TCPDF kontrolü
if (!class_exists('TCPDF')) {
    http_response_code(500);
    echo "TCPDF kütüphanesi yüklü değil. Lütfen 'composer install' çalıştırın.";
    exit;
}

// PDF oluştur
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Belge bilgileri
$pdf->SetCreator('WhatsApp Router');
$pdf->SetAuthor('WhatsApp Router');
$pdf->SetTitle('Mesaj İstatistikleri Raporu');
$pdf->SetSubject('Mesaj İstatistikleri');

// Varsayılan başlık ve altbilgiyi kaldır
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(true);
$pdf->setFooterData(['footer_text' => 'WhatsApp Router - Mesaj İstatistikleri Raporu']);

// Varsayılan font
$pdf->SetFont('dejavusans', '', 10);

// Kenar boşlukları
$pdf->SetMargins(15, 15, 15);
$pdf->SetAutoPageBreak(true, 15);

// Sayfa ekle
$pdf->AddPage();

// Başlık
$pdf->SetFont('dejavusans', 'B', 18);
$pdf->SetTextColor(0, 168, 132); // WhatsApp yeşili
$pdf->Cell(0, 15, 'WhatsApp Router', 0, 1, 'C');

$pdf->SetFont('dejavusans', '', 14);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 10, 'Mesaj İstatistikleri Raporu', 0, 1, 'C');

$pdf->SetFont('dejavusans', '', 10);
$pdf->SetTextColor(128, 128, 128);
$pdf->Cell(0, 8, date('d.m.Y', strtotime($startDate)) . ' - ' . date('d.m.Y', strtotime($endDate)), 0, 1, 'C');
$pdf->Cell(0, 8, 'Oluşturulma: ' . date('d.m.Y H:i'), 0, 1, 'C');

$pdf->Ln(10);

// Genel İstatistikler Bölümü
$pdf->SetFont('dejavusans', 'B', 12);
$pdf->SetTextColor(0, 168, 132);
$pdf->Cell(0, 8, 'GENEL İSTATİSTİKLER', 0, 1, 'L');
$pdf->SetDrawColor(0, 168, 132);
$pdf->Line(15, $pdf->GetY(), 195, $pdf->GetY());
$pdf->Ln(5);

$pdf->SetFont('dejavusans', '', 10);
$pdf->SetTextColor(0, 0, 0);

// İstatistik tablosu
$statsData = [
    ['Toplam Mesaj', number_format($summary['total_messages'] ?? 0)],
    ['Gelen Mesaj', number_format($summary['incoming_messages'] ?? 0)],
    ['Giden Mesaj', number_format($summary['outgoing_messages'] ?? 0)],
    ['Benzersiz Kullanıcı', number_format($summary['unique_users'] ?? 0)],
    ['Otomatik Yanıt', number_format($summary['auto_reply_count'] ?? 0)],
    ['Email Gönderimi', number_format($summary['email_sent_count'] ?? 0)],
];

$pdf->SetFillColor(240, 240, 240);
foreach ($statsData as $i => $row) {
    $fill = $i % 2 === 0;
    $pdf->Cell(90, 8, $row[0], 1, 0, 'L', $fill);
    $pdf->Cell(90, 8, $row[1], 1, 1, 'R', $fill);
}

$pdf->Ln(10);

// Departman Performansı
$pdf->SetFont('dejavusans', 'B', 12);
$pdf->SetTextColor(0, 168, 132);
$pdf->Cell(0, 8, 'DEPARTMAN PERFORMANSI', 0, 1, 'L');
$pdf->Line(15, $pdf->GetY(), 195, $pdf->GetY());
$pdf->Ln(5);

$pdf->SetFont('dejavusans', '', 9);
$pdf->SetTextColor(0, 0, 0);

// Tablo başlıkları
$pdf->SetFont('dejavusans', 'B', 9);
$pdf->SetFillColor(0, 168, 132);
$pdf->SetTextColor(255, 255, 255);
$pdf->Cell(50, 7, 'Departman', 1, 0, 'L', true);
$pdf->Cell(30, 7, 'Mesaj', 1, 0, 'C', true);
$pdf->Cell(30, 7, 'Kullanıcı', 1, 0, 'C', true);
$pdf->Cell(35, 7, 'Oto. Yanıt', 1, 0, 'C', true);
$pdf->Cell(35, 7, 'Email', 1, 1, 'C', true);

$pdf->SetFont('dejavusans', '', 9);
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFillColor(240, 240, 240);

foreach ($departments as $i => $dept) {
    $fill = $i % 2 === 0;
    $pdf->Cell(50, 7, $dept['name'] ?? 'N/A', 1, 0, 'L', $fill);
    $pdf->Cell(30, 7, number_format($dept['total_messages'] ?? 0), 1, 0, 'C', $fill);
    $pdf->Cell(30, 7, number_format($dept['unique_users'] ?? 0), 1, 0, 'C', $fill);
    $pdf->Cell(35, 7, number_format($dept['auto_reply_count'] ?? 0), 1, 0, 'C', $fill);
    $pdf->Cell(35, 7, number_format($dept['email_sent_count'] ?? 0), 1, 1, 'C', $fill);
}

if (empty($departments)) {
    $pdf->Cell(180, 7, 'Veri bulunamadı', 1, 1, 'C');
}

$pdf->Ln(10);

// En Çok Kullanılan Anahtar Kelimeler
if (!empty($topKeywords)) {
    $pdf->SetFont('dejavusans', 'B', 12);
    $pdf->SetTextColor(0, 168, 132);
    $pdf->Cell(0, 8, 'EN ÇOK KULLANILAN ANAHTAR KELİMELER', 0, 1, 'L');
    $pdf->Line(15, $pdf->GetY(), 195, $pdf->GetY());
    $pdf->Ln(5);

    $pdf->SetFont('dejavusans', 'B', 9);
    $pdf->SetFillColor(0, 168, 132);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->Cell(20, 7, '#', 1, 0, 'C', true);
    $pdf->Cell(100, 7, 'Anahtar Kelime', 1, 0, 'L', true);
    $pdf->Cell(60, 7, 'Kullanım Sayısı', 1, 1, 'C', true);

    $pdf->SetFont('dejavusans', '', 9);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFillColor(240, 240, 240);

    foreach ($topKeywords as $i => $keyword) {
        $fill = $i % 2 === 0;
        $pdf->Cell(20, 7, $i + 1, 1, 0, 'C', $fill);
        $pdf->Cell(100, 7, $keyword['keyword'], 1, 0, 'L', $fill);
        $pdf->Cell(60, 7, number_format($keyword['count']), 1, 1, 'C', $fill);
    }
}

// PDF çıktısı
$filename = 'whatsapp_rapor_' . date('Ymd_His') . '.pdf';
$pdf->Output($filename, 'D');
