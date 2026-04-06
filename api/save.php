<?php
// SocialPets — API: Toggle save post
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
$stmtPost = $db->prepare('SELECT id FROM posts WHERE id = ?');
$stmtPost->execute([$postId]);
if (!$stmtPost->fetchColumn()) {
    echo json_encode(['error' => 'Post no encontrado.']);
    exit;
}

// Check if already saved
$stmtCheck = $db->prepare('SELECT id FROM post_saves WHERE post_id = ? AND user_id = ?');
$stmtCheck->execute([$postId, $userId]);
$existing = $stmtCheck->fetchColumn();

if ($existing) {
    // Unsave
    $db->prepare('DELETE FROM post_saves WHERE post_id = ? AND user_id = ?')->execute([$postId, $userId]);
    $saved = false;
} else {
    // Save
    $db->prepare('INSERT INTO post_saves (post_id, user_id) VALUES (?, ?)')->execute([$postId, $userId]);
    $saved = true;
}

echo json_encode(['saved' => $saved]);
