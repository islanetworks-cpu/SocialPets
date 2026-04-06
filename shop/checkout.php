<?php
$pageTitle = 'Realizar pedido';
require_once __DIR__ . '/../includes/header.php';
requireLogin();

$db = getDB();
$userId = $currentUser['id'];

// Obtener items del carrito
$stmt = $db->prepare('
    SELECT ci.*, p.name, p.price, p.sale_price, p.image, p.stock, p.is_active
    FROM cart_items ci
    JOIN products p ON p.id = ci.product_id
    WHERE ci.user_id = ? AND p.is_active = 1
    ORDER BY ci.created_at DESC
');
$stmt->execute([$userId]);
$items = $stmt->fetchAll();

if (empty($items)) {
    flashMessage('warning', 'Tu carrito esta vacio.');
    redirect(SITE_URL . '/shop/cart.php');
}

$total = 0;
foreach ($items as $item) {
    $price = $item['sale_price'] ?: $item['price'];
    $total += $price * $item['quantity'];
}

// Procesar pedido
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token CSRF invalido.';
    }

    $shippingName = trim($_POST['shipping_name'] ?? '');
    $shippingAddress = trim($_POST['shipping_address'] ?? '');
    $shippingPhone = trim($_POST['shipping_phone'] ?? '');
    $paymentMethod = $_POST['payment_method'] ?? '';
    $notes = trim($_POST['notes'] ?? '');

    if (!$shippingName) $errors[] = 'El nombre es obligatorio.';
    if (!$shippingAddress) $errors[] = 'La direccion es obligatoria.';
    if (!$shippingPhone) $errors[] = 'El telefono es obligatorio.';
    if (!in_array($paymentMethod, ['tarjeta', 'transferencia', 'contrareembolso'])) {
        $errors[] = 'Selecciona un metodo de pago valido.';
    }

    // Verificar stock
    foreach ($items as $item) {
        if ($item['quantity'] > $item['stock']) {
            $errors[] = 'No hay suficiente stock de "' . $item['name'] . '".';
        }
    }

    if (empty($errors)) {
        try {
            $db->beginTransaction();

            // Crear orden
            $stmt = $db->prepare('
                INSERT INTO orders (user_id, total, status, shipping_name, shipping_address, shipping_phone, payment_method, notes)
                VALUES (?, ?, "pending", ?, ?, ?, ?, ?)
            ');
            $stmt->execute([$userId, $total, $shippingName, $shippingAddress, $shippingPhone, $paymentMethod, $notes]);
            $orderId = (int)$db->lastInsertId();

            // Crear items de la orden y actualizar stock/ventas
            foreach ($items as $item) {
                $price = $item['sale_price'] ?: $item['price'];
                $stmt = $db->prepare('INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)');
                $stmt->execute([$orderId, $item['product_id'], $item['quantity'], $price]);

                $stmt = $db->prepare('UPDATE products SET stock = stock - ?, sales_count = sales_count + ? WHERE id = ?');
                $stmt->execute([$item['quantity'], $item['quantity'], $item['product_id']]);
            }

            // Vaciar carrito
            $stmt = $db->prepare('DELETE FROM cart_items WHERE user_id = ?');
            $stmt->execute([$userId]);

            $db->commit();

            flashMessage('success', 'Pedido #' . $orderId . ' realizado correctamente. Gracias por tu compra.');
            redirect(SITE_URL . '/shop/orders.php');

        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = 'Error al procesar el pedido. Intentalo de nuevo.';
        }
    }
}
?>

<div class="container">
    <h2><i class="fas fa-credit-card"></i> Realizar pedido</h2>

    <?php if (!empty($errors)): ?>
    <div class="flash flash-danger">
        <ul>
            <?php foreach ($errors as $err): ?>
                <li><?= sanitize($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <div class="checkout-layout">
        <!-- Formulario -->
        <div class="checkout-form">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= generateCsrf() ?>">

                <fieldset>
                    <legend><i class="fas fa-truck"></i> Datos de envio</legend>
                    <div class="form-group">
                        <label for="shipping_name">Nombre completo</label>
                        <input type="text" id="shipping_name" name="shipping_name"
                               value="<?= sanitize($_POST['shipping_name'] ?? $currentUser['full_name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="shipping_address">Direccion completa</label>
                        <textarea id="shipping_address" name="shipping_address" rows="3" required><?= sanitize($_POST['shipping_address'] ?? '') ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="shipping_phone">Telefono</label>
                        <input type="tel" id="shipping_phone" name="shipping_phone"
                               value="<?= sanitize($_POST['shipping_phone'] ?? $currentUser['phone']) ?>" required>
                    </div>
                </fieldset>

                <fieldset>
                    <legend><i class="fas fa-wallet"></i> Metodo de pago</legend>
                    <div class="payment-methods">
                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="tarjeta"
                                   <?= ($_POST['payment_method'] ?? '') === 'tarjeta' ? 'checked' : '' ?>>
                            <span class="payment-label">
                                <i class="fas fa-credit-card"></i> Tarjeta de credito/debito
                            </span>
                        </label>
                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="transferencia"
                                   <?= ($_POST['payment_method'] ?? '') === 'transferencia' ? 'checked' : '' ?>>
                            <span class="payment-label">
                                <i class="fas fa-university"></i> Transferencia bancaria
                            </span>
                        </label>
                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="contrareembolso"
                                   <?= ($_POST['payment_method'] ?? '') === 'contrareembolso' ? 'checked' : '' ?>>
                            <span class="payment-label">
                                <i class="fas fa-money-bill-wave"></i> Contrareembolso
                            </span>
                        </label>
                    </div>
                </fieldset>

                <div class="form-group">
                    <label for="notes">Notas del pedido (opcional)</label>
                    <textarea id="notes" name="notes" rows="2"><?= sanitize($_POST['notes'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-lg btn-block">
                    <i class="fas fa-check"></i> Confirmar pedido — <?= formatPrice($total) ?>
                </button>
            </form>
        </div>

        <!-- Resumen -->
        <div class="checkout-summary">
            <h3>Resumen del pedido</h3>
            <div class="checkout-items">
                <?php foreach ($items as $item):
                    $price = $item['sale_price'] ?: $item['price'];
                ?>
                <div class="checkout-item">
                    <img src="<?= $item['image'] ? UPLOAD_URL . 'products/' . sanitize($item['image']) : SITE_URL . '/img/default-product.png' ?>"
                         alt="" class="checkout-item-img">
                    <div class="checkout-item-info">
                        <span class="checkout-item-name"><?= sanitize($item['name']) ?></span>
                        <span class="checkout-item-qty">x<?= $item['quantity'] ?></span>
                    </div>
                    <span class="checkout-item-price"><?= formatPrice($price * $item['quantity']) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="checkout-total">
                <strong>Total: <?= formatPrice($total) ?></strong>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
