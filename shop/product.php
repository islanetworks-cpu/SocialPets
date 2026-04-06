<?php
require_once __DIR__ . '/../includes/header.php';

$db = getDB();
$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($productId <= 0) {
    flashMessage('warning', 'Producto no encontrado.');
    redirect(SITE_URL . '/shop/');
}

// Obtener producto
$stmt = $db->prepare('
    SELECT p.*, pc.name AS category_name, pc.slug AS category_slug,
           u.id AS seller_id, u.username AS seller_name, u.avatar AS seller_avatar
    FROM products p
    LEFT JOIN product_categories pc ON p.category_id = pc.id
    LEFT JOIN users u ON u.id = p.seller_id
    WHERE p.id = ? AND p.is_active = 1
');
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    flashMessage('warning', 'Producto no encontrado.');
    redirect(SITE_URL . '/shop/');
}

$pageTitle = $product['name'];

// Imagenes extra
$extraImages = $product['images'] ? json_decode($product['images'], true) : [];
$allImages = [];
if ($product['image']) $allImages[] = $product['image'];
if (is_array($extraImages)) $allImages = array_merge($allImages, $extraImages);

// Reviews
$stmt = $db->prepare('
    SELECT pr.*, u.username, u.avatar
    FROM product_reviews pr
    JOIN users u ON u.id = pr.user_id
    WHERE pr.product_id = ?
    ORDER BY pr.created_at DESC
');
$stmt->execute([$productId]);
$reviews = $stmt->fetchAll();

// Verificar si usuario ya ha dejado review
$hasReviewed = false;
if ($currentUser) {
    $stmt = $db->prepare('SELECT 1 FROM product_reviews WHERE product_id = ? AND user_id = ?');
    $stmt->execute([$productId, $currentUser['id']]);
    $hasReviewed = (bool)$stmt->fetchColumn();
}

// Procesar nueva review
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review']) && $currentUser) {
    if (verifyCsrf($_POST['csrf_token'] ?? '')) {
        $rating = max(1, min(5, (int)$_POST['rating']));
        $comment = trim($_POST['comment'] ?? '');

        if (!$hasReviewed) {
            $stmt = $db->prepare('INSERT INTO product_reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)');
            $stmt->execute([$productId, $currentUser['id'], $rating, $comment]);

            // Actualizar medias
            $stmt = $db->prepare('UPDATE products SET rating_avg = (SELECT AVG(rating) FROM product_reviews WHERE product_id = ?), rating_count = (SELECT COUNT(*) FROM product_reviews WHERE product_id = ?) WHERE id = ?');
            $stmt->execute([$productId, $productId, $productId]);

            flashMessage('success', 'Resena publicada correctamente.');
            redirect(SITE_URL . '/shop/product.php?id=' . $productId);
        }
    }
}

// Productos relacionados
$stmt = $db->prepare('
    SELECT p.*, u.username AS seller_name
    FROM products p
    LEFT JOIN users u ON u.id = p.seller_id
    WHERE p.id != ? AND p.is_active = 1
      AND (p.category_id = ? OR p.species_target = ?)
    ORDER BY p.sales_count DESC
    LIMIT 4
');
$stmt->execute([$productId, $product['category_id'], $product['species_target']]);
$related = $stmt->fetchAll();

$effectivePrice = $product['sale_price'] ?: $product['price'];
?>

<div class="container">
    <!-- Breadcrumb -->
    <nav class="breadcrumb">
        <a href="<?= SITE_URL ?>/shop/">Tienda</a>
        <?php if ($product['category_name']): ?>
            <span>/</span>
            <a href="<?= SITE_URL ?>/shop/?category=<?= sanitize($product['category_slug']) ?>">
                <?= sanitize($product['category_name']) ?>
            </a>
        <?php endif; ?>
        <span>/</span>
        <span><?= sanitize($product['name']) ?></span>
    </nav>

    <div class="product-detail">
        <!-- Galeria -->
        <div class="product-gallery">
            <div class="gallery-main">
                <img src="<?= !empty($allImages) ? UPLOAD_URL . 'products/' . sanitize($allImages[0]) : SITE_URL . '/img/default-product.png' ?>"
                     alt="<?= sanitize($product['name']) ?>" id="mainImage">
            </div>
            <?php if (count($allImages) > 1): ?>
            <div class="gallery-thumbs">
                <?php foreach ($allImages as $i => $img): ?>
                <img src="<?= UPLOAD_URL . 'products/' . sanitize($img) ?>"
                     alt="" class="gallery-thumb <?= $i === 0 ? 'active' : '' ?>"
                     onclick="document.getElementById('mainImage').src=this.src; document.querySelectorAll('.gallery-thumb').forEach(t=>t.classList.remove('active')); this.classList.add('active');">
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Info producto -->
        <div class="product-info-detail">
            <h1><?= sanitize($product['name']) ?></h1>

            <?php if ($product['species_target'] && $product['species_target'] !== 'todos'): ?>
                <span class="badge badge-species"><i class="fas fa-paw"></i> <?= ucfirst(sanitize($product['species_target'])) ?></span>
            <?php endif; ?>

            <div class="product-rating-detail">
                <?php for ($i = 1; $i <= 5; $i++): ?>
                    <i class="fas fa-star" style="color: <?= $i <= round($product['rating_avg']) ? '#f5a623' : '#ddd' ?>"></i>
                <?php endfor; ?>
                <span><?= number_format($product['rating_avg'], 1) ?> (<?= $product['rating_count'] ?> resena<?= $product['rating_count'] !== 1 ? 's' : '' ?>)</span>
            </div>

            <div class="product-price-detail">
                <?php if ($product['sale_price']): ?>
                    <span class="price-old"><?= formatPrice($product['price']) ?></span>
                    <span class="price-current price-large"><?= formatPrice($product['sale_price']) ?></span>
                    <?php $discount = round(100 - ($product['sale_price'] / $product['price'] * 100)); ?>
                    <span class="badge badge-sale">-<?= $discount ?>%</span>
                <?php else: ?>
                    <span class="price-current price-large"><?= formatPrice($product['price']) ?></span>
                <?php endif; ?>
            </div>

            <div class="product-stock">
                <?php if ($product['stock'] > 0): ?>
                    <span class="stock-available"><i class="fas fa-check-circle"></i> En stock (<?= $product['stock'] ?> disponibles)</span>
                <?php else: ?>
                    <span class="stock-unavailable"><i class="fas fa-times-circle"></i> Agotado</span>
                <?php endif; ?>
            </div>

            <div class="product-description">
                <h3>Descripcion</h3>
                <p><?= nl2br(sanitize($product['description'] ?? '')) ?></p>
            </div>

            <?php if ($product['stock'] > 0 && $currentUser): ?>
            <div class="product-actions">
                <div class="quantity-selector">
                    <button type="button" onclick="changeQty(-1)">-</button>
                    <input type="number" id="qty" value="1" min="1" max="<?= $product['stock'] ?>">
                    <button type="button" onclick="changeQty(1)">+</button>
                </div>
                <button class="btn btn-primary btn-lg" id="addToCartBtn" data-product="<?= $product['id'] ?>">
                    <i class="fas fa-cart-plus"></i> Anadir al carrito
                </button>
            </div>
            <?php elseif (!$currentUser): ?>
            <p class="text-muted">Inicia sesion para comprar.</p>
            <?php endif; ?>

            <!-- Vendedor -->
            <div class="product-seller-info">
                <h4>Vendedor</h4>
                <a href="<?= SITE_URL ?>/profile.php?id=<?= $product['seller_id'] ?>" class="seller-link">
                    <img src="<?= $product['seller_avatar'] ? UPLOAD_URL . 'avatars/' . sanitize($product['seller_avatar']) : SITE_URL . '/img/default-avatar.png' ?>"
                         alt="" class="avatar-small">
                    <span><?= sanitize($product['seller_name']) ?></span>
                </a>
            </div>
        </div>
    </div>

    <!-- Reviews -->
    <section class="product-reviews-section">
        <h3><i class="fas fa-star"></i> Resenas (<?= count($reviews) ?>)</h3>

        <?php if ($currentUser && !$hasReviewed && $currentUser['id'] != $product['seller_id']): ?>
        <form method="POST" class="review-form">
            <input type="hidden" name="csrf_token" value="<?= generateCsrf() ?>">
            <div class="review-stars-input">
                <label>Tu valoracion:</label>
                <div class="star-rating-input" id="starRating">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="fas fa-star" data-star="<?= $i ?>" style="cursor:pointer; color: #ddd; font-size: 1.5rem;"></i>
                    <?php endfor; ?>
                </div>
                <input type="hidden" name="rating" id="ratingInput" value="5">
            </div>
            <textarea name="comment" placeholder="Escribe tu resena..." rows="3"></textarea>
            <button type="submit" name="submit_review" class="btn btn-primary">Publicar resena</button>
        </form>
        <?php endif; ?>

        <?php if (empty($reviews)): ?>
            <p class="text-muted">Aun no hay resenas para este producto.</p>
        <?php endif; ?>

        <div class="reviews-list">
            <?php foreach ($reviews as $review): ?>
            <div class="review-card">
                <div class="review-header">
                    <img src="<?= $review['avatar'] ? UPLOAD_URL . 'avatars/' . sanitize($review['avatar']) : SITE_URL . '/img/default-avatar.png' ?>"
                         alt="" class="avatar-small">
                    <div>
                        <strong><?= sanitize($review['username']) ?></strong>
                        <div class="review-stars">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star" style="color: <?= $i <= $review['rating'] ? '#f5a623' : '#ddd' ?>"></i>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <span class="review-date"><?= timeAgo($review['created_at']) ?></span>
                </div>
                <?php if ($review['comment']): ?>
                    <p class="review-comment"><?= nl2br(sanitize($review['comment'])) ?></p>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Productos relacionados -->
    <?php if (!empty($related)): ?>
    <section class="related-products">
        <h3><i class="fas fa-th"></i> Productos relacionados</h3>
        <div class="products-grid">
            <?php foreach ($related as $prod): ?>
            <a href="<?= SITE_URL ?>/shop/product.php?id=<?= $prod['id'] ?>" class="product-card">
                <div class="product-image">
                    <img src="<?= $prod['image'] ? UPLOAD_URL . 'products/' . sanitize($prod['image']) : SITE_URL . '/img/default-product.png' ?>"
                         alt="<?= sanitize($prod['name']) ?>">
                </div>
                <div class="product-info">
                    <h4><?= sanitize($prod['name']) ?></h4>
                    <div class="product-price">
                        <?php if ($prod['sale_price']): ?>
                            <span class="price-old"><?= formatPrice($prod['price']) ?></span>
                            <span class="price-current"><?= formatPrice($prod['sale_price']) ?></span>
                        <?php else: ?>
                            <span class="price-current"><?= formatPrice($prod['price']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</div>

<script>
// Selector de cantidad
function changeQty(delta) {
    const input = document.getElementById('qty');
    let val = parseInt(input.value) + delta;
    val = Math.max(1, Math.min(<?= $product['stock'] ?>, val));
    input.value = val;
}

// Anadir al carrito
document.getElementById('addToCartBtn')?.addEventListener('click', function() {
    const qty = document.getElementById('qty').value;
    const formData = new FormData();
    formData.append('action', 'add');
    formData.append('product_id', this.dataset.product);
    formData.append('quantity', qty);
    formData.append('csrf_token', '<?= generateCsrf() ?>');

    fetch('<?= SITE_URL ?>/api/cart.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                alert('Producto anadido al carrito');
            } else {
                alert(data.error || 'Error');
            }
        });
});

// Estrellas interactivas para review
document.querySelectorAll('#starRating .fa-star').forEach(function(star) {
    star.addEventListener('click', function() {
        const val = this.dataset.star;
        document.getElementById('ratingInput').value = val;
        document.querySelectorAll('#starRating .fa-star').forEach(function(s) {
            s.style.color = s.dataset.star <= val ? '#f5a623' : '#ddd';
        });
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
