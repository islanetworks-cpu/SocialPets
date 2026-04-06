<?php
// SocialPets — Pagina principal (feed / landing)
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Inicio';
require_once __DIR__ . '/includes/header.php';

if ($currentUser):
    // ─── Feed del usuario logueado ─────────────────────────
    $db = getDB();
    $userId = $currentUser['id'];
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = 10;
    $offset = ($page - 1) * $perPage;

    // Stories: usuarios seguidos + propio con stories activas
    $stmtStories = $db->prepare('
        SELECT DISTINCT u.id, u.username, u.avatar,
               (SELECT COUNT(*) FROM stories WHERE user_id = u.id AND expires_at > NOW()) AS story_count
        FROM users u
        WHERE (u.id IN (SELECT following_id FROM follows WHERE follower_id = ?) OR u.id = ?)
          AND EXISTS (SELECT 1 FROM stories WHERE user_id = u.id AND expires_at > NOW())
        ORDER BY u.id = ? DESC, u.username ASC
        LIMIT 20
    ');
    $stmtStories->execute([$userId, $userId, $userId]);
    $storyUsers = $stmtStories->fetchAll();

    // Posts: propios + de seguidos
    $stmtPosts = $db->prepare('
        SELECT p.*, u.username, u.avatar, u.is_verified,
               pet.name AS pet_name,
               (SELECT 1 FROM post_likes WHERE post_id = p.id AND user_id = ?) AS user_liked,
               (SELECT 1 FROM post_saves WHERE post_id = p.id AND user_id = ?) AS user_saved
        FROM posts p
        JOIN users u ON p.user_id = u.id
        LEFT JOIN pets pet ON p.pet_id = pet.id
        WHERE p.user_id = ? OR p.user_id IN (SELECT following_id FROM follows WHERE follower_id = ?)
        ORDER BY p.created_at DESC
        LIMIT ? OFFSET ?
    ');
    $stmtPosts->execute([$userId, $userId, $userId, $userId, $perPage, $offset]);
    $posts = $stmtPosts->fetchAll();

    // Total posts para paginacion
    $stmtTotal = $db->prepare('
        SELECT COUNT(*) FROM posts
        WHERE user_id = ? OR user_id IN (SELECT following_id FROM follows WHERE follower_id = ?)
    ');
    $stmtTotal->execute([$userId, $userId]);
    $totalPosts = (int)$stmtTotal->fetchColumn();
    $totalPages = ceil($totalPosts / $perPage);
?>

<div class="container-narrow">

    <!-- Stories bar -->
    <div class="stories-bar">
        <!-- Add story button -->
        <a href="<?= SITE_URL ?>/feed/stories.php?action=create" class="story-item add-story">
            <div class="story-ring">
                <img src="<?= avatarUrl($currentUser['avatar']) ?>" alt="Tu historia">
                <i class="fas fa-plus"></i>
            </div>
            <span class="story-name">Tu historia</span>
        </a>

        <?php foreach ($storyUsers as $su): ?>
        <a href="<?= SITE_URL ?>/feed/stories.php?user=<?= $su['id'] ?>" class="story-item">
            <div class="story-ring">
                <img src="<?= avatarUrl($su['avatar']) ?>" alt="<?= sanitize($su['username']) ?>">
            </div>
            <span class="story-name"><?= sanitize($su['username']) ?></span>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- Posts feed -->
    <?php if (empty($posts)): ?>
    <div class="empty-state">
        <i class="fas fa-camera-retro"></i>
        <h3>Tu feed esta vacio</h3>
        <p>Sigue a otros usuarios o publica tu primera foto para empezar.</p>
        <a href="<?= SITE_URL ?>/feed/explore.php" class="btn btn-primary" style="margin-top:1rem;">Explorar</a>
    </div>
    <?php else: ?>
        <?php foreach ($posts as $post): ?>
        <div class="card" id="post-<?= $post['id'] ?>">
            <div class="card-header">
                <a href="<?= SITE_URL ?>/profile/view.php?user=<?= sanitize($post['username']) ?>">
                    <img src="<?= avatarUrl($post['avatar']) ?>" alt="" class="avatar">
                </a>
                <div class="user-info">
                    <a href="<?= SITE_URL ?>/profile/view.php?user=<?= sanitize($post['username']) ?>" class="username">
                        <?= sanitize($post['username']) ?>
                        <?php if ($post['is_verified']): ?><i class="fas fa-check-circle" style="color:var(--primary);font-size:0.75rem;"></i><?php endif; ?>
                    </a>
                    <?php if ($post['pet_name']): ?>
                        <span class="pet-tag"><i class="fas fa-paw"></i> <?= sanitize($post['pet_name']) ?></span>
                    <?php endif; ?>
                    <?php if ($post['location']): ?>
                        <div class="location"><i class="fas fa-map-marker-alt"></i> <?= sanitize($post['location']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($post['image']): ?>
            <a href="<?= SITE_URL ?>/feed/post.php?id=<?= $post['id'] ?>">
                <img src="<?= postImageUrl($post['image']) ?>" alt="" class="card-image">
            </a>
            <?php endif; ?>

            <div class="card-actions">
                <button class="btn-icon like-btn <?= $post['user_liked'] ? 'active' : '' ?>"
                        data-post-id="<?= $post['id'] ?>"
                        data-url="<?= SITE_URL ?>/api/like.php">
                    <i class="<?= $post['user_liked'] ? 'fas' : 'far' ?> fa-heart"></i>
                </button>
                <a href="<?= SITE_URL ?>/feed/post.php?id=<?= $post['id'] ?>#comments" class="btn-icon">
                    <i class="far fa-comment"></i>
                </a>
                <button class="btn-icon share-btn" data-url="<?= SITE_URL ?>/feed/post.php?id=<?= $post['id'] ?>">
                    <i class="far fa-paper-plane"></i>
                </button>
                <span class="right">
                    <button class="btn-icon save-btn" data-post-id="<?= $post['id'] ?>" data-url="<?= SITE_URL ?>/api/save.php">
                        <i class="<?= $post['user_saved'] ? 'fas' : 'far' ?> fa-bookmark"></i>
                    </button>
                </span>
            </div>

            <div class="card-body">
                <div class="likes-count likes-count-<?= $post['id'] ?>"><?= $post['likes_count'] ?> Me gusta</div>
                <?php if ($post['caption']): ?>
                <div class="caption">
                    <a href="<?= SITE_URL ?>/profile/view.php?user=<?= sanitize($post['username']) ?>" class="username"><?= sanitize($post['username']) ?></a>
                    <?= nl2br(sanitize($post['caption'])) ?>
                </div>
                <?php endif; ?>
                <?php if ($post['comments_count'] > 0): ?>
                <a href="<?= SITE_URL ?>/feed/post.php?id=<?= $post['id'] ?>#comments" class="comments-link comments-count-<?= $post['id'] ?>">
                    Ver los <?= $post['comments_count'] ?> comentarios
                </a>
                <?php endif; ?>
                <div class="timestamp"><?= timeAgo($post['created_at']) ?></div>
            </div>

            <!-- Inline comment form -->
            <form class="comment-form" data-post-id="<?= $post['id'] ?>" action="<?= SITE_URL ?>/api/comment.php">
                <input type="text" name="content" placeholder="Escribe un comentario..." autocomplete="off">
                <button type="submit">Publicar</button>
            </form>
        </div>
        <?php endforeach; ?>

        <!-- Load more / pagination -->
        <?php if ($page < $totalPages): ?>
        <div class="load-more">
            <a href="?page=<?= $page + 1 ?>" class="btn btn-outline">Cargar mas</a>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- FAB: new post -->
<a href="<?= SITE_URL ?>/feed/create.php" class="fab" title="Nuevo post">
    <i class="fas fa-plus"></i>
</a>

<?php else: ?>
    <!-- ─── Landing page para visitantes ─────────────────── -->
    <div class="hero">
        <h1><i class="fas fa-paw"></i> Bienvenido a <?= SITE_NAME ?></h1>
        <p>La red social donde tu mascota es la estrella. Comparte fotos, conecta con otros amantes de los animales y encuentra todo lo que necesitas.</p>
        <a href="<?= SITE_URL ?>/auth/register.php" class="btn">Unirse gratis</a>
    </div>

    <div class="features">
        <div class="feature-card">
            <i class="fas fa-camera"></i>
            <h3>Comparte momentos</h3>
            <p>Publica fotos y stories de tus mascotas para que todos las vean.</p>
        </div>
        <div class="feature-card">
            <i class="fas fa-users"></i>
            <h3>Conecta</h3>
            <p>Sigue a otros amantes de los animales y descubre nuevos amigos peludos.</p>
        </div>
        <div class="feature-card">
            <i class="fas fa-store"></i>
            <h3>Tienda</h3>
            <p>Encuentra los mejores productos para tu mascota en nuestra tienda.</p>
        </div>
        <div class="feature-card">
            <i class="fas fa-comments"></i>
            <h3>Foro de ayuda</h3>
            <p>Consulta dudas sobre salud, alimentacion y cuidados de tus mascotas.</p>
        </div>
    </div>

    <div style="text-align:center; margin: 2rem 0;">
        <p style="color:var(--gray); margin-bottom:1rem;">Ya tienes cuenta?</p>
        <a href="<?= SITE_URL ?>/auth/login.php" class="btn btn-outline">Iniciar sesion</a>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
