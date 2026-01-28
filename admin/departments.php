<?php

declare(strict_types=1);

$pageTitle = 'Departmanlar';
$currentPage = 'departments';

require_once __DIR__ . '/includes/auth.php';

use App\Repositories\DepartmentRepository;

$repo = new DepartmentRepository();
$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'create') {
            $repo->create([
                'slug' => $_POST['slug'],
                'name' => $_POST['name'],
                'email' => $_POST['email'],
                'auto_reply_enabled' => isset($_POST['auto_reply_enabled']),
                'auto_reply_template' => $_POST['auto_reply_template'] ?: null,
                'is_active' => isset($_POST['is_active']),
            ]);
            $message = 'Departman başarıyla eklendi.';
            $messageType = 'success';
        } elseif ($action === 'update' && isset($_POST['id'])) {
            $repo->update((int)$_POST['id'], [
                'slug' => $_POST['slug'],
                'name' => $_POST['name'],
                'email' => $_POST['email'],
                'auto_reply_enabled' => isset($_POST['auto_reply_enabled']),
                'auto_reply_template' => $_POST['auto_reply_template'] ?: null,
                'is_active' => isset($_POST['is_active']),
            ]);
            $message = 'Departman başarıyla güncellendi.';
            $messageType = 'success';
        } elseif ($action === 'delete' && isset($_POST['id'])) {
            $repo->delete((int)$_POST['id']);
            $message = 'Departman silindi.';
            $messageType = 'success';
        } elseif ($action === 'set_default' && isset($_POST['id'])) {
            $repo->setDefault((int)$_POST['id']);
            $message = 'Varsayılan departman ayarlandı.';
            $messageType = 'success';
        }
    } catch (\Exception $e) {
        $message = 'Hata: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

$departments = $repo->getAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2><i class="bi bi-people-fill me-2"></i>Departmanlar</h2>
    </div>
    <div class="col-md-4 text-end">
        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#departmentModal">
            <i class="bi bi-plus-lg me-1"></i>Yeni Departman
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
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Ad</th>
                        <th>Slug</th>
                        <th>E-posta</th>
                        <th>Otomatik Yanıt</th>
                        <th>Durum</th>
                        <th>İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($departments)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <div class="empty-state">
                                    <i class="bi bi-people"></i>
                                    <p>Henüz departman eklenmemiş</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($departments as $dept): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($dept['name']) ?></strong>
                                    <?php if ($dept['is_default']): ?>
                                        <span class="badge bg-primary ms-1">Varsayılan</span>
                                    <?php endif; ?>
                                </td>
                                <td><code><?= htmlspecialchars($dept['slug']) ?></code></td>
                                <td><?= htmlspecialchars($dept['email']) ?></td>
                                <td>
                                    <?php if ($dept['auto_reply_enabled']): ?>
                                        <span class="badge bg-success">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Pasif</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($dept['is_active']): ?>
                                        <span class="badge bg-success">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Pasif</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-secondary"
                                            onclick="editDepartment(<?= htmlspecialchars(json_encode($dept)) ?>)">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <?php if (!$dept['is_default']): ?>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Varsayılan olarak ayarlansın mı?')">
                                            <input type="hidden" name="action" value="set_default">
                                            <input type="hidden" name="id" value="<?= $dept['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-secondary" title="Varsayılan Yap">
                                                <i class="bi bi-star"></i>
                                            </button>
                                        </form>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Bu departmanı silmek istediğinize emin misiniz?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $dept['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Department Modal -->
<div class="modal fade" id="departmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" id="departmentForm">
                <input type="hidden" name="action" id="formAction" value="create">
                <input type="hidden" name="id" id="formId">

                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle"><i class="bi bi-people me-2"></i>Yeni Departman</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Departman Adı *</label>
                            <input type="text" name="name" id="formName" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Slug *</label>
                            <input type="text" name="slug" id="formSlug" class="form-control" required
                                   pattern="[a-z0-9_-]+" title="Sadece küçük harf, rakam, tire ve alt çizgi">
                            <small class="text-muted">Sadece küçük harf, rakam, tire ve alt çizgi</small>
                        </div>
                        <div class="col-12">
                            <label class="form-label">E-posta Adresi *</label>
                            <input type="email" name="email" id="formEmail" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Otomatik Yanıt Şablonu</label>
                            <textarea name="auto_reply_template" id="formTemplate" class="form-control" rows="4"
                                      placeholder="Boş bırakırsanız global şablon kullanılır..."></textarea>
                            <small class="text-muted">Değişkenler: {sender_name}, {department_name}, {message_preview}</small>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input type="checkbox" name="auto_reply_enabled" id="formAutoReply" class="form-check-input" checked>
                                <label class="form-check-label" for="formAutoReply">Otomatik Yanıt Aktif</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input type="checkbox" name="is_active" id="formActive" class="form-check-input" checked>
                                <label class="form-check-label" for="formActive">Departman Aktif</label>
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
function editDepartment(dept) {
    document.getElementById('formAction').value = 'update';
    document.getElementById('formId').value = dept.id;
    document.getElementById('formName').value = dept.name;
    document.getElementById('formSlug').value = dept.slug;
    document.getElementById('formEmail').value = dept.email;
    document.getElementById('formTemplate').value = dept.auto_reply_template || '';
    document.getElementById('formAutoReply').checked = dept.auto_reply_enabled;
    document.getElementById('formActive').checked = dept.is_active;
    document.getElementById('modalTitle').innerHTML = '<i class="bi bi-pencil me-2"></i>Departman Düzenle';

    new bootstrap.Modal(document.getElementById('departmentModal')).show();
}

document.getElementById('departmentModal').addEventListener('hidden.bs.modal', function() {
    document.getElementById('formAction').value = 'create';
    document.getElementById('formId').value = '';
    document.getElementById('departmentForm').reset();
    document.getElementById('modalTitle').innerHTML = '<i class="bi bi-people me-2"></i>Yeni Departman';
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
