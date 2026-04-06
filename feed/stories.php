<?php
// SocialPets — Stories (ver / crear)
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$db = getDB();
$userId = $_SESSION['user_id'];
$user = currentUser();

// ─── Crear story ────────────────────────────────────────
$action = $_GET['action'] ?? '';

if ($action === 'create') {
    $errors = [];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
            $errors[] = 'Token de seguridad invalido.';
        }

        if (empty($_FILES['image']['name'])) {
            $errors[] = 'La imagen es obligatoria.';
        }

        $caption = trim($_POST['caption'] ?? '');

        if (empty($errors)) {
            $imageName = uploadImage($_FILES['image'], 'stories');
            if (!$imageName) {
                $errors[] = 'Error al subir la imagen.';
            } else {
                $expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));
                $stmt = $db->prepare('INSERT INTO stories (user_id, image, caption, expires_at) VALUES (?, ?, ?, ?)');
                $stmt->execute([$userId, $imageName, $caption, $expiresAt]);

                flashMessage('success', 'Historia publicada.');
                redirect(SITE_URL . '/');
            }
        }
    }

    $pageTitle = 'Nueva historia';
    require_once __DIR__ . '/../includes/header.php';
    ?>

    <div class="container-narrow">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-circle-plus" style="font-size:1.3rem; color:var(--primary);"></i>
                <div class="user-info">
                    <span class="username">Nueva historia</span>
                    <div class="location">Desaparece en 24 horas</div>
                </div>
            </div>

            <?php if (!empty($errors)): ?>
            <div style="padding:1rem;">
                <?php foreach ($errors as $err): ?>
                    <div class="flash flash-danger" style="border-radius:var(--radius-sm); margin-bottom:0.5rem;"><?= sanitize($err) ?></div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" style="padding:1rem;">
                <input type="hidden" name="csrf_token" value="<?= generateCsrf() ?>">

                <div class="form-group">
                    <label for="image"><i class="fas fa-image"></i> Imagen *</label>
                    <input type="file" name="image" id="image" class="form-control image-input"
                           accept="image/jpeg,image/png,image/gif,image/webp" data-preview=".image-preview" required>
                    <img class="image-preview" alt="Vista previa">
                </div>

                <div class="form-group">
                    <label for="caption"><i class="fas fa-pen"></i> Texto (opcional)</label>
                    <input type="text" name="caption" id="caption" class="form-control"
                           placeholder="Anade un texto a tu historia..." maxlength="500">
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-paper-plane"></i> Publicar historia
                </button>
            </form>
        </div>
    </div>

    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

// ─── Ver stories de un usuario ──────────────────────────
$targetUserId = (int)($_GET['user'] ?? 0);
if (!$targetUserId) {
    redirect(SITE_URL . '/');
}

// Obtener stories activas del usuario
$stmtStories = $db->prepare('
    SELECT s.*, u.username, u.avatar
    FROM stories s
    JOIN users u ON s.user_id = u.id
    WHERE s.user_id = ? AND s.expires_at > NOW()
    ORDER BY s.created_at ASC
');
$stmtStories->execute([$targetUserId]);
$stories = $stmtStories->fetchAll();

if (empty($stories)) {
    flashMessage('info', 'Este usuario no tiene historias activas.');
    redirect(SITE_URL . '/');
}

// Registrar vista
foreach ($stories as $s) {
    if ($s['user_id'] !== $userId) {
        $stmtView = $db->prepare('INSERT IGNORE INTO story_views (story_id, user_id) VALUES (?, ?)');
        $stmtView->execute([$s['id'], $userId]);
        $db->prepare('UPDATE stories SET views_count = views_count + 1 WHERE id = ? AND NOT EXISTS (SELECT 1 FROM story_views WHERE story_id = ? AND user_id = ?)')->execute([$s['id'], $s['id'], $userId]);
    }
}

// Preparar datos JSON para el visor
$storiesJson = array_map(function($s) {
    return [
        'id'       => $s['id'],
        'image'    => storyImageUrl($s['image']),
        'caption'  => $s['caption'],
        'username' => $s['username'],
        'avatar'   => avatarUrl($s['avatar']),
        'time'     => timeAgo($s['created_at']),
    ];
}, $stories);

$pageTitle = 'Historia de ' . $stories[0]['username'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitize($pageTitle) ?> — <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
    <style>
        body { margin: 0; background: #000; overflow: hidden; }
    </style>
</head>
<body>

<div class="stories-viewer" data-stories='<?= json_encode($storiesJson, JSON_HEX_APOS | JSON_HEX_TAG) ?>' data-start="0">
    <div class="story-container">
        <div class="progress-bar"></div>

        <div class="story-header">
            <img src="" alt="">
            <span class="name"></span>
            <span class="time"></span>
            <a href="<?= SITE_URL ?>/" class="story-close"><i class="fas fa-times"></i></a>
        </div>

        <img src="" alt="" class="story-image">

        <div class="story-nav prev"></div>
        <div class="story-nav next"></div>

        <div class="story-caption"></div>
    </div>
</div>

<script src="<?= SITE_URL ?>/js/app.js"></script>
</body>
</html>
