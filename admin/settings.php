<?php

declare(strict_types=1);

$pageTitle = 'Ayarlar';
$currentPage = 'settings';

require_once __DIR__ . '/includes/auth.php';

use App\Repositories\SettingsRepository;
use App\Repositories\DepartmentRepository;
use App\Services\AuthService;

$settingsRepo = new SettingsRepository();
$deptRepo = new DepartmentRepository();
$authService = new AuthService();

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'save_settings') {
            $settingsRepo->set('auto_reply_enabled', isset($_POST['auto_reply_enabled']) ? 'true' : 'false');
            $settingsRepo->set('app_name', $_POST['app_name'] ?? 'WhatsApp Router');

            $message = 'Ayarlar başarıyla kaydedildi.';
            $messageType = 'success';
        } elseif ($action === 'save_messages') {
            $settingsRepo->set('welcome_message', $_POST['welcome_message'] ?? '');
            $settingsRepo->set('welcome_header', $_POST['welcome_header'] ?? '');
            $settingsRepo->set('welcome_footer', $_POST['welcome_footer'] ?? '');
            $settingsRepo->set('no_match_message', $_POST['no_match_message'] ?? '');
            $settingsRepo->set('global_auto_reply', $_POST['global_auto_reply'] ?? '');

            $message = 'Mesaj şablonları kaydedildi.';
            $messageType = 'success';
        } elseif ($action === 'change_password') {
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            if (strlen($newPassword) < 6) {
                throw new \Exception('Şifre en az 6 karakter olmalı.');
            }

            if ($newPassword !== $confirmPassword) {
                throw new \Exception('Şifreler eşleşmiyor.');
            }

            $authService->changePassword($currentUser['id'], $newPassword);
            $message = 'Şifre başarıyla değiştirildi.';
            $messageType = 'success';
        }
    } catch (\Exception $e) {
        $message = 'Hata: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

$settings = $settingsRepo->getAll();
$departments = $deptRepo->getAll(true);

require_once __DIR__ . '/includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h2><i class="bi bi-gear-fill me-2"></i>Ayarlar</h2>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?> alert-dismissible fade show">
        <?= htmlspecialchars($message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Tabs Navigation -->
<ul class="nav nav-tabs mb-4" id="settingsTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="messages-tab" data-bs-toggle="tab" data-bs-target="#messages" type="button" role="tab" aria-controls="messages" aria-selected="true">
            <i class="bi bi-chat-quote me-1"></i>Mesaj Şablonları
        </button>
    </li>
</ul>

<div class="tab-content" id="settingsTabContent">
    <!-- Messages Tab -->
    <div class="tab-pane fade show active" id="messages" role="tabpanel" aria-labelledby="messages-tab">
        <form method="POST">
            <input type="hidden" name="action" value="save_messages">

            <div class="row g-4">
                <!-- Welcome Message -->
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="bi bi-hand-wave me-2"></i>Karşılama Mesajı</h6>
                        </div>
                        <div class="card-body">
                            <p class="text-muted small mb-3">
                                Kullanıcı ilk kez mesaj gönderdiğinde gösterilecek mesaj ve departman seçim butonları.
                            </p>

                            <div class="mb-3">
                                <label class="form-label">Başlık (Header)</label>
                                <input type="text" name="welcome_header" class="form-control"
                                       value="<?= htmlspecialchars($settings['welcome_header'] ?? 'Hoş Geldiniz! 👋') ?>"
                                       placeholder="Hoş Geldiniz! 👋">
                                <small class="text-muted">Mesajın üstünde görünür</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Mesaj İçeriği *</label>
                                <textarea name="welcome_message" class="form-control" rows="4" required><?= htmlspecialchars($settings['welcome_message'] ?? "Merhaba {sender_name}!\n\nSize nasıl yardımcı olabiliriz? Lütfen aşağıdaki seçeneklerden birini seçin.") ?></textarea>
                                <small class="text-muted">Değişkenler: {sender_name}</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Alt Bilgi (Footer)</label>
                                <input type="text" name="welcome_footer" class="form-control"
                                       value="<?= htmlspecialchars($settings['welcome_footer'] ?? 'Departman seçin') ?>"
                                       placeholder="Departman seçin">
                                <small class="text-muted">Butonların altında görünür</small>
                            </div>

                            <div class="alert alert-info small mb-0">
                                <i class="bi bi-info-circle me-1"></i>
                                <strong>Butonlar:</strong> Aktif departmanlar otomatik olarak buton olarak gösterilir.
                                <hr class="my-2">
                                <strong>Aktif Departmanlar:</strong>
                                <?php foreach ($departments as $dept): ?>
                                    <span class="badge bg-secondary me-1"><?= htmlspecialchars($dept['name']) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- No Match Message -->
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="bi bi-question-circle me-2"></i>Eşleşme Olmadığında</h6>
                        </div>
                        <div class="card-body">
                            <p class="text-muted small mb-3">
                                Kullanıcının mesajı hiçbir keyword ile eşleşmediğinde gönderilecek yanıt.
                            </p>

                            <div class="mb-3">
                                <label class="form-label">Varsayılan Yanıt Mesajı *</label>
                                <textarea name="no_match_message" class="form-control" rows="5"><?= htmlspecialchars($settings['no_match_message'] ?? "Merhaba {sender_name}!\n\nMesajınız alındı. En kısa sürede size dönüş yapılacaktır.\n\nTeşekkürler.") ?></textarea>
                                <small class="text-muted">Değişkenler: {sender_name}, {department_name}, {message_preview}</small>
                            </div>

                            <div class="alert alert-warning small mb-0">
                                <i class="bi bi-exclamation-triangle me-1"></i>
                                <strong>Öncelik Sırası:</strong>
                                <ol class="mb-0 mt-2">
                                    <li>Keyword özel şablonu (varsa)</li>
                                    <li>Departman şablonu (varsa)</li>
                                    <li>Bu varsayılan mesaj</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Global Auto Reply -->
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="bi bi-reply-all me-2"></i>Global Otomatik Yanıt Şablonu</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-lg-6">
                                    <div class="mb-3">
                                        <label class="form-label">Şablon</label>
                                        <textarea name="global_auto_reply" id="globalTemplate" class="form-control" rows="6"><?= htmlspecialchars($settings['global_auto_reply'] ?? "Merhaba {sender_name}!\n\nMesajınız {department_name} birimine iletildi.\n\nEn kısa sürede size dönüş yapılacaktır.") ?></textarea>
                                        <small class="text-muted">Departman veya kural için özel şablon tanımlanmamışsa bu kullanılır.</small>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <label class="form-label">Önizleme</label>
                                    <div class="preview-box p-3 rounded" id="previewBox">
                                        <!-- Preview will be rendered here -->
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-success btn-lg">
                    <i class="bi bi-check-lg me-1"></i>Tüm Mesaj Şablonlarını Kaydet
                </button>
            </div>
        </form>
    </div>

    <!-- General Settings Tab -->
    <div class="tab-pane fade" id="general" role="tabpanel" aria-labelledby="general-tab">
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="bi bi-sliders me-2"></i>Genel Ayarlar</h6>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="save_settings">

                            <div class="mb-3">
                                <label class="form-label">Uygulama Adı</label>
                                <input type="text" name="app_name" class="form-control"
                                       value="<?= htmlspecialchars($settings['app_name'] ?? 'WhatsApp Router') ?>">
                            </div>

                            <div class="mb-4">
                                <div class="form-check form-switch">
                                    <input type="checkbox" name="auto_reply_enabled" id="autoReplyEnabled"
                                           class="form-check-input" <?= ($settings['auto_reply_enabled'] ?? 'true') === 'true' ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="autoReplyEnabled">
                                        <strong>Otomatik Yanıt Sistemi Aktif</strong>
                                    </label>
                                </div>
                                <small class="text-muted">Kapatılırsa hiçbir mesaja otomatik yanıt gönderilmez</small>
                            </div>

                            <button type="submit" class="btn btn-success">
                                <i class="bi bi-check-lg me-1"></i>Kaydet
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- System Info -->
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="bi bi-info-circle me-2"></i>Sistem Bilgisi</h6>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm mb-0">
                            <tr>
                                <td class="text-muted">PHP Versiyon</td>
                                <td><code><?= PHP_VERSION ?></code></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Sunucu</td>
                                <td><code><?= $_SERVER['SERVER_SOFTWARE'] ?? 'N/A' ?></code></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Zaman Dilimi</td>
                                <td><code><?= date_default_timezone_get() ?></code></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Veritabanı</td>
                                <td><code>PostgreSQL</code></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="bi bi-lightning me-2"></i>Hızlı İşlemler</h6>
                    </div>
                    <div class="card-body">
                        <a href="/admin/departments.php" class="btn btn-outline-info w-100 mb-2">
                            <i class="bi bi-building me-1"></i>Departmanları Yönet
                        </a>
                        <a href="/admin/rules.php" class="btn btn-outline-info w-100 mb-2">
                            <i class="bi bi-diagram-3 me-1"></i>Routing Kuralları
                        </a>
                        <a href="/admin/logs.php" class="btn btn-outline-info w-100">
                            <i class="bi bi-chat-left-text me-1"></i>Mesaj Logları
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Security Tab -->
    <div class="tab-pane fade" id="security" role="tabpanel" aria-labelledby="security-tab">
        <div class="row">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="bi bi-key me-2"></i>Şifre Değiştir</h6>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="change_password">

                            <div class="mb-3">
                                <label class="form-label">Yeni Şifre</label>
                                <input type="password" name="new_password" class="form-control" required minlength="6">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Şifre Tekrar</label>
                                <input type="password" name="confirm_password" class="form-control" required minlength="6">
                            </div>

                            <button type="submit" class="btn btn-warning">
                                <i class="bi bi-key me-1"></i>Şifreyi Değiştir
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="bi bi-person me-2"></i>Kullanıcı Bilgileri</h6>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm mb-0">
                            <tr>
                                <td class="text-muted">Kullanıcı Adı</td>
                                <td><strong><?= htmlspecialchars($currentUser['username']) ?></strong></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Kayıt Tarihi</td>
                                <td><?= date('d.m.Y H:i', strtotime($currentUser['created_at'])) ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.nav-tabs {
    border-bottom: 1px solid var(--border, #2f3b43);
}

.nav-tabs .nav-link {
    color: #8696a0;
    border: none;
    border-bottom: 2px solid transparent;
    padding: 0.75rem 1.25rem;
    cursor: pointer;
    background: transparent;
}

.nav-tabs .nav-link:hover {
    color: #e9edef;
    border-color: transparent;
    background: rgba(255,255,255,0.05);
}

.nav-tabs .nav-link.active {
    color: #00a884;
    background: transparent;
    border-bottom-color: #00a884;
}

.preview-box {
    font-family: inherit;
    border: 1px solid var(--border, #2f3b43);
    color: #e9edef;
    background: #111b21;
    line-height: 1.6;
    min-height: 150px;
}

.preview-box strong {
    color: #00a884;
}

.tab-content > .tab-pane {
    display: none;
}

.tab-content > .tab-pane.active {
    display: block;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Manual tab switching (fallback if Bootstrap tabs don't work)
    const tabButtons = document.querySelectorAll('#settingsTabs .nav-link');
    const tabPanes = document.querySelectorAll('#settingsTabContent .tab-pane');

    tabButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();

            // Remove active from all buttons
            tabButtons.forEach(btn => {
                btn.classList.remove('active');
                btn.setAttribute('aria-selected', 'false');
            });

            // Remove active from all panes
            tabPanes.forEach(pane => {
                pane.classList.remove('show', 'active');
            });

            // Add active to clicked button
            this.classList.add('active');
            this.setAttribute('aria-selected', 'true');

            // Show corresponding pane
            const targetId = this.getAttribute('data-bs-target');
            const targetPane = document.querySelector(targetId);
            if (targetPane) {
                targetPane.classList.add('show', 'active');
            }
        });
    });

    // Preview functionality
    function updatePreview() {
        const templateEl = document.getElementById('globalTemplate');
        const previewBox = document.getElementById('previewBox');

        if (!templateEl || !previewBox) return;

        let template = templateEl.value;
        let preview = template
            .replace(/{sender_name}/g, '<strong>Ahmet Yılmaz</strong>')
            .replace(/{department_name}/g, '<span class="badge bg-info">Satış Birimi</span>')
            .replace(/{message_preview}/g, '<em>Merhaba, fiyat bilgisi almak istiyorum...</em>');

        // Convert newlines to <br>
        preview = preview.replace(/\n/g, '<br>');

        previewBox.innerHTML = preview || '<em class="text-muted">Şablonu yazın...</em>';
    }

    const globalTemplate = document.getElementById('globalTemplate');
    if (globalTemplate) {
        globalTemplate.addEventListener('input', updatePreview);
        updatePreview(); // Initial preview
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
