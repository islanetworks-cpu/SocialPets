<?php
$pageTitle = 'Mensajes';
require_once __DIR__ . '/../includes/header.php';
requireLogin();

$db = getDB();
$userId = $currentUser['id'];

// Buscar usuario para nueva conversacion
$searchResults = [];
if (!empty($_GET['search'])) {
    $q = '%' . $_GET['search'] . '%';
    $stmt = $db->prepare('
        SELECT id, username, avatar, full_name
        FROM users
        WHERE id != ? AND (username LIKE ? OR full_name LIKE ?)
        LIMIT 10
    ');
    $stmt->execute([$userId, $q, $q]);
    $searchResults = $stmt->fetchAll();
}

// Obtener conversaciones del usuario
$stmt = $db->prepare('
    SELECT c.*,
           u.id AS other_id, u.username AS other_name, u.avatar AS other_avatar,
           u.last_login AS other_last_login,
           m.content AS last_content, m.created_at AS last_time,
           m.attachment_type AS last_attach_type,
           (SELECT COUNT(*) FROM messages WHERE conversation_id = c.id AND sender_id != ? AND is_read = 0) AS unread
    FROM conversations c
    JOIN users u ON u.id = IF(c.user1_id = ?, c.user2_id, c.user1_id)
    LEFT JOIN messages m ON m.id = (
        SELECT id FROM messages WHERE conversation_id = c.id ORDER BY created_at DESC LIMIT 1
    )
    WHERE c.user1_id = ? OR c.user2_id = ?
    ORDER BY c.last_message_at DESC
');
$stmt->execute([$userId, $userId, $userId, $userId]);
$conversations = $stmt->fetchAll();

// Conversacion activa
$activeConvId = isset($_GET['conv']) ? (int)$_GET['conv'] : 0;
$activeMessages = [];
$otherUser = null;

if ($activeConvId > 0) {
    // Verificar que el usuario pertenece a esta conversacion
    $stmt = $db->prepare('SELECT * FROM conversations WHERE id = ? AND (user1_id = ? OR user2_id = ?)');
    $stmt->execute([$activeConvId, $userId, $userId]);
    $conv = $stmt->fetch();

    if ($conv) {
        $otherId = $conv['user1_id'] == $userId ? $conv['user2_id'] : $conv['user1_id'];
        $stmt = $db->prepare('SELECT id, username, avatar, full_name, last_login FROM users WHERE id = ?');
        $stmt->execute([$otherId]);
        $otherUser = $stmt->fetch();

        // Marcar como leidos
        $stmt = $db->prepare('UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND sender_id != ? AND is_read = 0');
        $stmt->execute([$activeConvId, $userId]);

        // Cargar mensajes
        $stmt = $db->prepare('
            SELECT m.*, u.username, u.avatar
            FROM messages m
            JOIN users u ON u.id = m.sender_id
            WHERE m.conversation_id = ?
            ORDER BY m.created_at ASC
        ');
        $stmt->execute([$activeConvId]);
        $activeMessages = $stmt->fetchAll();
    }
}
?>

<div class="messages-container">
    <!-- Sidebar izquierdo -->
    <div class="messages-sidebar">
        <div class="messages-sidebar-header">
            <h3><i class="fas fa-envelope"></i> Mensajes</h3>
            <form method="GET" class="messages-search-form">
                <input type="text" name="search" placeholder="Buscar usuario..." value="<?= sanitize($_GET['search'] ?? '') ?>">
                <button type="submit"><i class="fas fa-search"></i></button>
            </form>
        </div>

        <?php if (!empty($searchResults)): ?>
        <div class="messages-search-results">
            <h4>Resultados de busqueda</h4>
            <?php foreach ($searchResults as $user): ?>
            <a href="<?= SITE_URL ?>/messages/conversation.php?with=<?= $user['id'] ?>" class="conversation-item">
                <img src="<?= $user['avatar'] ? UPLOAD_URL . 'avatars/' . sanitize($user['avatar']) : SITE_URL . '/img/default-avatar.png' ?>"
                     alt="" class="avatar-small">
                <div class="conversation-info">
                    <span class="conversation-name"><?= sanitize($user['username']) ?></span>
                    <span class="conversation-preview">Iniciar conversacion</span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="conversations-list">
            <?php if (empty($conversations)): ?>
                <p class="text-center text-muted" style="padding: 2rem;">No tienes conversaciones aun. Busca un usuario para empezar.</p>
            <?php endif; ?>
            <?php foreach ($conversations as $conv): ?>
            <a href="<?= SITE_URL ?>/messages/?conv=<?= $conv['id'] ?>"
               class="conversation-item <?= $conv['id'] == $activeConvId ? 'active' : '' ?>">
                <img src="<?= $conv['other_avatar'] ? UPLOAD_URL . 'avatars/' . sanitize($conv['other_avatar']) : SITE_URL . '/img/default-avatar.png' ?>"
                     alt="" class="avatar-small">
                <div class="conversation-info">
                    <span class="conversation-name"><?= sanitize($conv['other_name']) ?></span>
                    <span class="conversation-preview">
                        <?php if ($conv['last_attach_type'] === 'image'): ?>
                            <i class="fas fa-image"></i> Imagen
                        <?php elseif ($conv['last_attach_type'] === 'file'): ?>
                            <i class="fas fa-paperclip"></i> Archivo
                        <?php else: ?>
                            <?= $conv['last_content'] ? sanitize(mb_substr($conv['last_content'], 0, 40)) : 'Sin mensajes' ?>
                        <?php endif; ?>
                    </span>
                </div>
                <div class="conversation-meta">
                    <span class="conversation-time"><?= $conv['last_time'] ? timeAgo($conv['last_time']) : '' ?></span>
                    <?php if ($conv['unread'] > 0): ?>
                        <span class="badge badge-danger"><?= $conv['unread'] ?></span>
                    <?php endif; ?>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Panel derecho -->
    <div class="messages-panel">
        <?php if ($otherUser): ?>
            <div class="messages-panel-header">
                <img src="<?= $otherUser['avatar'] ? UPLOAD_URL . 'avatars/' . sanitize($otherUser['avatar']) : SITE_URL . '/img/default-avatar.png' ?>"
                     alt="" class="avatar-small">
                <div>
                    <a href="<?= SITE_URL ?>/profile.php?id=<?= $otherUser['id'] ?>" class="messages-panel-name">
                        <?= sanitize($otherUser['username']) ?>
                    </a>
                    <?php
                    $isOnline = $otherUser['last_login'] && (strtotime($otherUser['last_login']) > strtotime('-5 minutes'));
                    ?>
                    <span class="status-dot <?= $isOnline ? 'online' : 'offline' ?>"></span>
                    <span class="status-text"><?= $isOnline ? 'En linea' : 'Desconectado' ?></span>
                </div>
            </div>

            <div class="messages-list" id="messagesList">
                <?php foreach ($activeMessages as $msg): ?>
                <div class="message-bubble <?= $msg['sender_id'] == $userId ? 'message-mine' : 'message-other' ?>">
                    <?php if ($msg['sender_id'] != $userId): ?>
                        <img src="<?= $msg['avatar'] ? UPLOAD_URL . 'avatars/' . sanitize($msg['avatar']) : SITE_URL . '/img/default-avatar.png' ?>"
                             alt="" class="avatar-tiny">
                    <?php endif; ?>
                    <div class="message-content">
                        <?php if ($msg['attachment'] && $msg['attachment_type'] === 'image'): ?>
                            <div class="message-attachment">
                                <img src="<?= UPLOAD_URL . 'messages/' . sanitize($msg['attachment']) ?>" alt="Imagen" class="message-image">
                            </div>
                        <?php elseif ($msg['attachment'] && $msg['attachment_type'] === 'file'): ?>
                            <div class="message-attachment">
                                <a href="<?= UPLOAD_URL . 'messages/' . sanitize($msg['attachment']) ?>" class="file-download" download>
                                    <i class="fas fa-file-download"></i> Descargar archivo
                                </a>
                            </div>
                        <?php endif; ?>
                        <?php if ($msg['content']): ?>
                            <p><?= nl2br(sanitize($msg['content'])) ?></p>
                        <?php endif; ?>
                        <div class="message-meta">
                            <span class="message-time"><?= date('H:i', strtotime($msg['created_at'])) ?></span>
                            <?php if ($msg['sender_id'] == $userId): ?>
                                <span class="message-read <?= $msg['is_read'] ? 'read' : '' ?>">
                                    <i class="fas fa-check<?= $msg['is_read'] ? '-double' : '' ?>"></i>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Formulario envio -->
            <form class="messages-form" id="messageForm" enctype="multipart/form-data">
                <input type="hidden" name="conversation_id" value="<?= $activeConvId ?>">
                <input type="hidden" name="csrf_token" value="<?= generateCsrf() ?>">
                <label class="attach-btn" title="Adjuntar archivo">
                    <i class="fas fa-paperclip"></i>
                    <input type="file" name="attachment" id="attachmentInput" style="display:none"
                           accept="image/*,.pdf,.zip,.txt">
                </label>
                <input type="text" name="content" id="messageInput" placeholder="Escribe un mensaje..." autocomplete="off">
                <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i></button>
            </form>
            <div id="attachmentPreview" style="display:none; padding: 0.5rem 1rem;">
                <span id="attachmentName"></span>
                <button type="button" id="removeAttachment" class="btn-text"><i class="fas fa-times"></i></button>
            </div>

        <?php else: ?>
            <div class="messages-empty">
                <i class="fas fa-comments" style="font-size: 4rem; color: #ccc;"></i>
                <p>Selecciona una conversacion</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Envio de mensajes via AJAX
const form = document.getElementById('messageForm');
if (form) {
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        fetch('<?= SITE_URL ?>/api/message.php', { method: 'POST', body: formData })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('messageInput').value = '';
                    document.getElementById('attachmentInput').value = '';
                    document.getElementById('attachmentPreview').style.display = 'none';
                    appendMessage(data.message);
                } else {
                    alert(data.error || 'Error al enviar mensaje');
                }
            });
    });

    // Preview de adjunto
    document.getElementById('attachmentInput').addEventListener('change', function() {
        if (this.files.length) {
            document.getElementById('attachmentName').textContent = this.files[0].name;
            document.getElementById('attachmentPreview').style.display = 'block';
        }
    });
    document.getElementById('removeAttachment').addEventListener('click', function() {
        document.getElementById('attachmentInput').value = '';
        document.getElementById('attachmentPreview').style.display = 'none';
    });
}

function appendMessage(msg) {
    const list = document.getElementById('messagesList');
    if (!list) return;
    const isMine = msg.sender_id == <?= $userId ?>;
    let html = '<div class="message-bubble ' + (isMine ? 'message-mine' : 'message-other') + '">';
    html += '<div class="message-content">';
    if (msg.attachment && msg.attachment_type === 'image') {
        html += '<div class="message-attachment"><img src="<?= UPLOAD_URL ?>messages/' + msg.attachment + '" class="message-image"></div>';
    } else if (msg.attachment && msg.attachment_type === 'file') {
        html += '<div class="message-attachment"><a href="<?= UPLOAD_URL ?>messages/' + msg.attachment + '" class="file-download" download><i class="fas fa-file-download"></i> Descargar archivo</a></div>';
    }
    if (msg.content) {
        html += '<p>' + msg.content.replace(/</g, '&lt;').replace(/\n/g, '<br>') + '</p>';
    }
    html += '<div class="message-meta"><span class="message-time">' + msg.time + '</span>';
    if (isMine) html += '<span class="message-read"><i class="fas fa-check"></i></span>';
    html += '</div></div></div>';
    list.insertAdjacentHTML('beforeend', html);
    list.scrollTop = list.scrollHeight;
}

// Polling nuevos mensajes
<?php if ($activeConvId): ?>
let lastMsgId = <?= !empty($activeMessages) ? end($activeMessages)['id'] : 0 ?>;
setInterval(function() {
    fetch('<?= SITE_URL ?>/api/message.php?conversation_id=<?= $activeConvId ?>&after=' + lastMsgId)
        .then(r => r.json())
        .then(data => {
            if (data.messages && data.messages.length) {
                data.messages.forEach(function(msg) {
                    appendMessage(msg);
                    lastMsgId = msg.id;
                });
            }
        });
}, 3000);
<?php endif; ?>

// Scroll al final al cargar
const ml = document.getElementById('messagesList');
if (ml) ml.scrollTop = ml.scrollHeight;
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
