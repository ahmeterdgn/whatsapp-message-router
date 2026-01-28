<?php

declare(strict_types=1);

$pageTitle = 'Sohbetler';
$currentPage = 'conversations';

require_once __DIR__ . '/includes/auth.php';

use App\Repositories\MessageLogRepository;

$logRepo = new MessageLogRepository();

$selectedPhone = $_GET['phone'] ?? null;
$users = $logRepo->getUniqueUsers(100, 0);
$conversation = $selectedPhone ? $logRepo->getConversation($selectedPhone) : [];

// Find selected user info
$selectedUser = null;
if ($selectedPhone) {
    foreach ($users as $user) {
        if ($user['phone_number'] === $selectedPhone) {
            $selectedUser = $user;
            break;
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<style>
.chat-container {
    display: flex;
    height: calc(100vh - 180px);
    gap: 1rem;
}

.user-list {
    width: 350px;
    flex-shrink: 0;
    overflow-y: auto;
}

.chat-panel {
    flex: 1;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    min-height: 0;
}

.user-item {
    padding: 0.875rem 1rem;
    border-bottom: 1px solid var(--border);
    cursor: pointer;
    transition: background 0.15s;
}

.user-item:hover {
    background: var(--bg-hover);
}

.user-item.active {
    background: rgba(0, 168, 132, 0.15);
    border-left: 3px solid var(--primary);
}

.user-avatar {
    width: 45px;
    height: 45px;
    background: var(--bg-card);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    color: var(--primary);
}

.chat-messages {
    flex: 1;
    overflow-y: auto;
    padding: 1.5rem;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    min-height: 0;
}

.message-bubble {
    max-width: 75%;
    padding: 0.75rem 1rem;
    border-radius: 12px;
    position: relative;
}

.message-incoming {
    align-self: flex-start;
    background: var(--bg-card);
    border-bottom-left-radius: 4px;
}

.message-outgoing {
    align-self: flex-end;
    background: var(--primary);
    color: white;
    border-bottom-right-radius: 4px;
}

.message-time {
    font-size: 0.7rem;
    opacity: 0.7;
    margin-top: 0.25rem;
}

.message-incoming .message-time {
    color: var(--text-secondary);
}

.message-outgoing .message-time {
    color: rgba(255,255,255,0.7);
}

.message-outgoing .message-text {
    color: white !important;
}

.chat-header {
    padding: 1rem 1.25rem;
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: center;
    gap: 1rem;
    flex-shrink: 0;
}

.empty-chat {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--text-secondary);
}

.media-attachment {
    margin-bottom: 0.5rem;
}

.media-attachment img {
    max-width: 200px;
    max-height: 200px;
    border-radius: 8px;
    cursor: pointer;
}

.media-attachment .file-icon {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1rem;
    background: rgba(0,0,0,0.15);
    border-radius: 8px;
    transition: background 0.2s;
}

.file-download-link {
    text-decoration: none;
    color: inherit;
    display: block;
}

.file-download-link:hover .file-icon {
    background: rgba(0,0,0,0.25);
}

.message-outgoing .file-download-link {
    color: white;
}

.message-outgoing .file-icon {
    background: rgba(255,255,255,0.15);
}

.message-outgoing .file-download-link:hover .file-icon {
    background: rgba(255,255,255,0.25);
}

.user-meta {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-top: 0.25rem;
}

.search-users {
    padding: 0.75rem 1rem;
    border-bottom: 1px solid var(--border);
}

.chat-input {
    padding: 1rem;
    border-top: 1px solid var(--border);
    background: var(--bg-card);
    flex-shrink: 0;
}

.chat-input .form-control {
    background: var(--bg-input, #2a3942);
    border-color: var(--border);
    color: var(--text-primary, #e9edef);
}

.chat-input .form-control::placeholder {
    color: var(--text-secondary, #8696a0);
}

.chat-input .form-control:focus {
    background: var(--bg-input, #2a3942);
    border-color: var(--primary);
    color: var(--text-primary, #e9edef);
    box-shadow: 0 0 0 0.2rem rgba(0, 168, 132, 0.15);
}

.chat-input .btn-primary {
    padding: 0.5rem 1rem;
}

.sending-indicator {
    opacity: 0.6;
    pointer-events: none;
}
</style>

<div class="row mb-3">
    <div class="col-12">
        <h2><i class="bi bi-chat-dots-fill me-2"></i>Sohbetler</h2>
    </div>
</div>

<div class="chat-container">
    <!-- User List -->
    <div class="card user-list">
        <div class="search-users">
            <input type="text" class="form-control" id="searchUsers" placeholder="Kullanıcı ara...">
        </div>
        <div class="user-list-items">
            <?php if (empty($users)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-inbox fs-1"></i>
                    <p class="mt-2">Henüz mesaj yok</p>
                </div>
            <?php else: ?>
                <?php foreach ($users as $user): ?>
                    <a href="?phone=<?= urlencode($user['phone_number']) ?>"
                       class="user-item d-flex gap-3 text-decoration-none <?= $selectedPhone === $user['phone_number'] ? 'active' : '' ?>">
                        <div class="user-avatar">
                            <?= mb_substr($user['phone_number'], 0, 1) ?>
                        </div>
                        <div class="flex-grow-1 min-width-0">
                            <div class="d-flex justify-content-between align-items-start">
                                <strong class="text-truncate d-block" style="color: var(--text-primary);">
                                    <?= htmlspecialchars($user['phone_number']) ?>
                                </strong>
                                <small class="text-muted ms-2" style="white-space: nowrap;">
                                    <?= date('d.m H:i', strtotime($user['last_message_at'])) ?>
                                </small>
                            </div>
                            <div class="user-meta">
                                <span class="badge bg-<?= $user['direction'] === 'outgoing' ? 'primary' : 'secondary' ?>" style="font-size: 0.65rem;">
                                    <?= $user['message_count'] ?> mesaj
                                </span>
                                <?php if ($user['department_name']): ?>
                                    <span class="badge bg-info" style="font-size: 0.65rem;">
                                        <?= htmlspecialchars($user['department_name']) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Chat Panel -->
    <div class="card chat-panel">
        <?php if ($selectedPhone && $selectedUser): ?>
            <div class="chat-header">
                <div class="user-avatar">
                    <?= mb_substr($selectedPhone, 0, 1) ?>
                </div>
                <div>
                    <strong class="text-white"><?= htmlspecialchars($selectedPhone) ?></strong>
                </div>
                <div class="ms-auto">
                    <?php if ($selectedUser['department_name']): ?>
                        <span class="badge bg-info"><?= htmlspecialchars($selectedUser['department_name']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="chat-messages" id="chatMessages">
                <?php foreach ($conversation as $msg): ?>
                    <div class="message-bubble message-<?= $msg['direction'] ?? 'incoming' ?>">
                        <?php if (!empty($msg['media_id']) && in_array($msg['message_type'], ['image', 'video', 'sticker'])): ?>
                            <div class="media-attachment">
                                <img src="/admin/api/media-proxy.php?media_id=<?= urlencode($msg['media_id']) ?>"
                                     alt="Medya"
                                     onclick="window.open(this.src, '_blank')"
                                     onerror="this.style.display='none'">
                            </div>
                        <?php elseif (!empty($msg['media_id']) && in_array($msg['message_type'], ['document', 'audio'])): ?>
                            <div class="media-attachment text-white">
                                <a href="/admin/api/media-proxy.php?media_id=<?= urlencode($msg['media_id']) ?>&download=1"
                                   class="file-download-link"
                                   target="_blank"
                                   download>
                                    <div class="file-icon">
                                        <i class="bi bi-<?= $msg['message_type'] === 'audio' ? 'mic-fill' : 'file-earmark-arrow-down-fill' ?> fs-4"></i>
                                        <span class="text-white"><?= $msg['message_type'] === 'audio' ? 'Ses Dosyası' : 'Döküman' ?></span>
                                        <i class="bi bi-download ms-2"></i>
                                    </div>
                                </a>
                            </div>
                        <?php endif; ?>

                        <?php if ($msg['content']): ?>
                            <div class="message-text"><?= nl2br(htmlspecialchars($msg['content'])) ?></div>
                        <?php endif; ?>

                        <div class="message-time">
                            <?= date('d.m.Y H:i', strtotime($msg['created_at'])) ?>
                            <?php if (($msg['direction'] ?? 'incoming') === 'incoming'): ?>
                                <?php if ($msg['email_sent']): ?>
                                    <i class="bi bi-envelope-check ms-1" title="Email gönderildi"></i>
                                <?php endif; ?>
                            <?php else: ?>
                                <i class="bi bi-check2-all ms-1" title="Gönderildi"></i>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Reply Input -->
            <div class="chat-input">
                <form id="replyForm" class="d-flex gap-2">
                    <input type="hidden" id="replyPhone" value="<?= htmlspecialchars($selectedPhone) ?>">
                    <input type="text" class="form-control" id="replyMessage" placeholder="Mesajınızı yazın..." autocomplete="off">
                    <button type="submit" class="btn btn-primary" id="sendBtn">
                        <i class="bi bi-send-fill"></i>
                    </button>
                </form>
            </div>
        <?php else: ?>
            <div class="empty-chat">
                <div class="text-center">
                    <i class="bi bi-chat-square-text fs-1 mb-3 d-block"></i>
                    <p>Sohbet görüntülemek için sol taraftan bir kullanıcı seçin</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Search users
document.getElementById('searchUsers').addEventListener('input', function() {
    const search = this.value.toLowerCase();
    document.querySelectorAll('.user-item').forEach(item => {
        const name = item.querySelector('strong').textContent.toLowerCase();
        const phone = item.querySelector('small').textContent.toLowerCase();
        item.style.display = (name.includes(search) || phone.includes(search)) ? '' : 'none';
    });
});

// Scroll to bottom of chat
const chatMessages = document.getElementById('chatMessages');
if (chatMessages) {
    chatMessages.scrollTop = chatMessages.scrollHeight;
}

// Send reply
const replyForm = document.getElementById('replyForm');
if (replyForm) {
    replyForm.addEventListener('submit', async function(e) {
        e.preventDefault();

        const phone = document.getElementById('replyPhone').value;
        const messageInput = document.getElementById('replyMessage');
        const message = messageInput.value.trim();
        const sendBtn = document.getElementById('sendBtn');

        if (!message) return;

        // Disable form while sending
        messageInput.disabled = true;
        sendBtn.disabled = true;
        sendBtn.innerHTML = '<i class="bi bi-hourglass-split"></i>';

        try {
            const response = await fetch('/admin/api/send-message.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    phone_number: phone,
                    message: message
                })
            });

            const result = await response.json();

            if (result.success) {
                // Add message to chat
                const chatMessages = document.getElementById('chatMessages');
                const now = new Date();
                const timeStr = now.toLocaleDateString('tr-TR', {
                    day: '2-digit',
                    month: '2-digit',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                });

                const msgHtml = `
                    <div class="message-bubble message-outgoing">
                        <div class="message-text">${escapeHtml(message)}</div>
                        <div class="message-time">
                            ${timeStr}
                            <i class="bi bi-check2-all ms-1" title="Gönderildi"></i>
                        </div>
                    </div>
                `;
                chatMessages.insertAdjacentHTML('beforeend', msgHtml);
                chatMessages.scrollTop = chatMessages.scrollHeight;

                // Clear input
                messageInput.value = '';
            } else {
                alert('Mesaj gönderilemedi: ' + (result.error || 'Bilinmeyen hata'));
            }
        } catch (error) {
            alert('Mesaj gönderilemedi: ' + error.message);
        } finally {
            // Re-enable form
            messageInput.disabled = false;
            sendBtn.disabled = false;
            sendBtn.innerHTML = '<i class="bi bi-send-fill"></i>';
            messageInput.focus();
        }
    });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
