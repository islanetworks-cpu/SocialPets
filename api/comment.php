<?php
// SocialPets — API: Add comment
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Debes iniciar sesion.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Metodo no permitido.']);
    exit;
}

$db = getDB();
$userId = $_SESSION['user_id'];
$postId = (int)($_POST['post_id'] ?? 0);
$content = trim($_POST['content'] ?? '');

if (!$postId || empty($content)) {
    echo json_encode(['error' => 'Datos incompletos.']);
    exit;
}

// Check post exists
$stmtPost = $db->prepare('SELECT id, user_id FROM posts WHERE id = ?');
$stmtPost->execute([$postId]);
$post = $stmtPost->fetch();

if (!$post) {
    echo json_encode(['error' => 'Post no encontrado.']);
    exit;
}

// Insert comment
$stmt = $db->prepare('INSERT INTO post_comments (post_id, user_id, content) VALUES (?, ?, ?)');
$stmt->execute([$postId, $userId, $content]);
$commentId = (int)$db->lastInsertId();

// Update comment count
$db->prepare('UPDATE posts SET comments_count = comments_count + 1 WHERE id = ?')->execute([$postId]);

// Notification
createNotification($post['user_id'], $userId, 'comment', $postId, 'comento en tu post.');

// Get user info for response
$user = currentUser();

// Get updated count
$stmtCount = $db->prepare('SELECT comments_count FROM posts WHERE id = ?');
$stmtCount->execute([$postId]);
$count = (int)$stmtCount->fetchColumn();

// Build HTML for the new comment
$html = '<div class="comment">'
    . '<a href="' . SITE_URL . '/profile/view.php?user=' . sanitize($user['username']) . '">'
    . '<img src="' . avatarUrl($user['avatar']) . '" alt="" class="avatar">'
    . '</a>'
    . '<div class="comment-body">'
    . '<span>'
    . '<a href="' . SITE_URL . '/profile/view.php?user=' . sanitize($user['username']) . '" class="username">' . sanitize($user['username']) . '</a> '
    . '<span class="text">' . nl2br(sanitize($content)) . '</span>'
    . '</span>'
    . '<div class="time">hace un momento</div>'
    . '</div></div>';

echo json_encode([
    'success' => true,
    'comment_id' => $commentId,
    'count' => $count,
    'html' => $html,
]);
