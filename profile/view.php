<?php
// SocialPets — Perfil de usuario
require_once __DIR__ . '/../includes/functions.php';

$db = getDB();
$username = trim($_GET['user'] ?? '');

if (empty($username)) {
    flashMessage('danger', 'Usuario no encontrado.');
    redirect(SITE_URL . '/');
}

// Obtener usuario del perfil
$stmtUser = $db->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
$stmtUser->execute([$username]);
$profileUser = $stmtUser->fetch();

if (!$profileUser) {
    flashMessage('danger', 'Usuario no encontrado.');
    redirect(SITE_URL . '/');
}

$me = currentUser();
$myId = $me ? $me['id'] : 0;
$isOwnProfile = $myId === $profileUser['id'];
$profileId = $profileUser['id'];

// Stats
$postsCount = countPosts($profileId);
$followersCount = countFollowers($profileId);
$followingCount = countFollowing($profileId);
$amFollowing = $myId ? isFollowing($myId, $profileId) : false;

// Tab
$tab = $_GET['tab'] ?? 'posts';

// Obtener posts del usuario
$stmtPosts = $db->prepare('
    SELECT p.*, pet.name AS pet_name
    FROM posts p
    LEFT JOIN pets pet ON p.pet_id = pet.id
    WHERE p.user_id = ?
    ORDER BY p.created_at DESC
');
$stmtPosts->execute([$profileId]);
$userPosts = $stmtPosts->fetchAll();

// Mascotas del usuario
$stmtPets = $db->prepare('SELECT * FROM pets WHERE user_id = ? ORDER BY name');
$stmtPets->execute([$profileId]);
$userPets = $stmtPets->fetchAll();

// Posts guardados (solo perfil propio)
$savedPosts = [];
if ($isOwnProfile && $tab === 'saved') {
    $stmtSaved = $db->prepare('
        SELECT p.*, u.username, u.avatar
        FROM post_saves ps
        JOIN posts p ON ps.post_id = p.id
        JOIN users u ON p.user_id = u.id
        WHERE ps.user_id = ?
        ORDER BY ps.created_at DESC
    ');
    $stmtSaved->execute([$myId]);
    $savedPosts = $stmtSaved->fetchAll();
}

$pageTitle = $profileUser['full_name'] ?: $profileUser['username'];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="main-content">
    <!-- Profile header -->
    <div class="profile-header">
        <div class="profile-cover" <?php if ($profileUser['cover_photo']): ?>style="background-image:url('<?= UPLOAD_URL ?>avatars/<?= sanitize($profileUser['cover_photo']) ?>');"<?php endif; ?>></div>

        <div class="profile-info">
            <div class="profile-top">
                <img src="<?= avatarUrl($profileUser['avatar']) ?>" alt="" class="profile-avatar">
                <div class="profile-details">
                    <h1>
                        <?= sanitize($profileUser['full_name'] ?: $profileUser['username']) ?>
                        <?php if ($profileUser['is_verified']): ?>
                            <i class="fas fa-check-circle" style="color:var(--primary);font-size:1rem;"></i>
                        <?php endif; ?>
                    </h1>
                    <div class="username">@<?= sanitize($profileUser['username']) ?></div>
                    <?php if ($profileUser['bio']): ?>
                        <div class="bio"><?= nl2br(sanitize($profileUser['bio'])) ?></div>
                    <?php endif; ?>
                    <div class="meta">
                        <?php if ($profileUser['location']): ?>
                            <span><i class="fas fa-map-marker-alt"></i> <?= sanitize($profileUser['location']) ?></span>
                        <?php endif; ?>
                        <?php if ($profileUser['website']): ?>
                            <span><i class="fas fa-link"></i> <a href="<?= sanitize($profileUser['website']) ?>" target="_blank" rel="nofollow"><?= sanitize(parse_url($profileUser['website'], PHP_URL_HOST) ?: $profileUser['website']) ?></a></span>
                        <?php endif; ?>
                        <span><i class="fas fa-calendar"></i> Se unio <?= timeAgo($profileUser['created_at']) ?></span>
                    </div>

                    <div class="profile-actions">
                        <?php if ($isOwnProfile): ?>
                            <a href="<?= SITE_URL ?>/profile/edit.php" class="btn btn-outline btn-sm">
                                <i class="fas fa-edit"></i> Editar perfil
                            </a>
                        <?php elseif ($myId): ?>
                            <button class="btn btn-sm follow-btn <?= $amFollowing ? 'btn-secondary' : 'btn-primary' ?>"
                                    data-user-id="<?= $profileId ?>" data-url="<?= SITE_URL ?>/api/follow.php">
                                <?= $amFollowing ? 'Siguiendo' : 'Seguir' ?>
                            </button>
                            <a href="<?= SITE_URL ?>/messages/?to=<?= $profileId ?>" class="btn btn-outline btn-sm">
                                <i class="fas fa-envelope"></i> Mensaje
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats -->
        <div class="profile-stats">
            <div class="stat">
                <div class="stat-number"><?= $postsCount ?></div>
                <div class="stat-label">Posts</div>
            </div>
            <div class="stat">
                <div class="stat-number"><?= $followersCount ?></div>
                <div class="stat-label">Seguidores</div>
            </div>
            <div class="stat">
                <div class="stat-number"><?= $followingCount ?></div>
                <div class="stat-label">Siguiendo</div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="profile-tabs">
            <a href="?user=<?= sanitize($username) ?>&tab=posts" class="<?= $tab === 'posts' ? 'active' : '' ?>">
                <i class="fas fa-th"></i> Posts
            </a>
            <a href="?user=<?= sanitize($username) ?>&tab=pets" class="<?= $tab === 'pets' ? 'active' : '' ?>">
                <i class="fas fa-paw"></i> Mascotas
            </a>
            <?php if ($isOwnProfile): ?>
            <a href="?user=<?= sanitize($username) ?>&tab=saved" class="<?= $tab === 'saved' ? 'active' : '' ?>">
                <i class="fas fa-bookmark"></i> Guardados
            </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tab content -->
    <?php if ($tab === 'posts'): ?>
        <?php if (empty($userPosts)): ?>
            <div class="empty-state">
                <i class="fas fa-camera"></i>
                <h3>Sin publicaciones</h3>
                <p><?= $isOwnProfile ? 'Comparte tu primera foto.' : 'Este usuario aun no ha publicado nada.' ?></p>
                <?php if ($isOwnProfile): ?>
                    <a href="<?= SITE_URL ?>/feed/create.php" class="btn btn-primary" style="margin-top:0.8rem;">Publicar</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="profile-posts-grid">
                <?php foreach ($userPosts as $p): ?>
                <a href="<?= SITE_URL ?>/feed/post.php?id=<?= $p['id'] ?>" class="grid-item">
                    <img src="<?= postImageUrl($p['image']) ?>" alt="">
                </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    <?php elseif ($tab === 'pets'): ?>
        <?php if (empty($userPets)): ?>
            <div class="empty-state">
                <i class="fas fa-paw"></i>
                <h3>Sin mascotas</h3>
                <p><?= $isOwnProfile ? 'Anade tu primera mascota desde tu perfil.' : 'Este usuario no ha anadido mascotas.' ?></p>
                <?php if ($isOwnProfile): ?>
                    <a href="<?= SITE_URL ?>/profile/edit.php#pets" class="btn btn-primary" style="margin-top:0.8rem;">Anadir mascota</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="pets-grid">
                <?php foreach ($userPets as $pet): ?>
                <div class="pet-card">
                    <img src="<?= petPhotoUrl($pet['photo']) ?>" alt="<?= sanitize($pet['name']) ?>">
                    <h4><?= sanitize($pet['name']) ?></h4>
                    <div class="species">
                        <?= sanitize($pet['species']) ?>
                        <?php if ($pet['breed']): ?> &middot; <?= sanitize($pet['breed']) ?><?php endif; ?>
                    </div>
                    <?php if ($pet['age_years'] || $pet['age_months']): ?>
                        <div style="font-size:0.8rem; color:var(--gray);">
                            <?= $pet['age_years'] ? $pet['age_years'] . ' anos' : '' ?>
                            <?= $pet['age_months'] ? $pet['age_months'] . ' meses' : '' ?>
                            <?php if ($pet['weight_kg']): ?> &middot; <?= $pet['weight_kg'] ?> kg<?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($pet['bio']): ?>
                        <p style="font-size:0.8rem; color:var(--gray); padding:0 0.8rem; margin-top:0.3rem;"><?= sanitize($pet['bio']) ?></p>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    <?php elseif ($tab === 'saved' && $isOwnProfile): ?>
        <?php if (empty($savedPosts)): ?>
            <div class="empty-state">
                <i class="fas fa-bookmark"></i>
                <h3>Sin guardados</h3>
                <p>Los posts que guardes apareceran aqui.</p>
            </div>
        <?php else: ?>
            <div class="profile-posts-grid">
                <?php foreach ($savedPosts as $sp): ?>
                <a href="<?= SITE_URL ?>/feed/post.php?id=<?= $sp['id'] ?>" class="grid-item">
                    <img src="<?= postImageUrl($sp['image']) ?>" alt="">
                </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
