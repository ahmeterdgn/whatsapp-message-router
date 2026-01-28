<?php

declare(strict_types=1);

$pageTitle = 'Mesajlar';
$currentPage = 'logs';

require_once __DIR__ . '/includes/auth.php';

use App\Repositories\MessageLogRepository;
use App\Repositories\DepartmentRepository;

$logRepo = new MessageLogRepository();
$deptRepo = new DepartmentRepository();

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 25;
$offset = ($page - 1) * $limit;

$filters = [
    'phone' => $_GET['phone'] ?? '',
    'content' => $_GET['content'] ?? '',
    'department_id' => $_GET['department_id'] ?? '',
    'date_from' => $_GET['date_from'] ?? '',
    'date_to' => $_GET['date_to'] ?? '',
    'direction' => $_GET['direction'] ?? '',
];

$logs = $logRepo->search(array_filter($filters), $limit, $offset);
$total = $logRepo->count(array_filter($filters));
$totalPages = ceil($total / $limit);
$departments = $deptRepo->getAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-6">
        <h2><i class="bi bi-chat-left-text-fill me-2"></i>Mesajlar</h2>
    </div>
    <div class="col-md-6 text-end">
        <span class="text-muted">Toplam: <?= number_format($total) ?> mesaj</span>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-2">
                <label class="form-label">Telefon</label>
                <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($filters['phone']) ?>" placeholder="905...">
            </div>
            <div class="col-md-2">
                <label class="form-label">Mesaj İçeriği</label>
                <input type="text" name="content" class="form-control" value="<?= htmlspecialchars($filters['content']) ?>" placeholder="Arama...">
            </div>
            <div class="col-md-2">
                <label class="form-label">Departman</label>
                <select name="department_id" class="form-select">
                    <option value="">Tümü</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?= $dept['id'] ?>" <?= $filters['department_id'] == $dept['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($dept['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label">Yön</label>
                <select name="direction" class="form-select">
                    <option value="">Tümü</option>
                    <option value="incoming" <?= $filters['direction'] === 'incoming' ? 'selected' : '' ?>>Gelen</option>
                    <option value="outgoing" <?= $filters['direction'] === 'outgoing' ? 'selected' : '' ?>>Giden</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Başlangıç</label>
                <input type="date" name="date_from" class="form-control" value="<?= $filters['date_from'] ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Bitiş</label>
                <input type="date" name="date_to" class="form-control" value="<?= $filters['date_to'] ?>">
            </div>
            <div class="col-md-1 d-flex align-items-end gap-1">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search"></i>
                </button>
                <a href="/admin/logs.php" class="btn btn-secondary" title="Temizle">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Logs Table -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Tarih</th>
                        <th>Gönderen</th>
                        <th>Mesaj</th>
                        <th>Departman</th>
                        <th>Durum</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <div class="empty-state">
                                    <i class="bi bi-inbox"></i>
                                    <p>Mesaj bulunamadı</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr style="cursor: pointer;" onclick="showDetail(<?= htmlspecialchars(json_encode($log)) ?>)">
                                <td style="white-space: nowrap;">
                                    <?= date('d.m.Y', strtotime($log['created_at'])) ?><br>
                                    <small class="text-muted"><?= date('H:i', strtotime($log['created_at'])) ?></small>
                                </td>
                                <td>
                                    <?php if (($log['direction'] ?? 'incoming') === 'outgoing'): ?>
                                        <span class="badge bg-primary me-1" title="Giden mesaj"><i class="bi bi-arrow-right"></i></span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary me-1" title="Gelen mesaj"><i class="bi bi-arrow-left"></i></span>
                                    <?php endif; ?>
                                    <strong><?= htmlspecialchars($log['sender_name'] ?? 'Bilinmiyor') ?></strong><br>
                                    <small class="text-muted"><?= htmlspecialchars($log['phone_number']) ?></small>
                                </td>
                                <td style="max-width: 300px;">
                                    <?php if (!empty($log['media_id'])): ?>
                                        <span class="media-badge me-1">
                                            <i class="bi bi-<?= getMediaIcon($log['message_type']) ?>"></i>
                                            <?= getMediaLabel($log['message_type']) ?>
                                        </span>
                                    <?php endif; ?>
                                    <span class="text-truncate d-inline-block" style="max-width: 200px; vertical-align: middle;">
                                        <?= htmlspecialchars(mb_substr($log['content'] ?? '', 0, 60)) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?= htmlspecialchars($log['department_name'] ?? 'N/A') ?></span>
                                    <?php if ($log['matched_keyword']): ?>
                                        <br><small class="text-muted">Keyword: <?= htmlspecialchars($log['matched_keyword']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($log['email_sent']): ?>
                                        <span class="badge bg-success"><i class="bi bi-envelope-check"></i></span>
                                    <?php else: ?>
                                        <span class="badge bg-danger"><i class="bi bi-envelope-x"></i></span>
                                    <?php endif; ?>
                                    <?php if ($log['auto_reply_sent']): ?>
                                        <span class="badge bg-success"><i class="bi bi-reply-fill"></i></span>
                                    <?php endif; ?>
                                </td>
                                <td onclick="event.stopPropagation();">
                                    <button type="button" class="btn btn-sm btn-secondary" onclick="showDetail(<?= htmlspecialchars(json_encode($log)) ?>)">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="card-footer">
            <nav>
                <ul class="pagination mb-0 justify-content-center">
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?= http_build_query(array_merge($filters, ['page' => $page - 1])) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php
                    $start = max(1, $page - 2);
                    $end = min($totalPages, $page + 2);
                    for ($i = $start; $i <= $end; $i++):
                    ?>
                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                            <a class="page-link" href="?<?= http_build_query(array_merge($filters, ['page' => $i])) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?= http_build_query(array_merge($filters, ['page' => $page + 1])) ?>">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<!-- Message Detail Modal -->
<div class="modal fade" id="detailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-chat-left-text me-2"></i>Mesaj Detayı</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Gönderen</label>
                        <div class="fw-bold" id="detailSender">-</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Telefon</label>
                        <div id="detailPhone">-</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Tarih</label>
                        <div id="detailDate">-</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Mesaj Tipi</label>
                        <div id="detailType">-</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Departman</label>
                        <div id="detailDepartment">-</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Eşleşen Keyword</label>
                        <div id="detailKeyword">-</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label text-muted small">Durum</label>
                        <div id="detailStatus">-</div>
                    </div>

                    <!-- Media Container -->
                    <div class="col-12" id="detailMediaContainer" style="display: none;">
                        <label class="form-label text-muted small">Medya</label>
                        <div id="detailMedia" class="p-3 rounded text-center" style="background: var(--bg-main);">
                            <div id="mediaLoading" class="text-muted">
                                <i class="bi bi-hourglass-split"></i> Yükleniyor...
                            </div>
                            <img id="detailImage" class="message-image-full" style="display: none;" onclick="window.open(this.src, '_blank')">
                            <div id="mediaError" class="text-danger" style="display: none;">
                                <i class="bi bi-exclamation-triangle"></i> Medya yüklenemedi
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label text-muted small">Mesaj İçeriği</label>
                        <div class="p-3 rounded" style="background: var(--bg-main); white-space: pre-wrap; max-height: 300px; overflow-y: auto;" id="detailContent">-</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <a href="#" id="viewConversationBtn" class="btn btn-primary me-auto">
                    <i class="bi bi-chat-dots me-1"></i>Tüm Sohbeti Gör
                </a>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
            </div>
        </div>
    </div>
</div>

<?php
function getMediaIcon(string $type): string {
    return match($type) {
        'image' => 'image',
        'video' => 'camera-video',
        'audio' => 'mic',
        'document' => 'file-earmark',
        'sticker' => 'emoji-smile',
        default => 'paperclip'
    };
}

function getMediaLabel(string $type): string {
    return match($type) {
        'image' => 'Görsel',
        'video' => 'Video',
        'audio' => 'Ses',
        'document' => 'Dosya',
        'sticker' => 'Sticker',
        default => 'Medya'
    };
}
?>

<script>
function showDetail(log) {
    document.getElementById('detailSender').textContent = log.sender_name || 'Bilinmiyor';
    document.getElementById('detailPhone').textContent = log.phone_number || '-';
    document.getElementById('detailDate').textContent = log.created_at ? new Date(log.created_at).toLocaleString('tr-TR') : '-';
    document.getElementById('detailType').innerHTML = '<span class="badge bg-secondary">' + (log.message_type || 'text') + '</span>';
    document.getElementById('detailDepartment').innerHTML = '<span class="badge bg-info">' + (log.department_name || 'N/A') + '</span>';
    document.getElementById('detailKeyword').innerHTML = log.matched_keyword ? '<code>' + log.matched_keyword + '</code>' : '<span class="text-muted">-</span>';

    let status = '';
    if (log.email_sent) {
        status += '<span class="badge bg-success me-1"><i class="bi bi-envelope-check me-1"></i>Email Gönderildi</span>';
    } else {
        status += '<span class="badge bg-danger me-1"><i class="bi bi-envelope-x me-1"></i>Email Gönderilemedi</span>';
    }
    if (log.auto_reply_sent) {
        status += '<span class="badge bg-success"><i class="bi bi-reply-fill me-1"></i>Yanıt Gönderildi</span>';
    }
    document.getElementById('detailStatus').innerHTML = status || '<span class="text-muted">-</span>';

    document.getElementById('detailContent').textContent = log.content || '-';

    // Handle media
    const mediaContainer = document.getElementById('detailMediaContainer');
    const detailImage = document.getElementById('detailImage');
    const mediaLoading = document.getElementById('mediaLoading');
    const mediaError = document.getElementById('mediaError');

    // Reset media state
    mediaContainer.style.display = 'none';
    detailImage.style.display = 'none';
    detailImage.src = '';
    mediaLoading.style.display = 'none';
    mediaError.style.display = 'none';

    // Check if there's media
    if (log.media_id && (log.message_type === 'image' || log.message_type === 'video' || log.message_type === 'sticker')) {
        mediaContainer.style.display = 'block';
        mediaLoading.style.display = 'block';

        // Load media via proxy
        const imgSrc = '/admin/api/media-proxy.php?media_id=' + encodeURIComponent(log.media_id);

        const img = new Image();
        img.onload = function() {
            mediaLoading.style.display = 'none';
            detailImage.src = imgSrc;
            detailImage.style.display = 'block';
        };
        img.onerror = function() {
            mediaLoading.style.display = 'none';
            mediaError.style.display = 'block';
        };
        img.src = imgSrc;
    }

    // Set conversation link
    document.getElementById('viewConversationBtn').href = '/admin/conversations.php?phone=' + encodeURIComponent(log.phone_number);

    new bootstrap.Modal(document.getElementById('detailModal')).show();
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
