<?php
$pageTitle = 'Mis pedidos';
require_once __DIR__ . '/../includes/header.php';
requireLogin();

$db = getDB();
$userId = $currentUser['id'];

$stmt = $db->prepare('
    SELECT o.*,
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) AS items_count
    FROM orders o
    WHERE o.user_id = ?
    ORDER BY o.created_at DESC
');
$stmt->execute([$userId]);
$orders = $stmt->fetchAll();

$statusLabels = [
    'pending' => ['Pendiente', 'warning'],
    'paid' => ['Pagado', 'info'],
    'shipped' => ['Enviado', 'primary'],
    'delivered' => ['Entregado', 'success'],
    'cancelled' => ['Cancelado', 'danger'],
];
?>

<div class="container">
    <h2><i class="fas fa-box"></i> Mis pedidos</h2>

    <?php if (empty($orders)): ?>
    <div class="empty-state" style="padding: 3rem; text-align: center;">
        <i class="fas fa-box-open" style="font-size: 4rem; color: #ccc;"></i>
        <h3>No tienes pedidos aun</h3>
        <a href="<?= SITE_URL ?>/shop/" class="btn btn-primary">Ir a la tienda</a>
    </div>
    <?php else: ?>
    <div class="orders-list">
        <table class="table">
            <thead>
                <tr>
                    <th>Pedido</th>
                    <th>Fecha</th>
                    <th>Productos</th>
                    <th>Total</th>
                    <th>Estado</th>
                    <th>Metodo de pago</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order):
                    $status = $statusLabels[$order['status']] ?? ['Desconocido', 'secondary'];
                ?>
                <tr>
                    <td><strong>#<?= $order['id'] ?></strong></td>
                    <td><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                    <td><?= $order['items_count'] ?> articulo<?= $order['items_count'] > 1 ? 's' : '' ?></td>
                    <td><strong><?= formatPrice($order['total']) ?></strong></td>
                    <td><span class="badge badge-<?= $status[1] ?>"><?= $status[0] ?></span></td>
                    <td><?= ucfirst(sanitize($order['payment_method'])) ?></td>
                    <td>
                        <button class="btn btn-outline btn-sm" onclick="toggleOrderDetail(<?= $order['id'] ?>)">
                            <i class="fas fa-eye"></i> Detalle
                        </button>
                    </td>
                </tr>
                <tr class="order-detail" id="order-detail-<?= $order['id'] ?>" style="display:none;">
                    <td colspan="7">
                        <div class="order-detail-content" id="order-content-<?= $order['id'] ?>">
                            Cargando...
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<script>
function toggleOrderDetail(orderId) {
    const row = document.getElementById('order-detail-' + orderId);
    const content = document.getElementById('order-content-' + orderId);

    if (row.style.display === 'none') {
        row.style.display = '';
        // Cargar detalles si aun no se han cargado
        if (content.textContent.trim() === 'Cargando...') {
            fetch('<?= SITE_URL ?>/api/cart.php?order_id=' + orderId)
                .then(r => r.json())
                .then(data => {
                    if (data.success && data.items) {
                        let html = '<table class="table table-sm"><thead><tr><th>Producto</th><th>Precio</th><th>Cantidad</th><th>Subtotal</th></tr></thead><tbody>';
                        data.items.forEach(item => {
                            html += '<tr><td>' + item.name + '</td><td>' + item.price + '</td><td>' + item.quantity + '</td><td>' + item.subtotal + '</td></tr>';
                        });
                        html += '</tbody></table>';
                        content.innerHTML = html;
                    }
                });
        }
    } else {
        row.style.display = 'none';
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
