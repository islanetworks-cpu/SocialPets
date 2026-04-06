<?php
$pageTitle = 'Foro';
require_once __DIR__ . '/../includes/header.php';

$db = getDB();

// Categorias con conteo de temas
$categories = $db->query('
    SELECT fc.*,
           (SELECT COUNT(*) FROM forum_topics WHERE category_id = fc.id) AS real_topics_count
    FROM forum_categories fc
    ORDER BY fc.sort_order ASC
')->fetchAll();

// Temas recientes
$recentTopics = $db->query('
    SELECT ft.id, ft.title, ft.is_solved, ft.created_at, ft.replies_count,
           u.username, u.avatar,
           fc.name AS category_name, fc.slug AS category_slug
    FROM forum_topics ft
    JOIN users u ON u.id = ft.user_id
    JOIN forum_categories fc ON fc.id = ft.category_id
    ORDER BY ft.created_at DESC
    LIMIT 5
')->fetchAll();

// Busqueda
$search = trim($_GET['q'] ?? '');
$searchResults = [];
if ($search) {
    $stmt = $db->prepare('
        SELECT ft.*, u.username, u.avatar, fc.name AS category_name, fc.slug AS category_slug
        FROM forum_topics ft
        JOIN users u ON u.id = ft.user_id
        JOIN forum_categories fc ON fc.id = ft.category_id
        WHERE ft.title LIKE ? OR ft.content LIKE ?
        ORDER BY ft.created_at DESC
        LIMIT 20
    ');
    $stmt->execute(['%' . $search . '%', '%' . $search . '%']);
    $searchResults = $stmt->fetchAll();
}
?>

<div class="container">
    <div class="forum-header">
        <h2><i class="fas fa-comments"></i> Foro de la comunidad</h2>
        <div class="forum-header-actions">
            <form method="GET" class="forum-search-form">
                <input type="text" name="q" placeholder="Buscar en el foro..." value="<?= sanitize($search) ?>">
                <button type="submit"><i class="fas fa-search"></i></button>
            </form>
            <?php if ($currentUser): ?>
                <a href="<?= SITE_URL ?>/forum/create_topic.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Nuevo tema
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($search && !empty($searchResults)): ?>
    <section class="forum-search-results">
        <h3>Resultados para "<?= sanitize($search) ?>" (<?= count($searchResults) ?>)</h3>
        <div class="topics-list">
            <?php foreach ($searchResults as $topic): ?>
            <div class="topic-row">
                <div class="topic-icon">
                    <?php if ($topic['is_solved']): ?>
                        <i class="fas fa-check-circle" style="color: #27ae60;" title="Resuelto"></i>
                    <?php else: ?>
                        <i class="fas fa-comment-dots" style="color: #999;"></i>
                    <?php endif; ?>
                </div>
                <div class="topic-info">
                    <a href="<?= SITE_URL ?>/forum/topic.php?id=<?= $topic['id'] ?>" class="topic-title">
                        <?= sanitize($topic['title']) ?>
                    </a>
                    <div class="topic-meta">
                        <span>por <?= sanitize($topic['username']) ?></span>
                        <span>en <a href="<?= SITE_URL ?>/forum/category.php?slug=<?= sanitize($topic['category_slug']) ?>"><?= sanitize($topic['category_name']) ?></a></span>
                        <span><?= timeAgo($topic['created_at']) ?></span>
                    </div>
                </div>
                <div class="topic-stats">
                    <span><i class="fas fa-reply"></i> <?= $topic['replies_count'] ?></span>
                    <span><i class="fas fa-eye"></i> <?= $topic['views_count'] ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php elseif ($search): ?>
        <p class="text-muted" style="padding: 1rem;">No se encontraron resultados para "<?= sanitize($search) ?>".</p>
    <?php endif; ?>

    <div class="forum-layout">
        <!-- Categorias -->
        <div class="forum-main">
            <h3>Categorias</h3>
            <div class="forum-categories">
                <?php foreach ($categories as $cat): ?>
                <a href="<?= SITE_URL ?>/forum/category.php?slug=<?= sanitize($cat['slug']) ?>" class="forum-category-card">
                    <span class="forum-category-icon"><?= $cat['icon'] ?></span>
                    <div class="forum-category-info">
                        <h4><?= sanitize($cat['name']) ?></h4>
                        <p><?= sanitize($cat['description']) ?></p>
                    </div>
                    <div class="forum-category-count">
                        <span class="count-number"><?= $cat['real_topics_count'] ?></span>
                        <span class="count-label">temas</span>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Temas recientes -->
        <aside class="forum-sidebar">
            <h3><i class="fas fa-clock"></i> Temas recientes</h3>
            <?php if (empty($recentTopics)): ?>
                <p class="text-muted">No hay temas aun.</p>
            <?php endif; ?>
            <?php foreach ($recentTopics as $topic): ?>
            <div class="sidebar-topic">
                <a href="<?= SITE_URL ?>/forum/topic.php?id=<?= $topic['id'] ?>" class="sidebar-topic-title">
                    <?php if ($topic['is_solved']): ?>
                        <i class="fas fa-check-circle" style="color: #27ae60;" title="Resuelto"></i>
                    <?php endif; ?>
                    <?= sanitize($topic['title']) ?>
                </a>
                <div class="sidebar-topic-meta">
                    <img src="<?= $topic['avatar'] ? UPLOAD_URL . 'avatars/' . sanitize($topic['avatar']) : SITE_URL . '/img/default-avatar.png' ?>"
                         alt="" class="avatar-tiny">
                    <span><?= sanitize($topic['username']) ?></span>
                    <span><?= timeAgo($topic['created_at']) ?></span>
                    <span><i class="fas fa-reply"></i> <?= $topic['replies_count'] ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </aside>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
