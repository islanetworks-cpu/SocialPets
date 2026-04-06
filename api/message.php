<?php
// API de mensajeria - AJAX endpoint
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'No autenticado']);
    exit;
}

$db = getDB();
$userId = $_SESSION['user_id'];

// ─── GET: obtener mensajes nuevos (polling) ─────────────────
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $convId = isset($_GET['conversation_id']) ? (int)$_GET['conversation_id'] : 0;
    $after = isset($_GET['after']) ? (int)$_GET['after'] : 0;

    if ($convId <= 0) {
        echo json_encode(['success' => false, 'error' => 'Conversacion no valida']);
        exit;
    }

    // Verificar pertenencia
    $stmt = $db->prepare('SELECT id FROM conversations WHERE id = ? AND (user1_id = ? OR user2_id = ?)');
    $stmt->execute([$convId, $userId, $userId]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Acceso denegado']);
        exit;
    }

    // Marcar como leidos
    $stmt = $db->prepare('UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND sender_id != ? AND is_read = 0');
    $stmt->execute([$convId, $userId]);

    // Obtener mensajes nuevos
    $stmt = $db->prepare('
        SELECT m.id, m.sender_id, m.content, m.attachment, m.attachment_type,
               m.is_read, m.created_at, u.username, u.avatar
        FROM messages m
        JOIN users u ON u.id = m.sender_id
        WHERE m.conversation_id = ? AND m.id > ?
        ORDER BY m.created_at ASC
    ');
    $stmt->execute([$convId, $after]);
    $messages = $stmt->fetchAll();

    $result = [];
    foreach ($messages as $msg) {
        $result[] = [
            'id' => (int)$msg['id'],
            'sender_id' => (int)$msg['sender_id'],
            'content' => $msg['content'],
            'attachment' => $msg['attachment'],
            'attachment_type' => $msg['attachment_type'],
            'is_read' => (int)$msg['is_read'],
            'time' => date('H:i', strtotime($msg['created_at'])),
            'username' => $msg['username'],
            'avatar' => $msg['avatar'],
        ];
    }

    echo json_encode(['success' => true, 'messages' => $result]);
    exit;
}

// ─── POST: enviar mensaje ───────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $convId = isset($_POST['conversation_id']) ? (int)$_POST['conversation_id'] : 0;
    $content = trim($_POST['content'] ?? '');
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!verifyCsrf($csrfToken)) {
        echo json_encode(['success' => false, 'error' => 'Token CSRF invalido']);
        exit;
    }

    if ($convId <= 0) {
        echo json_encode(['success' => false, 'error' => 'Conversacion no valida']);
        exit;
    }

    // Verificar pertenencia
    $stmt = $db->prepare('SELECT * FROM conversations WHERE id = ? AND (user1_id = ? OR user2_id = ?)');
    $stmt->execute([$convId, $userId, $userId]);
    $conv = $stmt->fetch();
    if (!$conv) {
        echo json_encode(['success' => false, 'error' => 'Acceso denegado']);
        exit;
    }

    // Procesar adjunto
    $attachment = '';
    $attachmentType = '';

    if (!empty($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        $fileType = $_FILES['attachment']['type'];
        if (in_array($fileType, ALLOWED_IMAGE_TYPES)) {
            $uploaded = uploadImage($_FILES['attachment'], 'messages');
            if ($uploaded) {
                $attachment = $uploaded;
                $attachmentType = 'image';
            }
        } elseif (in_array($fileType, ALLOWED_FILE_TYPES)) {
            $uploaded = uploadFile($_FILES['attachment'], 'messages');
            if ($uploaded) {
                $attachment = $uploaded;
                $attachmentType = 'file';
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'Tipo de archivo no permitido']);
            exit;
        }
    }

    // Validar que haya contenido o adjunto
    if ($content === '' && $attachment === '') {
        echo json_encode(['success' => false, 'error' => 'El mensaje no puede estar vacio']);
        exit;
    }

    // Insertar mensaje
    $stmt = $db->prepare('
        INSERT INTO messages (conversation_id, sender_id, content, attachment, attachment_type)
        VALUES (?, ?, ?, ?, ?)
    ');
    $stmt->execute([$convId, $userId, $content, $attachment, $attachmentType]);
    $msgId = (int)$db->lastInsertId();

    // Actualizar last_message_at
    $stmt = $db->prepare('UPDATE conversations SET last_message_at = NOW() WHERE id = ?');
    $stmt->execute([$convId]);

    // Crear notificacion para el otro usuario
    $otherId = $conv['user1_id'] == $userId ? $conv['user2_id'] : $conv['user1_id'];
    $stmt = $db->prepare('
        INSERT INTO notifications (user_id, from_user_id, type, reference_id, content)
        VALUES (?, ?, "message", ?, ?)
    ');
    $preview = $content ? mb_substr($content, 0, 50) : 'Te ha enviado un archivo';
    $stmt->execute([$otherId, $userId, $convId, $preview]);

    echo json_encode([
        'success' => true,
        'message' => [
            'id' => $msgId,
            'sender_id' => $userId,
            'content' => $content,
            'attachment' => $attachment,
            'attachment_type' => $attachmentType,
            'is_read' => 0,
            'time' => date('H:i'),
        ]
    ]);
    exit;
}

echo json_encode(['success' => false, 'error' => 'Metodo no soportado']);
