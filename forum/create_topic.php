<?php
$pageTitle = 'Nuevo tema';
require_once __DIR__ . '/../includes/header.php';
requireLogin();

$db = getDB();

// Categorias para el select
$categories = $db->query('SELECT * FROM forum_categories ORDER BY sort_order ASC')->fetchAll();

$errors = [];
$selectedCategory = isset($_GET['category']) ? (int)$_GET['category'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token CSRF invalido.';
    }

    $categoryId = (int)($_POST['category_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $selectedCategory = $categoryId;

    if (!$categoryId) $errors[] = 'Selecciona una categoria.';
    if (!$title) $errors[] = 'El titulo es obligatorio.';
    if (mb_strlen($title) > 255) $errors[] = 'El titulo es demasiado largo (max 255 caracteres).';
    if (!$content) $errors[] = 'El contenido es obligatorio.';

    // Verificar que la categoria existe
    if ($categoryId) {
        $stmt = $db->prepare('SELECT id FROM forum_categories WHERE id = ?');
        $stmt->execute([$categoryId]);
        if (!$stmt->fetch()) {
            $errors[] = 'Categoria no valida.';
        }
    }

    if (empty($errors)) {
        $stmt = $db->prepare('INSERT INTO forum_topics (category_id, user_id, title, content) VALUES (?, ?, ?, ?)');
        $stmt->execute([$categoryId, $currentUser['id'], $title, $content]);
        $topicId = (int)$db->lastInsertId();

        // Actualizar contador de la categoria
        $stmt = $db->prepare('UPDATE forum_categories SET topics_count = topics_count + 1 WHERE id = ?');
        $stmt->execute([$categoryId]);

        flashMessage('success', 'Tema creado correctamente.');
        redirect(SITE_URL . '/forum/topic.php?id=' . $topicId);
    }
}
?>

<div class="container">
    <!-- Breadcrumb -->
    <nav class="breadcrumb">
        <a href="<?= SITE_URL ?>/forum/">Foro</a>
        <span>/</span>
        <span>Nuevo tema</span>
    </nav>

    <h2><i class="fas fa-plus-circle"></i> Crear nuevo tema</h2>

    <?php if (!empty($errors)): ?>
    <div class="flash flash-danger">
        <ul>
            <?php foreach ($errors as $err): ?>
                <li><?= sanitize($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <form method="POST" class="create-topic-form">
        <input type="hidden" name="csrf_token" value="<?= generateCsrf() ?>">

        <div class="form-group">
            <label for="category_id">Categoria</label>
            <select name="category_id" id="category_id" required>
                <option value="">Selecciona una categoria</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= $selectedCategory == $cat['id'] ? 'selected' : '' ?>>
                        <?= $cat['icon'] ?> <?= sanitize($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="title">Titulo</label>
            <input type="text" id="title" name="title" maxlength="255"
                   value="<?= sanitize($_POST['title'] ?? '') ?>"
                   placeholder="Escribe un titulo descriptivo..." required>
        </div>

        <div class="form-group">
            <label for="content">Contenido</label>
            <textarea id="content" name="content" rows="10"
                      placeholder="Describe tu tema con todo el detalle posible..." required><?= sanitize($_POST['content'] ?? '') ?></textarea>
        </div>

        <div class="form-actions">
            <a href="<?= SITE_URL ?>/forum/" class="btn btn-outline">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-paper-plane"></i> Publicar tema
            </button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
