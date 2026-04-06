<?php
// SocialPets — Vista de post individual
require_once __DIR__ . '/../includes/functions.php';

$db = getDB();
$postId = (int)($_GET['id'] ?? 0);

if (!$postId) {
    flashMessage('danger', 'Post no encontrado.');
    redirect(SITE_URL . '/');
}

// Obtener post
$stmt = $db->prepare('
    SELECT p.*, u.username, u.avatar, u.full_name, u.is_verified,
           pet.name AS pet_name
    FROM posts p
    JOIN users u ON p.user_id = u.id
    LEFT JOIN pets pet ON p.pet_id = pet.id
    WHERE p.id = ?
');
$stmt->execute([$postId]);
$post = $stmt->fetch();

if (!$post) {
    flashMessage('danger', 'Post no encontrado.');
    redirect(SITE_URL . '/');
}

$user = currentUser();
$userId = $user ? $user['id'] : 0;
$isOwner = $userId === $post['user_id'];

// Check liked/saved
$userLiked = false;
$userSaved = false;
if ($userId) {
    $stmtLike = $db->prepare('SELECT 1 FROM post_likes WHERE post_id = ? AND user_id = ?');
    $stmtLike->execute([$postId, $userId]);
    $userLiked = (bool)$stmtLike->fetchColumn();

    $stmtSave = $db->prepare('SELECT 1 FROM post_saves WHERE post_id = ? AND user_id = ?');
    $stmtSave->execute([$postId, $userId]);
    $userSaved = (bool)$stmtSave->fetchColumn();
}

// Delete post
if (isset($_GET['delete']) && $isOwner) {
    if (verifyCsrf($_GET['token'] ?? '')) {
        // Remove hashtags
        removePostHashtags($postId);
        // Delete post (cascades likes, comments, saves)
        $stmtDel = $db->prepare('DELETE FROM posts WHERE id = ? AND user_id = ?');
        $stmtDel->execute([$postId, $userId]);
        // Delete image file
        if ($post['image'] && file_exists(UPLOAD_PATH . 'posts/' . $post['image'])) {
            unlink(UPLOAD_PATH . 'posts/' . $post['image']);
        }
        flashMessage('success', 'Post eliminado.');
        redirect(SITE_URL . '/');
    }
}

// Obtener comentarios
$stmtComments = $db->prepare('
    SELECT c.*, u.username, u.avatar
    FROM post_comments c
    JOIN users u ON c.user_id = u.id
    WHERE c.post_id = ?
    ORDER BY c.created_at ASC
');
$stmtComments->execute([$postId]);
$comments = $stmtComments->fetchAll();

// Obtener hashtags del post
$stmtTags = $db->prepare('
    SELECT h.name FROM hashtags h
    JOIN post_hashtags ph ON h.id = ph.hashtag_id
    WHERE ph.post_id = ?
');
$stmtTags->execute([$postId]);
$hashtags = $stmtTags->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Post de ' . $post['username'];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-narrow">
    <div class="card">
        <!-- Header -->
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
            <?php if ($isOwner): ?>
                <button class="btn-icon delete-post-btn" data-url="<?= SITE_URL ?>/feed/post.php?id=<?= $postId ?>&delete=1&token=<?= generateCsrf() ?>" title="Eliminar post">
                    <i class="fas fa-trash-alt"></i>
                </button>
            <?php endif; ?>
        </div>

        <!-- Image -->
        <?php if ($post['image']): ?>
        <img src="<?= postImageUrl($post['image']) ?>" alt="" class="card-image">
        <?php endif; ?>

        <!-- Actions -->
        <?php if ($userId): ?>
        <div class="card-actions">
            <button class="btn-icon like-btn <?= $userLiked ? 'active' : '' ?>"
                    data-post-id="<?= $post['id'] ?>"
                    data-url="<?= SITE_URL ?>/api/like.php">
                <i class="<?= $userLiked ? 'fas' : 'far' ?> fa-heart"></i>
            </button>
            <a href="#comments" class="btn-icon"><i class="far fa-comment"></i></a>
            <button class="btn-icon share-btn" data-url="<?= SITE_URL ?>/feed/post.php?id=<?= $post['id'] ?>">
                <i class="far fa-paper-plane"></i>
            </button>
            <span class="right">
                <button class="btn-icon save-btn" data-post-id="<?= $post['id'] ?>" data-url="<?= SITE_URL ?>/api/save.php">
                    <i class="<?= $userSaved ? 'fas' : 'far' ?> fa-bookmark"></i>
                </button>
            </span>
        </div>
        <?php endif; ?>

        <!-- Body -->
        <div class="card-body">
            <div class="likes-count likes-count-<?= $post['id'] ?>"><?= $post['likes_count'] ?> Me gusta</div>
            <?php if ($post['caption']): ?>
            <div class="caption">
                <a href="<?= SITE_URL ?>/profile/view.php?user=<?= sanitize($post['username']) ?>" class="username"><?= sanitize($post['username']) ?></a>
                <?= nl2br(sanitize($post['caption'])) ?>
            </div>
            <?php endif; ?>

            <?php if (!empty($hashtags)): ?>
            <div style="margin-top:0.5rem;">
                <?php foreach ($hashtags as $tag): ?>
                    <a href="<?= SITE_URL ?>/feed/explore.php?tag=<?= urlencode($tag) ?>" class="tag">#<?= sanitize($tag) ?></a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="timestamp"><?= timeAgo($post['created_at']) ?></div>
        </div>

        <!-- Comments -->
        <div id="comments" style="padding:0 1rem 0.5rem;">
            <div class="comments-list-<?= $post['id'] ?>">
                <?php foreach ($comments as $c): ?>
                <div class="comment">
                    <a href="<?= SITE_URL ?>/profile/view.php?user=<?= sanitize($c['username']) ?>">
                        <img src="<?= avatarUrl($c['avatar']) ?>" alt="" class="avatar">
                    </a>
                    <div class="comment-body">
                        <span>
                            <a href="<?= SITE_URL ?>/profile/view.php?user=<?= sanitize($c['username']) ?>" class="username"><?= sanitize($c['username']) ?></a>
                            <span class="text"><?= nl2br(sanitize($c['content'])) ?></span>
                        </span>
                        <div class="time"><?= timeAgo($c['created_at']) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Comment form -->
        <?php if ($userId): ?>
        <form class="comment-form" data-post-id="<?= $post['id'] ?>" action="<?= SITE_URL ?>/api/comment.php">
            <input type="text" name="content" placeholder="Escribe un comentario..." autocomplete="off">
            <button type="submit">Publicar</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
