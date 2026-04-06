<?php
// SocialPets — Crear nuevo post
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$db = getDB();
$userId = $_SESSION['user_id'];

// Obtener mascotas del usuario
$stmtPets = $db->prepare('SELECT id, name, species FROM pets WHERE user_id = ? ORDER BY name');
$stmtPets->execute([$userId]);
$userPets = $stmtPets->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar CSRF
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token de seguridad invalido.';
    }

    $caption = trim($_POST['caption'] ?? '');
    $petId = !empty($_POST['pet_id']) ? (int)$_POST['pet_id'] : null;
    $location = trim($_POST['location'] ?? '');

    // Validar imagen
    if (empty($_FILES['image']['name'])) {
        $errors[] = 'La imagen es obligatoria.';
    }

    // Validar que la mascota pertenece al usuario
    if ($petId) {
        $stmtCheck = $db->prepare('SELECT 1 FROM pets WHERE id = ? AND user_id = ?');
        $stmtCheck->execute([$petId, $userId]);
        if (!$stmtCheck->fetchColumn()) {
            $errors[] = 'Mascota no valida.';
            $petId = null;
        }
    }

    if (empty($errors)) {
        // Subir imagen
        $imageName = uploadImage($_FILES['image'], 'posts');
        if (!$imageName) {
            $errors[] = 'Error al subir la imagen. Formatos permitidos: JPG, PNG, GIF, WEBP (max 10MB).';
        } else {
            // Insertar post
            $stmt = $db->prepare('
                INSERT INTO posts (user_id, pet_id, caption, image, location)
                VALUES (?, ?, ?, ?, ?)
            ');
            $stmt->execute([$userId, $petId, $caption, $imageName, $location]);
            $postId = (int)$db->lastInsertId();

            // Extraer y guardar hashtags
            $hashtags = extractHashtags($caption);
            if (!empty($hashtags)) {
                savePostHashtags($postId, $hashtags);
            }

            flashMessage('success', 'Post publicado correctamente.');
            redirect(SITE_URL . '/feed/post.php?id=' . $postId);
        }
    }
}

$pageTitle = 'Nuevo post';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-narrow">
    <div class="card">
        <div class="card-header">
            <i class="fas fa-plus-circle" style="font-size:1.3rem; color:var(--primary);"></i>
            <div class="user-info">
                <span class="username">Nuevo post</span>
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
                <label for="caption"><i class="fas fa-pen"></i> Descripcion</label>
                <textarea name="caption" id="caption" class="form-control" rows="4"
                          placeholder="Escribe algo sobre tu mascota... Usa #hashtags"><?= sanitize($_POST['caption'] ?? '') ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="pet_id"><i class="fas fa-paw"></i> Mascota</label>
                    <select name="pet_id" id="pet_id" class="form-control">
                        <option value="">-- Ninguna --</option>
                        <?php foreach ($userPets as $pet): ?>
                            <option value="<?= $pet['id'] ?>" <?= (($_POST['pet_id'] ?? '') == $pet['id']) ? 'selected' : '' ?>>
                                <?= sanitize($pet['name']) ?> (<?= sanitize($pet['species']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="location"><i class="fas fa-map-marker-alt"></i> Ubicacion</label>
                    <input type="text" name="location" id="location" class="form-control"
                           placeholder="Ej: Madrid, Espana" value="<?= sanitize($_POST['location'] ?? '') ?>">
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="margin-top:0.5rem;">
                <i class="fas fa-paper-plane"></i> Publicar
            </button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
