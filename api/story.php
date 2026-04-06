<?php
// SocialPets — API: Upload story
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

// Validate image
if (empty($_FILES['image']['name'])) {
    echo json_encode(['error' => 'La imagen es obligatoria.']);
    exit;
}

$imageName = uploadImage($_FILES['image'], 'stories');
if (!$imageName) {
    echo json_encode(['error' => 'Error al subir la imagen. Formatos: JPG, PNG, GIF, WEBP (max 10MB).']);
    exit;
}

$caption = trim($_POST['caption'] ?? '');
$expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));

$stmt = $db->prepare('INSERT INTO stories (user_id, image, caption, expires_at) VALUES (?, ?, ?, ?)');
$stmt->execute([$userId, $imageName, $caption, $expiresAt]);

$storyId = (int)$db->lastInsertId();

echo json_encode([
    'success' => true,
    'story_id' => $storyId,
    'image_url' => storyImageUrl($imageName),
    'expires_at' => $expiresAt,
]);
