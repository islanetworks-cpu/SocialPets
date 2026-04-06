<?php
// SocialPets — Funciones auxiliares globales

require_once __DIR__ . '/../config/database.php';

// ─── Autenticacion ───────────────────────────────────────────

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        flashMessage('warning', 'Debes iniciar sesion para acceder a esta pagina.');
        redirect(SITE_URL . '/auth/login.php');
    }
}

function currentUser(): ?array {
    if (!isLoggedIn()) {
        return null;
    }
    static $user = null;
    if ($user === null) {
        $db = getDB();
        $stmt = $db->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
    }
    return $user ?: null;
}

// ─── Navegacion / Redireccion ────────────────────────────────

function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

// ─── Seguridad / Sanitizacion ────────────────────────────────

function sanitize(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function generateToken(int $length = 32): string {
    return bin2hex(random_bytes($length));
}

function generateCsrf(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = generateToken();
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ─── Mensajes flash ──────────────────────────────────────────

function flashMessage(string $type, string $msg): void {
    $_SESSION['flash'][] = ['type' => $type, 'message' => $msg];
}

function getFlash(): array {
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// ─── Formato ─────────────────────────────────────────────────

function timeAgo(string $datetime): string {
    $now = new DateTime();
    $past = new DateTime($datetime);
    $diff = $now->diff($past);

    if ($diff->y > 0) return 'hace ' . $diff->y . ($diff->y === 1 ? ' ano' : ' anos');
    if ($diff->m > 0) return 'hace ' . $diff->m . ($diff->m === 1 ? ' mes' : ' meses');
    if ($diff->d > 0) {
        if ($diff->d >= 7) {
            $weeks = (int)floor($diff->d / 7);
            return 'hace ' . $weeks . ($weeks === 1 ? ' semana' : ' semanas');
        }
        return 'hace ' . $diff->d . ($diff->d === 1 ? ' dia' : ' dias');
    }
    if ($diff->h > 0) return 'hace ' . $diff->h . ($diff->h === 1 ? ' hora' : ' horas');
    if ($diff->i > 0) return 'hace ' . $diff->i . ' min';
    return 'hace un momento';
}

function formatPrice(float $price): string {
    return number_format($price, 2, ',', '.') . ' &euro;';
}

function slugify(string $text): string {
    $text = transliterator_transliterate('Any-Latin; Latin-ASCII', $text);
    $text = preg_replace('/[^a-z0-9]+/i', '-', $text);
    $text = strtolower(trim($text, '-'));
    return $text;
}

// ─── Subida de archivos ──────────────────────────────────────

function uploadImage(array $file, string $folder = 'images'): string|false {
    if ($file['error'] !== UPLOAD_ERR_OK) return false;
    if (!in_array($file['type'], ALLOWED_IMAGE_TYPES)) return false;
    if ($file['size'] > MAX_FILE_SIZE) return false;

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('img_', true) . '.' . $ext;
    $dest = UPLOAD_PATH . $folder . '/' . $filename;

    if (!is_dir(dirname($dest))) {
        mkdir(dirname($dest), 0755, true);
    }

    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return $filename;
    }
    return false;
}

function uploadFile(array $file, string $folder = 'files'): string|false {
    if ($file['error'] !== UPLOAD_ERR_OK) return false;
    if (!in_array($file['type'], ALLOWED_FILE_TYPES)) return false;
    if ($file['size'] > MAX_FILE_SIZE) return false;

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('file_', true) . '.' . $ext;
    $dest = UPLOAD_PATH . $folder . '/' . $filename;

    if (!is_dir(dirname($dest))) {
        mkdir(dirname($dest), 0755, true);
    }

    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return $filename;
    }
    return false;
}

// ─── Contadores sociales ─────────────────────────────────────

function countFollowers(int $userId): int {
    $db = getDB();
    $stmt = $db->prepare('SELECT COUNT(*) FROM follows WHERE following_id = ?');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

function countFollowing(int $userId): int {
    $db = getDB();
    $stmt = $db->prepare('SELECT COUNT(*) FROM follows WHERE follower_id = ?');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

function countPosts(int $userId): int {
    $db = getDB();
    $stmt = $db->prepare('SELECT COUNT(*) FROM posts WHERE user_id = ?');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

function isFollowing(int $userId, int $targetId): bool {
    $db = getDB();
    $stmt = $db->prepare('SELECT 1 FROM follows WHERE follower_id = ? AND following_id = ? LIMIT 1');
    $stmt->execute([$userId, $targetId]);
    return (bool)$stmt->fetchColumn();
}

// ─── Mensajes y notificaciones ───────────────────────────────

function getUnreadMessages(int $userId): int {
    $db = getDB();
    $stmt = $db->prepare('
        SELECT COUNT(*) FROM messages m
        JOIN conversations c ON m.conversation_id = c.id
        WHERE (c.user1_id = ? OR c.user2_id = ?)
          AND m.sender_id != ?
          AND m.is_read = 0
    ');
    $stmt->execute([$userId, $userId, $userId]);
    return (int)$stmt->fetchColumn();
}

function getUnreadNotifications(int $userId): int {
    $db = getDB();
    $stmt = $db->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

// ─── Avatares ────────────────────────────────────────────────

function avatarUrl(string $avatar): string {
    if (empty($avatar) || $avatar === 'default.png') {
        return UPLOAD_URL . 'avatars/default.png';
    }
    return UPLOAD_URL . 'avatars/' . $avatar;
}

function petPhotoUrl(string $photo): string {
    if (empty($photo) || $photo === 'default_pet.png') {
        return UPLOAD_URL . 'posts/default_pet.png';
    }
    return UPLOAD_URL . 'posts/' . $photo;
}

function postImageUrl(string $image): string {
    return UPLOAD_URL . 'posts/' . $image;
}

function storyImageUrl(string $image): string {
    return UPLOAD_URL . 'stories/' . $image;
}

// ─── Crear notificacion ─────────────────────────────────────

function createNotification(int $userId, int $fromUserId, string $type, int $referenceId = null, string $content = ''): void {
    if ($userId === $fromUserId) return; // no auto-notificar
    $db = getDB();
    $stmt = $db->prepare('INSERT INTO notifications (user_id, from_user_id, type, reference_id, content) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$userId, $fromUserId, $type, $referenceId, $content]);
}

// ─── Hashtags ────────────────────────────────────────────────

function extractHashtags(string $text): array {
    preg_match_all('/#([a-zA-Z0-9_\x{00C0}-\x{024F}]+)/u', $text, $matches);
    return array_unique(array_map('strtolower', $matches[1]));
}

function savePostHashtags(int $postId, array $tags): void {
    $db = getDB();
    foreach ($tags as $tag) {
        $stmt = $db->prepare('INSERT INTO hashtags (name, posts_count) VALUES (?, 1) ON DUPLICATE KEY UPDATE posts_count = posts_count + 1');
        $stmt->execute([$tag]);
        $hashtagId = $db->lastInsertId();
        if (!$hashtagId) {
            $stmt2 = $db->prepare('SELECT id FROM hashtags WHERE name = ?');
            $stmt2->execute([$tag]);
            $hashtagId = $stmt2->fetchColumn();
        }
        $stmt3 = $db->prepare('INSERT IGNORE INTO post_hashtags (post_id, hashtag_id) VALUES (?, ?)');
        $stmt3->execute([$postId, $hashtagId]);
    }
}

function removePostHashtags(int $postId): void {
    $db = getDB();
    // Decrement counts
    $stmt = $db->prepare('
        UPDATE hashtags h
        JOIN post_hashtags ph ON h.id = ph.hashtag_id
        SET h.posts_count = GREATEST(h.posts_count - 1, 0)
        WHERE ph.post_id = ?
    ');
    $stmt->execute([$postId]);
    $stmt2 = $db->prepare('DELETE FROM post_hashtags WHERE post_id = ?');
    $stmt2->execute([$postId]);
}
