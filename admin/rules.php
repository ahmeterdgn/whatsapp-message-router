<?php

declare(strict_types=1);

$pageTitle = 'Routing Kuralları';
$currentPage = 'rules';

require_once __DIR__ . '/includes/auth.php';

use App\Repositories\RoutingRuleRepository;
use App\Repositories\DepartmentRepository;

$ruleRepo = new RoutingRuleRepository();
$deptRepo = new DepartmentRepository();

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'create') {
            $ruleRepo->create([
                'department_id' => (int)$_POST['department_id'],
                'keyword' => $_POST['keyword'],
                'auto_reply_template' => $_POST['auto_reply_template'] ?: null,
                'priority' => (int)$_POST['priority'],
                'is_active' => isset($_POST['is_active']),
            ]);
            $message = 'Kural başarıyla eklendi.';
            $messageType = 'success';
        } elseif ($action === 'update' && isset($_POST['id'])) {
            $ruleRepo->update((int)$_POST['id'], [
                'department_id' => (int)$_POST['department_id'],
                'keyword' => $_POST['keyword'],
                'auto_reply_template' => $_POST['auto_reply_template'] ?: null,
                'priority' => (int)$_POST['priority'],
                'is_active' => isset($_POST['is_active']),
            ]);
            $message = 'Kural başarıyla güncellendi.';
            $messageType = 'success';
        } elseif ($action === 'delete' && isset($_POST['id'])) {
            $ruleRepo->delete((int)$_POST['id']);
            $message = 'Kural silindi.';
            $messageType = 'success';
        }
    } catch (\Exception $e) {
        $message = 'Hata: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

$rules = $ruleRepo->getAll();
$departments = $deptRepo->getAll(true);

require_once __DIR__ . '/includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2><i class="bi bi-diagram-3-fill me-2"></i>Routing Kuralları</h2>
        <p class="text-muted">Mesajlarda geçen anahtar kelimelere göre yönlendirme kuralları</p>
    </div>
    <div class="col-md-4 text-end">
        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#ruleModal">
            <i class="bi bi-plus-lg me-1"></i>Yeni Kural
        </button>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?> alert-dismissible fade show">
        <?= htmlspecialchars($message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="rulesTable">
                <thead>
                    <tr>
                        <th>Öncelik</th>
                        <th>Anahtar Kelime</th>
                        <th>Departman</th>
                        <th>Özel Yanıt</th>
                        <th>Durum</th>
                        <th>İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rules)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <div class="empty-state">
                                    <i class="bi bi-diagram-3"></i>
                                    <p>Henüz kural eklenmemiş</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rules as $rule): ?>
                            <tr>
                                <td>
                                    <span class="badge bg-secondary"><?= $rule['priority'] ?></span>
                                </td>
                                <td>
                                    <code class="fs-6"><?= htmlspecialchars($rule['keyword']) ?></code>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?= htmlspecialchars($rule['department_name']) ?></span>
                                </td>
                                <td>
                                    <?php if ($rule['auto_reply_template']): ?>
                                        <span class="text-success" title="<?= htmlspecialchars($rule['auto_reply_template']) ?>">
                                            <i class="bi bi-check-circle-fill"></i> Var
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted"><i class="bi bi-dash"></i> Yok</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($rule['is_active']): ?>
                                        <span class="badge bg-success">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Pasif</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-secondary"
                                            onclick="editRule(<?= htmlspecialchars(json_encode($rule)) ?>)">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Bu kuralı silmek istediğinize emin misiniz?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $rule['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header">
        <h6 class="mb-0"><i class="bi bi-info-circle me-2"></i>Nasıl Çalışır?</h6>
    </div>
    <div class="card-body">
        <ul class="mb-0 text-white">
            <li>Gelen mesajlarda anahtar kelimeler aranır</li>
            <li>Yüksek öncelikli kurallar önce kontrol edilir</li>
            <li>Eşleşme bulunursa mesaj ilgili departmana yönlendirilir</li>
            <li>Özel yanıt tanımlanmışsa o kullanılır, yoksa departman şablonu</li>
            <li>Hiçbir kural eşleşmezse varsayılan departmana gider</li>
        </ul>
    </div>
</div>

<!-- Rule Modal -->
<div class="modal fade" id="ruleModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" id="ruleForm">
                <input type="hidden" name="action" id="formAction" value="create">
                <input type="hidden" name="id" id="formId">

                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle"><i class="bi bi-diagram-3 me-2"></i>Yeni Kural</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Anahtar Kelime *</label>
                            <input type="text" name="keyword" id="formKeyword" class="form-control" required>
                            <small class="text-muted">Mesajda aranacak kelime (büyük/küçük harf duyarsız)</small>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Öncelik</label>
                            <input type="number" name="priority" id="formPriority" class="form-control" value="50" min="0" max="1000">
                            <small class="text-muted">Yüksek = önce kontrol</small>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Departman *</label>
                            <select name="department_id" id="formDepartment" class="form-select" required>
                                <option value="">Seçin...</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?= $dept['id'] ?>"><?= htmlspecialchars($dept['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Özel Otomatik Yanıt Şablonu</label>
                            <textarea name="auto_reply_template" id="formTemplate" class="form-control" rows="3"
                                      placeholder="Boş bırakırsanız departman şablonu kullanılır..."></textarea>
                            <small class="text-muted">Değişkenler: {sender_name}, {department_name}, {message_preview}</small>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input type="checkbox" name="is_active" id="formActive" class="form-check-input" checked>
                                <label class="form-check-label" for="formActive">Kural Aktif</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-success">Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editRule(rule) {
    document.getElementById('formAction').value = 'update';
    document.getElementById('formId').value = rule.id;
    document.getElementById('formKeyword').value = rule.keyword;
    document.getElementById('formPriority').value = rule.priority;
    document.getElementById('formDepartment').value = rule.department_id;
    document.getElementById('formTemplate').value = rule.auto_reply_template || '';
    document.getElementById('formActive').checked = rule.is_active;
    document.getElementById('modalTitle').innerHTML = '<i class="bi bi-pencil me-2"></i>Kural Düzenle';

    new bootstrap.Modal(document.getElementById('ruleModal')).show();
}

document.getElementById('ruleModal').addEventListener('hidden.bs.modal', function() {
    document.getElementById('formAction').value = 'create';
    document.getElementById('formId').value = '';
    document.getElementById('ruleForm').reset();
    document.getElementById('modalTitle').innerHTML = '<i class="bi bi-diagram-3 me-2"></i>Yeni Kural';
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
