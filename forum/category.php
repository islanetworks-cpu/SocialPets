<?php
require_once __DIR__ . '/../includes/header.php';

$db = getDB();
$slug = $_GET['slug'] ?? '';

if (!$slug) {
    flashMessage('warning', 'Categoria no encontrada.');
    redirect(SITE_URL . '/forum/');
}

$stmt = $db->prepare('SELECT * FROM forum_categories WHERE slug = ?');
$stmt->execute([$slug]);
$category = $stmt->fetch();

if (!$category) {
    flashMessage('warning', 'Categoria no encontrada.');
    redirect(SITE_URL . '/forum/');
}

$pageTitle = $category['name'] . ' — Foro';

// Paginacion
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$stmt = $db->prepare('SELECT COUNT(*) FROM forum_topics WHERE category_id = ?');
$stmt->execute([$category['id']]);
$totalTopics = (int)$stmt->fetchColumn();
$totalPages = max(1, ceil($totalTopics / $perPage));

// Temas: pinned primero, luego por actividad
$stmt = $db->prepare("
    SELECT ft.*, u.username, u.avatar,
           lr.username AS last_reply_user
    FROM forum_topics ft
    JOIN users u ON u.id = ft.user_id
    LEFT JOIN (
        SELECT fr.topic_id, u2.username
        FROM forum_replies fr
        JOIN users u2 ON u2.id = fr.user_id
        WHERE fr.id IN (SELECT MAX(id) FROM forum_replies GROUP BY topic_id)
    ) lr ON lr.topic_id = ft.id
    WHERE ft.category_id = ?
    ORDER BY ft.is_pinned DESC, COALESCE(ft.last_reply_at, ft.created_at) DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute([$category['id']]);
$topics = $stmt->fetchAll();
?>

<div class="container">
    <!-- Breadcrumb -->
    <nav class="breadcrumb">
        <a href="<?= SITE_URL ?>/forum/">Foro</a>
        <span>/</span>
        <span><?= $category['icon'] ?> <?= sanitize($category['name']) ?></span>
    </nav>

    <div class="forum-category-header">
        <div>
            <h2><?= $category['icon'] ?> <?= sanitize($category['name']) ?></h2>
            <p class="text-muted"><?= sanitize($category['description']) ?></p>
        </div>
        <?php if ($currentUser): ?>
            <a href="<?= SITE_URL ?>/forum/create_topic.php?category=<?= $category['id'] ?>" class="btn btn-primary">
                <i class="fas fa-plus"></i> Nuevo tema
            </a>
        <?php endif; ?>
    </div>

    <?php if (empty($topics)): ?>
    <div class="empty-state" style="padding: 3rem; text-align: center;">
        <i class="fas fa-comment-slash" style="font-size: 3rem; color: #ccc;"></i>
        <p>No hay temas en esta categoria aun. Se el primero en crear uno.</p>
    </div>
    <?php else: ?>
    <div class="topics-list">
        <?php foreach ($topics as $topic): ?>
        <div class="topic-row <?= $topic['is_pinned'] ? 'topic-pinned' : '' ?>">
            <div class="topic-icon">
                <?php if ($topic['is_pinned']): ?>
                    <i class="fas fa-thumbtack" style="color: #e67e22;" title="Fijado"></i>
                <?php elseif ($topic['is_solved']): ?>
                    <i class="fas fa-check-circle" style="color: #27ae60;" title="Resuelto"></i>
                <?php else: ?>
                    <i class="fas fa-comment-dots" style="color: #999;"></i>
                <?php endif; ?>
            </div>
            <div class="topic-info">
                <a href="<?= SITE_URL ?>/forum/topic.php?id=<?= $topic['id'] ?>" class="topic-title">
                    <?php if ($topic['is_pinned']): ?>
                        <span class="badge badge-warning">Fijado</span>
                    <?php endif; ?>
                    <?php if ($topic['is_solved']): ?>
                        <span class="badge badge-success">Resuelto</span>
                    <?php endif; ?>
                    <?= sanitize($topic['title']) ?>
                </a>
                <div class="topic-meta">
                    <img src="<?= $topic['avatar'] ? UPLOAD_URL . 'avatars/' . sanitize($topic['avatar']) : SITE_URL . '/img/default-avatar.png' ?>"
                         alt="" class="avatar-tiny">
                    <span>por <strong><?= sanitize($topic['username']) ?></strong></span>
                    <span><?= timeAgo($topic['created_at']) ?></span>
                </div>
            </div>
            <div class="topic-stats">
                <div class="stat">
                    <span class="stat-number"><?= $topic['replies_count'] ?></span>
                    <span class="stat-label">respuestas</span>
                </div>
                <div class="stat">
                    <span class="stat-number"><?= $topic['views_count'] ?></span>
                    <span class="stat-label">vistas</span>
                </div>
            </div>
            <div class="topic-last-reply">
                <?php if ($topic['last_reply_at']): ?>
                    <span>Ultima resp.</span>
                    <span><?= timeAgo($topic['last_reply_at']) ?></span>
                    <?php if ($topic['last_reply_user']): ?>
                        <span>por <?= sanitize($topic['last_reply_user']) ?></span>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="text-muted">Sin respuestas</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Paginacion -->
    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <a href="<?= SITE_URL ?>/forum/category.php?slug=<?= sanitize($slug) ?>&page=<?= $p ?>"
               class="pagination-link <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
