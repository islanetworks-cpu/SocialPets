<?php
$pageTitle = 'Conversacion';
require_once __DIR__ . '/../includes/header.php';
requireLogin();

$db = getDB();
$userId = $currentUser['id'];
$withId = isset($_GET['with']) ? (int)$_GET['with'] : 0;

if ($withId <= 0 || $withId == $userId) {
    flashMessage('warning', 'Usuario no valido.');
    redirect(SITE_URL . '/messages/');
}

// Verificar que el usuario destino existe
$stmt = $db->prepare('SELECT id, username, avatar, full_name, last_login FROM users WHERE id = ?');
$stmt->execute([$withId]);
$otherUser = $stmt->fetch();

if (!$otherUser) {
    flashMessage('warning', 'Usuario no encontrado.');
    redirect(SITE_URL . '/messages/');
}

// Buscar o crear conversacion
$u1 = min($userId, $withId);
$u2 = max($userId, $withId);

$stmt = $db->prepare('SELECT id FROM conversations WHERE user1_id = ? AND user2_id = ?');
$stmt->execute([$u1, $u2]);
$conv = $stmt->fetch();

if (!$conv) {
    $stmt = $db->prepare('INSERT INTO conversations (user1_id, user2_id) VALUES (?, ?)');
    $stmt->execute([$u1, $u2]);
    $convId = (int)$db->lastInsertId();
} else {
    $convId = (int)$conv['id'];
}

// Marcar mensajes como leidos
$stmt = $db->prepare('UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND sender_id != ? AND is_read = 0');
$stmt->execute([$convId, $userId]);

// Cargar mensajes
$stmt = $db->prepare('
    SELECT m.*, u.username, u.avatar
    FROM messages m
    JOIN users u ON u.id = m.sender_id
    WHERE m.conversation_id = ?
    ORDER BY m.created_at ASC
');
$stmt->execute([$convId]);
$messages = $stmt->fetchAll();

$isOnline = $otherUser['last_login'] && (strtotime($otherUser['last_login']) > strtotime('-5 minutes'));
?>

<div class="conversation-page">
    <!-- Cabecera usuario -->
    <div class="conversation-header">
        <a href="<?= SITE_URL ?>/messages/" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Volver</a>
        <div class="conversation-user-info">
            <img src="<?= $otherUser['avatar'] ? UPLOAD_URL . 'avatars/' . sanitize($otherUser['avatar']) : SITE_URL . '/img/default-avatar.png' ?>"
                 alt="" class="avatar-medium">
            <div>
                <a href="<?= SITE_URL ?>/profile.php?id=<?= $otherUser['id'] ?>" class="conversation-user-name">
                    <?= sanitize($otherUser['username']) ?>
                </a>
                <span class="status-dot <?= $isOnline ? 'online' : 'offline' ?>"></span>
                <span class="status-text"><?= $isOnline ? 'En linea' : 'Desconectado' ?></span>
            </div>
        </div>
    </div>

    <!-- Lista de mensajes -->
    <div class="messages-list" id="messagesList">
        <?php if (empty($messages)): ?>
            <p class="text-center text-muted" style="padding: 2rem;">No hay mensajes aun. Envia el primero.</p>
        <?php endif; ?>
        <?php foreach ($messages as $msg): ?>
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
        <input type="hidden" name="conversation_id" value="<?= $convId ?>">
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
</div>

<script>
const form = document.getElementById('messageForm');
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

function appendMessage(msg) {
    const list = document.getElementById('messagesList');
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

// Polling
let lastMsgId = <?= !empty($messages) ? end($messages)['id'] : 0 ?>;
setInterval(function() {
    fetch('<?= SITE_URL ?>/api/message.php?conversation_id=<?= $convId ?>&after=' + lastMsgId)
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

// Scroll al final
const ml = document.getElementById('messagesList');
ml.scrollTop = ml.scrollHeight;
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
