<?php
// SocialPets — Explorar / Descubrir
require_once __DIR__ . '/../includes/functions.php';

$db = getDB();
$user = currentUser();
$userId = $user ? $user['id'] : 0;

$searchTag = trim($_GET['tag'] ?? '');
$searchQuery = trim($_GET['q'] ?? '');

$pageTitle = 'Explorar';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="main-content">
    <h2 style="margin-bottom:1rem;"><i class="fas fa-compass"></i> Explorar</h2>

    <!-- Search -->
    <form action="" method="GET" style="margin-bottom:1.5rem;">
        <div style="display:flex; gap:0.5rem;">
            <input type="text" name="q" class="form-control" placeholder="Buscar por hashtag o usuario..."
                   value="<?= sanitize($searchQuery) ?>">
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
        </div>
    </form>

    <?php
    // ─── Busqueda por hashtag ────────────────────────────
    if ($searchTag):
        $stmtTagPosts = $db->prepare('
            SELECT p.*, u.username, u.avatar
            FROM posts p
            JOIN users u ON p.user_id = u.id
            JOIN post_hashtags ph ON p.id = ph.post_id
            JOIN hashtags h ON ph.hashtag_id = h.id
            WHERE h.name = ?
            ORDER BY p.likes_count DESC, p.created_at DESC
            LIMIT 60
        ');
        $stmtTagPosts->execute([strtolower($searchTag)]);
        $tagPosts = $stmtTagPosts->fetchAll();
    ?>
        <h3 style="margin-bottom:1rem;">#<?= sanitize($searchTag) ?> <span style="color:var(--gray);font-weight:400;font-size:0.9rem;">(<?= count($tagPosts) ?> posts)</span></h3>
        <?php if (empty($tagPosts)): ?>
            <div class="empty-state">
                <i class="fas fa-hashtag"></i>
                <h3>No hay posts con este hashtag</h3>
            </div>
        <?php else: ?>
            <div class="explore-grid">
                <?php foreach ($tagPosts as $tp): ?>
                <a href="<?= SITE_URL ?>/feed/post.php?id=<?= $tp['id'] ?>" class="grid-item">
                    <img src="<?= postImageUrl($tp['image']) ?>" alt="">
                    <div class="overlay">
                        <span><i class="fas fa-heart"></i> <?= $tp['likes_count'] ?></span>
                        <span><i class="fas fa-comment"></i> <?= $tp['comments_count'] ?></span>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    <?php
    // ─── Busqueda general ────────────────────────────────
    elseif ($searchQuery):
        // Buscar hashtags
        $stmtSearchTags = $db->prepare('SELECT name, posts_count FROM hashtags WHERE name LIKE ? ORDER BY posts_count DESC LIMIT 10');
        $stmtSearchTags->execute(['%' . $searchQuery . '%']);
        $searchTags = $stmtSearchTags->fetchAll();

        // Buscar usuarios
        $stmtSearchUsers = $db->prepare('SELECT id, username, avatar, full_name, bio FROM users WHERE username LIKE ? OR full_name LIKE ? LIMIT 20');
        $stmtSearchUsers->execute(['%' . $searchQuery . '%', '%' . $searchQuery . '%']);
        $searchUsers = $stmtSearchUsers->fetchAll();
    ?>
        <?php if (!empty($searchTags)): ?>
        <h3 style="margin-bottom:0.8rem;">Hashtags</h3>
        <div style="margin-bottom:1.5rem;">
            <?php foreach ($searchTags as $st): ?>
                <a href="?tag=<?= urlencode($st['name']) ?>" class="tag">#<?= sanitize($st['name']) ?> <small>(<?= $st['posts_count'] ?>)</small></a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($searchUsers)): ?>
        <h3 style="margin-bottom:0.8rem;">Usuarios</h3>
        <div class="card" style="padding:1rem;">
            <?php foreach ($searchUsers as $su): ?>
            <div class="user-list-item">
                <a href="<?= SITE_URL ?>/profile/view.php?user=<?= sanitize($su['username']) ?>">
                    <img src="<?= avatarUrl($su['avatar']) ?>" alt="">
                </a>
                <div class="info">
                    <a href="<?= SITE_URL ?>/profile/view.php?user=<?= sanitize($su['username']) ?>" class="name"><?= sanitize($su['username']) ?></a>
                    <div class="sub"><?= sanitize($su['full_name']) ?></div>
                </div>
                <?php if ($userId && $su['id'] !== $userId): ?>
                    <?php $isFollowingUser = isFollowing($userId, $su['id']); ?>
                    <button class="btn btn-sm follow-btn <?= $isFollowingUser ? 'btn-secondary' : 'btn-primary' ?>"
                            data-user-id="<?= $su['id'] ?>" data-url="<?= SITE_URL ?>/api/follow.php">
                        <?= $isFollowingUser ? 'Siguiendo' : 'Seguir' ?>
                    </button>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if (empty($searchTags) && empty($searchUsers)): ?>
        <div class="empty-state">
            <i class="fas fa-search"></i>
            <h3>Sin resultados</h3>
            <p>No se encontraron resultados para "<?= sanitize($searchQuery) ?>"</p>
        </div>
        <?php endif; ?>

    <?php
    // ─── Vista por defecto: populares + trending ─────────
    else:
        // Posts populares
        $stmtPopular = $db->prepare('
            SELECT p.*, u.username, u.avatar
            FROM posts p
            JOIN users u ON p.user_id = u.id
            ORDER BY p.likes_count DESC, p.created_at DESC
            LIMIT 30
        ');
        $stmtPopular->execute();
        $popularPosts = $stmtPopular->fetchAll();

        // Trending hashtags
        $stmtTrending = $db->prepare('SELECT name, posts_count FROM hashtags ORDER BY posts_count DESC LIMIT 15');
        $stmtTrending->execute();
        $trendingTags = $stmtTrending->fetchAll();

        // Usuarios sugeridos (no seguidos)
        $suggestedUsers = [];
        if ($userId) {
            $stmtSuggested = $db->prepare('
                SELECT u.id, u.username, u.avatar, u.full_name, u.bio,
                       (SELECT COUNT(*) FROM follows WHERE following_id = u.id) AS followers_count
                FROM users u
                WHERE u.id != ?
                  AND u.id NOT IN (SELECT following_id FROM follows WHERE follower_id = ?)
                ORDER BY followers_count DESC
                LIMIT 10
            ');
            $stmtSuggested->execute([$userId, $userId]);
            $suggestedUsers = $stmtSuggested->fetchAll();
        }
    ?>

        <!-- Trending hashtags -->
        <?php if (!empty($trendingTags)): ?>
        <div class="card" style="padding:1rem; margin-bottom:1.5rem;">
            <h3 style="margin-bottom:0.8rem;"><i class="fas fa-fire"></i> Trending</h3>
            <div>
                <?php foreach ($trendingTags as $tt): ?>
                    <a href="?tag=<?= urlencode($tt['name']) ?>" class="tag">#<?= sanitize($tt['name']) ?> <small>(<?= $tt['posts_count'] ?>)</small></a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Suggested users -->
        <?php if (!empty($suggestedUsers)): ?>
        <div class="card" style="padding:1rem; margin-bottom:1.5rem;">
            <h3 style="margin-bottom:0.8rem;"><i class="fas fa-user-plus"></i> Sugeridos</h3>
            <?php foreach ($suggestedUsers as $su): ?>
            <div class="user-list-item">
                <a href="<?= SITE_URL ?>/profile/view.php?user=<?= sanitize($su['username']) ?>">
                    <img src="<?= avatarUrl($su['avatar']) ?>" alt="">
                </a>
                <div class="info">
                    <a href="<?= SITE_URL ?>/profile/view.php?user=<?= sanitize($su['username']) ?>" class="name"><?= sanitize($su['username']) ?></a>
                    <div class="sub"><?= sanitize($su['full_name'] ?: $su['bio'] ?: '') ?></div>
                </div>
                <button class="btn btn-sm btn-primary follow-btn"
                        data-user-id="<?= $su['id'] ?>" data-url="<?= SITE_URL ?>/api/follow.php">
                    Seguir
                </button>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Popular posts grid -->
        <h3 style="margin-bottom:0.8rem;"><i class="fas fa-star"></i> Populares</h3>
        <?php if (empty($popularPosts)): ?>
            <div class="empty-state">
                <i class="fas fa-camera-retro"></i>
                <h3>Aun no hay posts</h3>
                <p>Se el primero en publicar algo.</p>
            </div>
        <?php else: ?>
            <div class="explore-grid">
                <?php foreach ($popularPosts as $pp): ?>
                <a href="<?= SITE_URL ?>/feed/post.php?id=<?= $pp['id'] ?>" class="grid-item">
                    <img src="<?= postImageUrl($pp['image']) ?>" alt="">
                    <div class="overlay">
                        <span><i class="fas fa-heart"></i> <?= $pp['likes_count'] ?></span>
                        <span><i class="fas fa-comment"></i> <?= $pp['comments_count'] ?></span>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
