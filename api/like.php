<?php
// SocialPets — API: Toggle like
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

if (!$postId) {
    echo json_encode(['error' => 'Post no valido.']);
    exit;
}

// Check post exists
$stmtPost = $db->prepare('SELECT id, user_id, likes_count FROM posts WHERE id = ?');
$stmtPost->execute([$postId]);
$post = $stmtPost->fetch();

if (!$post) {
    echo json_encode(['error' => 'Post no encontrado.']);
    exit;
}

// Check if already liked
$stmtCheck = $db->prepare('SELECT id FROM post_likes WHERE post_id = ? AND user_id = ?');
$stmtCheck->execute([$postId, $userId]);
$existing = $stmtCheck->fetchColumn();

if ($existing) {
    // Unlike
    $db->prepare('DELETE FROM post_likes WHERE post_id = ? AND user_id = ?')->execute([$postId, $userId]);
    $db->prepare('UPDATE posts SET likes_count = GREATEST(likes_count - 1, 0) WHERE id = ?')->execute([$postId]);
    $liked = false;
} else {
    // Like
    $db->prepare('INSERT INTO post_likes (post_id, user_id) VALUES (?, ?)')->execute([$postId, $userId]);
    $db->prepare('UPDATE posts SET likes_count = likes_count + 1 WHERE id = ?')->execute([$postId]);
    $liked = true;

    // Notification
    createNotification($post['user_id'], $userId, 'like', $postId, 'le dio me gusta a tu post.');
}

// Get updated count
$stmtCount = $db->prepare('SELECT likes_count FROM posts WHERE id = ?');
$stmtCount->execute([$postId]);
$count = (int)$stmtCount->fetchColumn();

echo json_encode(['liked' => $liked, 'count' => $count]);
