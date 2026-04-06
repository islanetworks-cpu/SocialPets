<?php
require_once __DIR__ . '/../includes/header.php';

$db = getDB();
$topicId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($topicId <= 0) {
    flashMessage('warning', 'Tema no encontrado.');
    redirect(SITE_URL . '/forum/');
}

// Obtener tema
$stmt = $db->prepare('
    SELECT ft.*, u.username, u.avatar, u.id AS author_id,
           fc.name AS category_name, fc.slug AS category_slug, fc.icon AS category_icon
    FROM forum_topics ft
    JOIN users u ON u.id = ft.user_id
    JOIN forum_categories fc ON fc.id = ft.category_id
    WHERE ft.id = ?
');
$stmt->execute([$topicId]);
$topic = $stmt->fetch();

if (!$topic) {
    flashMessage('warning', 'Tema no encontrado.');
    redirect(SITE_URL . '/forum/');
}

$pageTitle = $topic['title'];

// Incrementar vistas
$stmt = $db->prepare('UPDATE forum_topics SET views_count = views_count + 1 WHERE id = ?');
$stmt->execute([$topicId]);

// Marcar como resuelto (solo el autor)
if (isset($_POST['mark_solved']) && $currentUser && $currentUser['id'] == $topic['author_id']) {
    if (verifyCsrf($_POST['csrf_token'] ?? '')) {
        $newStatus = $topic['is_solved'] ? 0 : 1;
        $stmt = $db->prepare('UPDATE forum_topics SET is_solved = ? WHERE id = ?');
        $stmt->execute([$newStatus, $topicId]);
        redirect(SITE_URL . '/forum/topic.php?id=' . $topicId);
    }
}

// Marcar respuesta como solucion (solo el autor del tema)
if (isset($_POST['mark_solution']) && $currentUser && $currentUser['id'] == $topic['author_id']) {
    if (verifyCsrf($_POST['csrf_token'] ?? '')) {
        $replyId = (int)$_POST['reply_id'];
        // Quitar solucion anterior
        $stmt = $db->prepare('UPDATE forum_replies SET is_solution = 0 WHERE topic_id = ?');
        $stmt->execute([$topicId]);
        // Marcar nueva solucion
        $stmt = $db->prepare('UPDATE forum_replies SET is_solution = 1 WHERE id = ? AND topic_id = ?');
        $stmt->execute([$replyId, $topicId]);
        // Marcar tema como resuelto
        $stmt = $db->prepare('UPDATE forum_topics SET is_solved = 1 WHERE id = ?');
        $stmt->execute([$topicId]);
        redirect(SITE_URL . '/forum/topic.php?id=' . $topicId);
    }
}

// Enviar respuesta
if (isset($_POST['submit_reply']) && $currentUser) {
    if (verifyCsrf($_POST['csrf_token'] ?? '')) {
        $content = trim($_POST['content'] ?? '');
        if ($content) {
            $stmt = $db->prepare('INSERT INTO forum_replies (topic_id, user_id, content) VALUES (?, ?, ?)');
            $stmt->execute([$topicId, $currentUser['id'], $content]);

            // Actualizar contadores
            $stmt = $db->prepare('UPDATE forum_topics SET replies_count = replies_count + 1, last_reply_at = NOW() WHERE id = ?');
            $stmt->execute([$topicId]);

            // Notificar al autor
            if ($currentUser['id'] != $topic['author_id']) {
                $stmt = $db->prepare('
                    INSERT INTO notifications (user_id, from_user_id, type, reference_id, content)
                    VALUES (?, ?, "comment", ?, ?)
                ');
                $preview = mb_substr($content, 0, 80);
                $stmt->execute([$topic['author_id'], $currentUser['id'], $topicId, $preview]);
            }

            flashMessage('success', 'Respuesta publicada.');
            redirect(SITE_URL . '/forum/topic.php?id=' . $topicId);
        }
    }
}

// Recargar topic para reflejar cambios
$stmt = $db->prepare('SELECT is_solved FROM forum_topics WHERE id = ?');
$stmt->execute([$topicId]);
$topicRefresh = $stmt->fetch();
$topic['is_solved'] = $topicRefresh['is_solved'];

// Obtener respuestas
$stmt = $db->prepare('
    SELECT fr.*, u.username, u.avatar
    FROM forum_replies fr
    JOIN users u ON u.id = fr.user_id
    WHERE fr.topic_id = ?
    ORDER BY fr.is_solution DESC, fr.created_at ASC
');
$stmt->execute([$topicId]);
$replies = $stmt->fetchAll();

$isAuthor = $currentUser && $currentUser['id'] == $topic['author_id'];
?>

<div class="container">
    <!-- Breadcrumb -->
    <nav class="breadcrumb">
        <a href="<?= SITE_URL ?>/forum/">Foro</a>
        <span>/</span>
        <a href="<?= SITE_URL ?>/forum/category.php?slug=<?= sanitize($topic['category_slug']) ?>">
            <?= $topic['category_icon'] ?> <?= sanitize($topic['category_name']) ?>
        </a>
        <span>/</span>
        <span><?= sanitize($topic['title']) ?></span>
    </nav>

    <!-- Tema original -->
    <article class="topic-post">
        <div class="topic-post-header">
            <h1>
                <?php if ($topic['is_solved']): ?>
                    <span class="badge badge-success">Resuelto</span>
                <?php endif; ?>
                <?php if ($topic['is_pinned']): ?>
                    <span class="badge badge-warning">Fijado</span>
                <?php endif; ?>
                <?= sanitize($topic['title']) ?>
            </h1>
            <div class="topic-post-meta">
                <span><i class="fas fa-eye"></i> <?= $topic['views_count'] + 1 ?> vistas</span>
                <span><i class="fas fa-reply"></i> <?= $topic['replies_count'] ?> respuestas</span>
                <span><i class="fas fa-clock"></i> <?= timeAgo($topic['created_at']) ?></span>
            </div>
        </div>

        <div class="post-body">
            <div class="post-author">
                <img src="<?= $topic['avatar'] ? UPLOAD_URL . 'avatars/' . sanitize($topic['avatar']) : SITE_URL . '/img/default-avatar.png' ?>"
                     alt="" class="avatar-medium">
                <a href="<?= SITE_URL ?>/profile.php?id=<?= $topic['author_id'] ?>"><?= sanitize($topic['username']) ?></a>
                <span class="post-date"><?= date('d/m/Y H:i', strtotime($topic['created_at'])) ?></span>
            </div>
            <div class="post-content">
                <?= nl2br(sanitize($topic['content'])) ?>
            </div>
        </div>

        <?php if ($isAuthor): ?>
        <div class="topic-actions">
            <form method="POST" style="display: inline;">
                <input type="hidden" name="csrf_token" value="<?= generateCsrf() ?>">
                <button type="submit" name="mark_solved" class="btn btn-sm <?= $topic['is_solved'] ? 'btn-outline' : 'btn-success' ?>">
                    <i class="fas fa-check-circle"></i>
                    <?= $topic['is_solved'] ? 'Desmarcar como resuelto' : 'Marcar como resuelto' ?>
                </button>
            </form>
        </div>
        <?php endif; ?>
    </article>

    <!-- Respuestas -->
    <section class="replies-section">
        <h3><i class="fas fa-reply"></i> Respuestas (<?= count($replies) ?>)</h3>

        <?php foreach ($replies as $reply): ?>
        <div class="reply-card <?= $reply['is_solution'] ? 'reply-solution' : '' ?>" id="reply-<?= $reply['id'] ?>">
            <?php if ($reply['is_solution']): ?>
                <div class="solution-badge">
                    <i class="fas fa-check-circle"></i> Solucion aceptada
                </div>
            <?php endif; ?>
            <div class="post-body">
                <div class="post-author">
                    <img src="<?= $reply['avatar'] ? UPLOAD_URL . 'avatars/' . sanitize($reply['avatar']) : SITE_URL . '/img/default-avatar.png' ?>"
                         alt="" class="avatar-small">
                    <a href="<?= SITE_URL ?>/profile.php?id=<?= $reply['user_id'] ?>"><?= sanitize($reply['username']) ?></a>
                    <span class="post-date"><?= date('d/m/Y H:i', strtotime($reply['created_at'])) ?></span>
                </div>
                <div class="post-content">
                    <?= nl2br(sanitize($reply['content'])) ?>
                </div>
            </div>
            <?php if ($isAuthor && !$reply['is_solution']): ?>
            <div class="reply-actions">
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrf() ?>">
                    <input type="hidden" name="reply_id" value="<?= $reply['id'] ?>">
                    <button type="submit" name="mark_solution" class="btn btn-sm btn-outline"
                            title="Marcar esta respuesta como la solucion">
                        <i class="fas fa-check"></i> Marcar como solucion
                    </button>
                </form>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>

        <?php if (empty($replies)): ?>
            <p class="text-muted" style="padding: 1rem;">Aun no hay respuestas. Se el primero en responder.</p>
        <?php endif; ?>
    </section>

    <!-- Formulario de respuesta -->
    <?php if ($currentUser): ?>
    <section class="reply-form-section">
        <h3><i class="fas fa-pen"></i> Tu respuesta</h3>
        <form method="POST" class="reply-form">
            <input type="hidden" name="csrf_token" value="<?= generateCsrf() ?>">
            <div class="form-group">
                <textarea name="content" rows="5" placeholder="Escribe tu respuesta..." required></textarea>
            </div>
            <button type="submit" name="submit_reply" class="btn btn-primary">
                <i class="fas fa-paper-plane"></i> Publicar respuesta
            </button>
        </form>
    </section>
    <?php else: ?>
    <div class="text-center" style="padding: 2rem;">
        <p><a href="<?= SITE_URL ?>/auth/login.php">Inicia sesion</a> para responder a este tema.</p>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
