<?php
// SocialPets — API: Toggle follow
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
$targetId = (int)($_POST['user_id'] ?? 0);

if (!$targetId || $targetId === $userId) {
    echo json_encode(['error' => 'Usuario no valido.']);
    exit;
}

// Check target user exists
$stmtCheck = $db->prepare('SELECT id FROM users WHERE id = ?');
$stmtCheck->execute([$targetId]);
if (!$stmtCheck->fetchColumn()) {
    echo json_encode(['error' => 'Usuario no encontrado.']);
    exit;
}

// Check if already following
$stmtFollow = $db->prepare('SELECT id FROM follows WHERE follower_id = ? AND following_id = ?');
$stmtFollow->execute([$userId, $targetId]);
$existing = $stmtFollow->fetchColumn();

if ($existing) {
    // Unfollow
    $db->prepare('DELETE FROM follows WHERE follower_id = ? AND following_id = ?')->execute([$userId, $targetId]);
    $following = false;
} else {
    // Follow
    $db->prepare('INSERT INTO follows (follower_id, following_id) VALUES (?, ?)')->execute([$userId, $targetId]);
    $following = true;

    // Notification
    createNotification($targetId, $userId, 'follow', null, 'empezo a seguirte.');
}

echo json_encode(['following' => $following]);
