<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

use App\Repositories\StatsRepository;
use App\Repositories\DepartmentRepository;

$pageTitle = 'Raporlar';
$currentPage = 'reports';

// Varsayılan tarih aralığı (son 7 gün)
$endDate = date('Y-m-d');
$startDate = date('Y-m-d', strtotime('-7 days'));

// URL parametrelerinden tarih al
if (!empty($_GET['start_date'])) {
    $startDate = $_GET['start_date'];
}
if (!empty($_GET['end_date'])) {
    $endDate = $_GET['end_date'];
}

$period = $_GET['period'] ?? 'week';
$errorMessage = null;

$defaultSummary = [
    'total_messages' => 0,
    'incoming_messages' => 0,
    'outgoing_messages' => 0,
    'unique_users' => 0,
    'auto_reply_count' => 0,
    'email_sent_count' => 0,
];

try {
    $statsRepo = new StatsRepository();
    $deptRepo = new DepartmentRepository();

    $summary = $statsRepo->getSummary($startDate, $endDate);
    // fetch() false döndürebilir
    if (!$summary) {
        $summary = $defaultSummary;
    }
    $departments = $statsRepo->getDepartmentPerformance($startDate, $endDate);
    $topKeywords = $statsRepo->getTopKeywords($startDate, $endDate, 10);
} catch (\Exception $e) {
    $errorMessage = 'Veritabanı hatası: ' . $e->getMessage();
    $summary = $defaultSummary;
    $departments = [];
    $topKeywords = [];
}

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($errorMessage): ?>
<div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
    <i class="bi bi-exclamation-triangle me-2"></i>
    <?= htmlspecialchars($errorMessage) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">
        <i class="bi bi-bar-chart-line me-2"></i>Raporlar ve Analitik
    </h4>
    <div class="d-flex gap-2">
        <a href="/admin/api/export-excel.php?start_date=<?= $startDate ?>&end_date=<?= $endDate ?>" class="btn btn-success btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i>Excel
        </a>
        <a href="/admin/api/export-pdf.php?start_date=<?= $startDate ?>&end_date=<?= $endDate ?>" class="btn btn-danger btn-sm">
            <i class="bi bi-file-earmark-pdf me-1"></i>PDF
        </a>
    </div>
</div>

<!-- Tarih Filtresi -->
<div class="card mb-4">
    <div class="card-body">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-auto">
                <label class="form-label small">Hızlı Seçim</label>
                <select class="form-select form-select-sm" id="quickPeriod">
                    <option value="">Özel Tarih</option>
                    <option value="today" <?= $period === 'today' ? 'selected' : '' ?>>Bugün</option>
                    <option value="yesterday" <?= $period === 'yesterday' ? 'selected' : '' ?>>Dün</option>
                    <option value="week" <?= $period === 'week' ? 'selected' : '' ?>>Son 7 Gün</option>
                    <option value="month" <?= $period === 'month' ? 'selected' : '' ?>>Son 30 Gün</option>
                    <option value="quarter" <?= $period === 'quarter' ? 'selected' : '' ?>>Son 90 Gün</option>
                    <option value="year" <?= $period === 'year' ? 'selected' : '' ?>>Son 1 Yıl</option>
                </select>
            </div>
            <div class="col-auto">
                <label class="form-label small">Başlangıç</label>
                <input type="date" class="form-control form-control-sm" name="start_date" id="startDate" value="<?= $startDate ?>">
            </div>
            <div class="col-auto">
                <label class="form-label small">Bitiş</label>
                <input type="date" class="form-control form-control-sm" name="end_date" id="endDate" value="<?= $endDate ?>">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-search me-1"></i>Filtrele
                </button>
            </div>
        </form>
    </div>
</div>

<!-- KPI Kartları -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stats-label">Toplam Mesaj</div>
                        <div class="stats-value"><?= number_format($summary['total_messages'] ?? 0) ?></div>
                        <div class="stats-sub text-success">
                            <i class="bi bi-arrow-down-left"></i> <?= number_format($summary['incoming_messages'] ?? 0) ?> gelen
                        </div>
                    </div>
                    <div class="stats-icon bg-primary bg-opacity-10">
                        <i class="bi bi-chat-dots text-primary"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stats-label">Benzersiz Kullanıcı</div>
                        <div class="stats-value"><?= number_format($summary['unique_users'] ?? 0) ?></div>
                        <div class="stats-sub text-muted">
                            Farklı telefon numarası
                        </div>
                    </div>
                    <div class="stats-icon bg-info bg-opacity-10">
                        <i class="bi bi-people text-info"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stats-label">Otomatik Yanıt</div>
                        <div class="stats-value"><?= number_format($summary['auto_reply_count'] ?? 0) ?></div>
                        <?php
                        $autoReplyRate = ($summary['incoming_messages'] ?? 0) > 0
                            ? round(($summary['auto_reply_count'] ?? 0) / $summary['incoming_messages'] * 100)
                            : 0;
                        ?>
                        <div class="stats-sub text-success">
                            %<?= $autoReplyRate ?> yanıt oranı
                        </div>
                    </div>
                    <div class="stats-icon bg-success bg-opacity-10">
                        <i class="bi bi-reply text-success"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stats-label">Email Gönderimi</div>
                        <div class="stats-value"><?= number_format($summary['email_sent_count'] ?? 0) ?></div>
                        <?php
                        $emailRate = ($summary['incoming_messages'] ?? 0) > 0
                            ? round(($summary['email_sent_count'] ?? 0) / $summary['incoming_messages'] * 100)
                            : 0;
                        ?>
                        <div class="stats-sub text-warning">
                            %<?= $emailRate ?> yönlendirme
                        </div>
                    </div>
                    <div class="stats-icon bg-warning bg-opacity-10">
                        <i class="bi bi-envelope text-warning"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Grafikler -->
<div class="row g-4 mb-4">
    <!-- Mesaj Trendi -->
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="bi bi-graph-up me-2"></i>Mesaj Trendi</h6>
                <div class="btn-group btn-group-sm" role="group">
                    <button type="button" class="btn btn-outline-secondary active" data-group="day">Günlük</button>
                    <button type="button" class="btn btn-outline-secondary" data-group="week">Haftalık</button>
                    <button type="button" class="btn btn-outline-secondary" data-group="month">Aylık</button>
                </div>
            </div>
            <div class="card-body">
                <div style="height: 300px;">
                    <canvas id="trendChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Departman Dağılımı -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">
                <h6 class="mb-0"><i class="bi bi-pie-chart me-2"></i>Departman Dağılımı</h6>
            </div>
            <div class="card-body">
                <div style="height: 300px;">
                    <canvas id="departmentChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Saat Bazlı Dağılım -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">
                <h6 class="mb-0"><i class="bi bi-clock me-2"></i>Saat Bazlı Yoğunluk</h6>
            </div>
            <div class="card-body">
                <div style="height: 250px;">
                    <canvas id="hourlyChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Hafta Günleri Dağılımı -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">
                <h6 class="mb-0"><i class="bi bi-calendar-week me-2"></i>Hafta Günleri Dağılımı</h6>
            </div>
            <div class="card-body">
                <div style="height: 250px;">
                    <canvas id="weekdayChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Mesaj Tipleri -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">
                <h6 class="mb-0"><i class="bi bi-collection me-2"></i>Mesaj Tipleri</h6>
            </div>
            <div class="card-body">
                <div style="height: 250px;">
                    <canvas id="messageTypeChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Departman Performansı -->
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header">
                <h6 class="mb-0"><i class="bi bi-speedometer2 me-2"></i>Departman Performansı</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Departman</th>
                                <th class="text-center">Mesaj</th>
                                <th class="text-center">Kullanıcı</th>
                                <th class="text-center">Oto. Yanıt</th>
                                <th class="text-center">Email</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($departments as $dept): ?>
                            <tr>
                                <td>
                                    <span class="badge bg-primary bg-opacity-10 text-primary">
                                        <?= htmlspecialchars($dept['name']) ?>
                                    </span>
                                </td>
                                <td class="text-center"><?= number_format($dept['total_messages'] ?? 0) ?></td>
                                <td class="text-center"><?= number_format($dept['unique_users'] ?? 0) ?></td>
                                <td class="text-center"><?= number_format($dept['auto_reply_count'] ?? 0) ?></td>
                                <td class="text-center"><?= number_format($dept['email_sent_count'] ?? 0) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($departments)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">Veri bulunamadı</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- En Çok Kullanılan Anahtar Kelimeler -->
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">
                <h6 class="mb-0"><i class="bi bi-hash me-2"></i>En Çok Kullanılan Anahtar Kelimeler</h6>
            </div>
            <div class="card-body">
                <?php if (!empty($topKeywords)): ?>
                <?php
                    $maxCount = max(array_column($topKeywords, 'count'));
                    $keywordColors = ['#00a884', '#34B7F1', '#9b59b6', '#e74c3c', '#f39c12', '#1abc9c', '#3498db', '#e91e63', '#00bcd4', '#ff5722'];
                ?>
                <div class="keyword-list">
                    <?php foreach ($topKeywords as $index => $keyword): ?>
                    <?php
                        $percent = $maxCount > 0 ? round(($keyword['count'] / $maxCount) * 100) : 0;
                        $color = $keywordColors[$index % count($keywordColors)];
                    ?>
                    <div class="keyword-item mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <div class="d-flex align-items-center">
                                <span class="keyword-rank" style="background: <?= $color ?>20; color: <?= $color ?>;">
                                    <?= $index + 1 ?>
                                </span>
                                <span class="keyword-text"><?= htmlspecialchars($keyword['keyword']) ?></span>
                            </div>
                            <span class="keyword-count"><?= number_format($keyword['count']) ?></span>
                        </div>
                        <div class="progress keyword-progress">
                            <div class="progress-bar" style="width: <?= $percent ?>%; background: <?= $color ?>;"></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="text-center py-4">
                    <i class="bi bi-search text-muted" style="font-size: 2rem;"></i>
                    <p class="text-muted mt-2 mb-0">Henüz anahtar kelime verisi yok</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Özet Bilgiler -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">
                <h6 class="mb-0"><i class="bi bi-info-circle me-2"></i>Rapor Özeti</h6>
            </div>
            <div class="card-body text-white">
                <div class="row g-3">
                    <div class="col-6 text-white">
                        <div class="border rounded p-3 text-center">
                            <div class="text-muted small">Tarih Aralığı</div>
                            <div class="fw-semibold"><?= date('d.m.Y', strtotime($startDate)) ?> - <?= date('d.m.Y', strtotime($endDate)) ?></div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="border rounded p-3 text-center">
                            <div class="text-muted small">Günlük Ortalama</div>
                            <?php
                            $days = max(1, (strtotime($endDate) - strtotime($startDate)) / 86400 + 1);
                            $dailyAvg = round(($summary['total_messages'] ?? 0) / $days);
                            ?>
                            <div class="fw-semibold"><?= number_format($dailyAvg) ?> mesaj</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="border rounded p-3 text-center">
                            <div class="text-muted small">Giden/Gelen Oranı</div>
                            <?php
                            $ratio = ($summary['incoming_messages'] ?? 0) > 0
                                ? round(($summary['outgoing_messages'] ?? 0) / $summary['incoming_messages'] * 100)
                                : 0;
                            ?>
                            <div class="fw-semibold">%<?= $ratio ?></div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="border rounded p-3 text-center">
                            <div class="text-muted small">Aktif Departman</div>
                            <div class="fw-semibold"><?= count(array_filter($departments, fn($d) => ($d['total_messages'] ?? 0) > 0)) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="/admin/assets/js/charts.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const startDate = '<?= $startDate ?>';
    const endDate = '<?= $endDate ?>';
    let currentGroupBy = 'day';

    // Trend Chart
    let trendChart = null;

    async function loadTrendChart(groupBy = 'day') {
        const data = await fetchStats('timeseries', {
            start_date: startDate,
            end_date: endDate,
            group_by: groupBy
        });

        if (!data || !data.success) return;

        const chartData = formatTimeSeriesData(data.data, 'period', ['total', 'incoming', 'outgoing']);
        chartData.datasets[0].label = 'Toplam';
        chartData.datasets[1].label = 'Gelen';
        chartData.datasets[2].label = 'Giden';

        const ctx = document.getElementById('trendChart').getContext('2d');

        if (trendChart) {
            trendChart.destroy();
        }

        trendChart = createLineChart(ctx, chartData);
    }

    // Department Chart
    async function loadDepartmentChart() {
        const data = await fetchStats('departments', {
            start_date: startDate,
            end_date: endDate
        });

        if (!data || !data.success) return;

        const chartData = formatDepartmentData(data.data);
        const ctx = document.getElementById('departmentChart').getContext('2d');
        createDoughnutChart(ctx, chartData);
    }

    // Hourly Chart
    async function loadHourlyChart() {
        const data = await fetchStats('hourly', {
            start_date: startDate,
            end_date: endDate
        });

        if (!data || !data.success) return;

        const chartData = formatHourlyData(data.data);
        const ctx = document.getElementById('hourlyChart').getContext('2d');
        createBarChart(ctx, chartData);
    }

    // Weekday Chart
    async function loadWeekdayChart() {
        const data = await fetchStats('weekday', {
            start_date: startDate,
            end_date: endDate
        });

        if (!data || !data.success) return;

        const chartData = formatWeekdayData(data.data);
        const ctx = document.getElementById('weekdayChart').getContext('2d');
        createBarChart(ctx, chartData);
    }

    // Message Type Chart
    async function loadMessageTypeChart() {
        const data = await fetchStats('message_types', {
            start_date: startDate,
            end_date: endDate
        });

        if (!data || !data.success) return;

        const chartData = formatMessageTypeData(data.data);
        const ctx = document.getElementById('messageTypeChart').getContext('2d');
        createDoughnutChart(ctx, chartData);
    }

    // Load all charts
    loadTrendChart();
    loadDepartmentChart();
    loadHourlyChart();
    loadWeekdayChart();
    loadMessageTypeChart();

    // Group by buttons
    document.querySelectorAll('[data-group]').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('[data-group]').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            loadTrendChart(this.dataset.group);
        });
    });

    // Quick period selector
    document.getElementById('quickPeriod').addEventListener('change', function() {
        const range = getDateRange(this.value);
        if (this.value) {
            document.getElementById('startDate').value = range.start;
            document.getElementById('endDate').value = range.end;
        }
    });
});
</script>

<style>
.stats-card {
    border: none;
    background: var(--bg-card);
}
.stats-label {
    font-size: 0.75rem;
    color: var(--text-secondary);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.stats-value {
    font-size: 1.75rem;
    font-weight: 600;
    color: var(--text-primary);
    line-height: 1.2;
}
.stats-sub {
    font-size: 0.8rem;
    margin-top: 0.25rem;
}
.stats-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
}

/* Keyword Styles */
.keyword-item {
    padding: 0.5rem 0;
}
.keyword-rank {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.75rem;
    font-weight: 600;
    margin-right: 12px;
}
.keyword-text {
    font-size: 0.9rem;
    color: var(--text-primary, #e9edef);
}
.keyword-count {
    font-size: 0.85rem;
    font-weight: 600;
    color: var(--text-secondary, #8696a0);
}
.keyword-progress {
    height: 6px;
    background: var(--bg-card, #2a3942);
    border-radius: 3px;
    overflow: hidden;
}
.keyword-progress .progress-bar {
    border-radius: 3px;
    transition: width 0.6s ease;
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
