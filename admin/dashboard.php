<?php

declare(strict_types=1);

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';

require_once __DIR__ . '/includes/auth.php';

use App\Repositories\MessageLogRepository;
use App\Repositories\DepartmentRepository;
use App\Repositories\RoutingRuleRepository;

$logRepo = new MessageLogRepository();
$deptRepo = new DepartmentRepository();
$ruleRepo = new RoutingRuleRepository();

$stats = $logRepo->getStats();
$departments = $deptRepo->getAll();
$recentLogs = $logRepo->getRecent(10);

require_once __DIR__ . '/includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h2><i class="bi bi-grid-1x2-fill me-2"></i>Dashboard</h2>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card bg-primary h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-subtitle mb-1 text-muted">Bugün</h6>
                        <h3 class="card-title mb-0"><?= number_format($stats['today']) ?></h3>
                    </div>
                    <i class="bi bi-chat-dots text-muted" style="font-size: 2rem; opacity: 0.3;"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-subtitle mb-1 text-muted">Bu Hafta</h6>
                        <h3 class="card-title mb-0"><?= number_format($stats['week']) ?></h3>
                    </div>
                    <i class="bi bi-calendar-week text-muted" style="font-size: 2rem; opacity: 0.3;"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-subtitle mb-1 text-muted">Bu Ay</h6>
                        <h3 class="card-title mb-0"><?= number_format($stats['month']) ?></h3>
                    </div>
                    <i class="bi bi-calendar-month text-muted" style="font-size: 2rem; opacity: 0.3;"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-subtitle mb-1 text-muted">Kullanıcı</h6>
                        <h3 class="card-title mb-0"><?= number_format($stats['unique_users']) ?></h3>
                    </div>
                    <i class="bi bi-people text-muted" style="font-size: 2rem; opacity: 0.3;"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Mini Trend Grafiği -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="bi bi-graph-up me-2"></i>Son 7 Gün Mesaj Trendi</h6>
                <a href="/admin/reports.php" class="btn btn-sm btn-outline-primary">Detaylı Raporlar</a>
            </div>
            <div class="card-body">
                <div style="height: 150px;">
                    <canvas id="miniTrendChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="bi bi-clock-history me-2"></i>Son Mesajlar</h6>
                <a href="/admin/logs.php" class="btn btn-sm btn-secondary">Tümünü Gör</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recentLogs)): ?>
                    <div class="empty-state">
                        <i class="bi bi-chat-square-text"></i>
                        <p>Henüz mesaj yok</p>
                    </div>
                <?php else: ?>
                    <div class="message-list">
                        <?php foreach ($recentLogs as $log): ?>
                            <div class="message-item">
                                <div class="message-avatar">
                                    <i class="bi bi-person"></i>
                                </div>
                                <div class="message-content">
                                    <div class="message-header">
                                        <span class="message-sender"><?= htmlspecialchars($log['sender_name'] ?? 'Bilinmiyor') ?></span>
                                        <span class="message-time"><?= date('d.m H:i', strtotime($log['created_at'])) ?></span>
                                    </div>
                                    <div class="message-text">
                                        <?= htmlspecialchars(mb_substr($log['content'] ?? '', 0, 80)) ?>
                                    </div>
                                    <div class="mt-1">
                                        <span class="badge bg-secondary"><?= htmlspecialchars($log['department_name'] ?? 'N/A') ?></span>
                                        <?php if ($log['auto_reply_sent']): ?>
                                            <span class="badge bg-success">Yanıtlandı</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0"><i class="bi bi-pie-chart me-2"></i>Departman Dağılımı</h6>
            </div>
            <div class="card-body">
                <?php if (empty($stats['by_department'])): ?>
                    <div class="empty-state py-4">
                        <i class="bi bi-bar-chart"></i>
                        <p>Henüz veri yok</p>
                    </div>
                <?php else: ?>
                    <div style="height: 200px;">
                        <canvas id="departmentPieChart"></canvas>
                    </div>
                    <div class="mt-3">
                        <?php
                        $total = array_sum(array_column($stats['by_department'], 'count'));
                        $colors = ['#00a884', '#34B7F1', '#FFA500', '#FF4444', '#8696a0'];
                        ?>
                        <?php foreach ($stats['by_department'] as $i => $dept): ?>
                            <?php $percent = $total > 0 ? round(($dept['count'] / $total) * 100) : 0; ?>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small">
                                    <span class="d-inline-block rounded-circle me-2" style="width:10px;height:10px;background:<?= $colors[$i % count($colors)] ?>"></span>
                                    <?= htmlspecialchars($dept['name']) ?>
                                </span>
                                <span class="small text-muted"><?= $dept['count'] ?> (<?= $percent ?>%)</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card mt-4">
            <div class="card-header">
                <h6 class="mb-0"><i class="bi bi-lightning me-2"></i>Hızlı İşlemler</h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="/admin/departments.php" class="btn btn-secondary">
                        <i class="bi bi-plus-lg me-2"></i>Yeni Departman
                    </a>
                    <a href="/admin/rules.php" class="btn btn-secondary">
                        <i class="bi bi-plus-lg me-2"></i>Yeni Kural
                    </a>
                    <a href="/admin/logs.php" class="btn btn-secondary">
                        <i class="bi bi-search me-2"></i>Mesaj Ara
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="/admin/assets/js/charts.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Departman Pie Chart
    <?php if (!empty($stats['by_department'])): ?>
    const deptData = <?= json_encode($stats['by_department']) ?>;
    const deptCtx = document.getElementById('departmentPieChart');
    if (deptCtx) {
        new Chart(deptCtx, {
            type: 'doughnut',
            data: {
                labels: deptData.map(d => d.name),
                datasets: [{
                    data: deptData.map(d => parseInt(d.count)),
                    backgroundColor: ['#00a884', '#34B7F1', '#FFA500', '#FF4444', '#8696a0'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }
    <?php endif; ?>

    // Mini Trend Chart
    const trendCtx = document.getElementById('miniTrendChart');
    if (trendCtx) {
        fetchStats('timeseries', {
            start_date: '<?= date('Y-m-d', strtotime('-7 days')) ?>',
            end_date: '<?= date('Y-m-d') ?>',
            group_by: 'day'
        }).then(data => {
            if (data && data.success) {
                new Chart(trendCtx, {
                    type: 'line',
                    data: {
                        labels: data.data.map(d => d.period.split('-').slice(1).join('/')),
                        datasets: [{
                            data: data.data.map(d => parseInt(d.total)),
                            borderColor: '#00a884',
                            backgroundColor: 'rgba(0, 168, 132, 0.1)',
                            fill: true,
                            tension: 0.4,
                            pointRadius: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { display: false },
                            y: { display: false, beginAtZero: true }
                        }
                    }
                });
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
