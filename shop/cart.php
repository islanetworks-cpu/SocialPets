<?php
$pageTitle = 'Carrito de compras';
require_once __DIR__ . '/../includes/header.php';
requireLogin();

$db = getDB();
$userId = $currentUser['id'];

// Obtener items del carrito
$stmt = $db->prepare('
    SELECT ci.*, p.name, p.price, p.sale_price, p.image, p.stock, p.is_active,
           u.username AS seller_name
    FROM cart_items ci
    JOIN products p ON p.id = ci.product_id
    LEFT JOIN users u ON u.id = p.seller_id
    WHERE ci.user_id = ?
    ORDER BY ci.created_at DESC
');
$stmt->execute([$userId]);
$items = $stmt->fetchAll();

$total = 0;
foreach ($items as $item) {
    $price = $item['sale_price'] ?: $item['price'];
    $total += $price * $item['quantity'];
}
?>

<div class="container">
    <h2><i class="fas fa-shopping-cart"></i> Carrito de compras</h2>

    <?php if (empty($items)): ?>
    <div class="empty-state" style="padding: 3rem; text-align: center;">
        <i class="fas fa-shopping-cart" style="font-size: 4rem; color: #ccc;"></i>
        <h3>Tu carrito esta vacio</h3>
        <p>Explora nuestra tienda y encuentra algo para tu mascota.</p>
        <a href="<?= SITE_URL ?>/shop/" class="btn btn-primary">Ir a la tienda</a>
    </div>
    <?php else: ?>
    <div class="cart-table">
        <table>
            <thead>
                <tr>
                    <th>Producto</th>
                    <th>Precio</th>
                    <th>Cantidad</th>
                    <th>Subtotal</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item):
                    $price = $item['sale_price'] ?: $item['price'];
                    $subtotal = $price * $item['quantity'];
                ?>
                <tr data-item="<?= $item['id'] ?>" data-product="<?= $item['product_id'] ?>">
                    <td class="cart-product">
                        <img src="<?= $item['image'] ? UPLOAD_URL . 'products/' . sanitize($item['image']) : SITE_URL . '/img/default-product.png' ?>"
                             alt="" class="cart-product-img">
                        <div>
                            <a href="<?= SITE_URL ?>/shop/product.php?id=<?= $item['product_id'] ?>">
                                <?= sanitize($item['name']) ?>
                            </a>
                            <small class="text-muted">por <?= sanitize($item['seller_name']) ?></small>
                            <?php if (!$item['is_active']): ?>
                                <span class="badge badge-warning">No disponible</span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <?php if ($item['sale_price']): ?>
                            <span class="price-old"><?= formatPrice($item['price']) ?></span><br>
                            <span class="price-current"><?= formatPrice($item['sale_price']) ?></span>
                        <?php else: ?>
                            <?= formatPrice($item['price']) ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="quantity-selector quantity-selector-sm">
                            <button type="button" onclick="updateCartQty(<?= $item['product_id'] ?>, -1, this)">-</button>
                            <input type="number" value="<?= $item['quantity'] ?>" min="1" max="<?= $item['stock'] ?>"
                                   class="cart-qty-input" data-product="<?= $item['product_id'] ?>"
                                   onchange="updateCartQtyDirect(<?= $item['product_id'] ?>, this.value, this)">
                            <button type="button" onclick="updateCartQty(<?= $item['product_id'] ?>, 1, this)">+</button>
                        </div>
                    </td>
                    <td class="cart-subtotal" data-price="<?= $price ?>"><?= formatPrice($subtotal) ?></td>
                    <td>
                        <button class="btn btn-danger btn-sm" onclick="removeCartItem(<?= $item['product_id'] ?>, this)">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="cart-summary">
        <div class="cart-total">
            <strong>Total: <span id="cartTotal"><?= formatPrice($total) ?></span></strong>
        </div>
        <div class="cart-actions">
            <a href="<?= SITE_URL ?>/shop/" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Seguir comprando
            </a>
            <a href="<?= SITE_URL ?>/shop/checkout.php" class="btn btn-primary btn-lg">
                <i class="fas fa-credit-card"></i> Realizar pedido
            </a>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
const csrf = '<?= generateCsrf() ?>';

function updateCartQty(productId, delta, btn) {
    const row = btn.closest('tr');
    const input = row.querySelector('.cart-qty-input');
    let newQty = parseInt(input.value) + delta;
    if (newQty < 1) newQty = 1;
    input.value = newQty;
    updateCartQtyDirect(productId, newQty, btn);
}

function updateCartQtyDirect(productId, quantity, el) {
    const formData = new FormData();
    formData.append('action', 'update');
    formData.append('product_id', productId);
    formData.append('quantity', quantity);
    formData.append('csrf_token', csrf);

    fetch('<?= SITE_URL ?>/api/cart.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) location.reload();
        });
}

function removeCartItem(productId, btn) {
    if (!confirm('Eliminar este producto del carrito?')) return;
    const formData = new FormData();
    formData.append('action', 'remove');
    formData.append('product_id', productId);
    formData.append('csrf_token', csrf);

    fetch('<?= SITE_URL ?>/api/cart.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) location.reload();
        });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
