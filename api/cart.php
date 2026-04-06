<?php
// API del carrito de compras - AJAX endpoint
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'No autenticado']);
    exit;
}

$db = getDB();
$userId = $_SESSION['user_id'];

// ─── GET: obtener carrito o detalle de pedido ───────────────
if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    // Detalle de pedido (para la pagina de orders)
    if (isset($_GET['order_id'])) {
        $orderId = (int)$_GET['order_id'];
        $stmt = $db->prepare('SELECT id FROM orders WHERE id = ? AND user_id = ?');
        $stmt->execute([$orderId, $userId]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'error' => 'Pedido no encontrado']);
            exit;
        }

        $stmt = $db->prepare('
            SELECT oi.*, p.name, p.image
            FROM order_items oi
            JOIN products p ON p.id = oi.product_id
            WHERE oi.order_id = ?
        ');
        $stmt->execute([$orderId]);
        $items = $stmt->fetchAll();

        $result = [];
        foreach ($items as $item) {
            $result[] = [
                'name' => $item['name'],
                'price' => formatPrice($item['price']),
                'quantity' => $item['quantity'],
                'subtotal' => formatPrice($item['price'] * $item['quantity']),
                'image' => $item['image'],
            ];
        }

        echo json_encode(['success' => true, 'items' => $result]);
        exit;
    }

    // Carrito actual
    $stmt = $db->prepare('
        SELECT ci.*, p.name, p.price, p.sale_price, p.image
        FROM cart_items ci
        JOIN products p ON p.id = ci.product_id
        WHERE ci.user_id = ?
    ');
    $stmt->execute([$userId]);
    $items = $stmt->fetchAll();

    $count = 0;
    $total = 0;
    $result = [];
    foreach ($items as $item) {
        $price = $item['sale_price'] ?: $item['price'];
        $count += $item['quantity'];
        $total += $price * $item['quantity'];
        $result[] = [
            'product_id' => (int)$item['product_id'],
            'name' => $item['name'],
            'price' => $price,
            'price_formatted' => formatPrice($price),
            'quantity' => (int)$item['quantity'],
            'subtotal' => formatPrice($price * $item['quantity']),
            'image' => $item['image'],
        ];
    }

    echo json_encode([
        'success' => true,
        'items' => $result,
        'count' => $count,
        'total' => formatPrice($total),
    ]);
    exit;
}

// ─── POST: acciones del carrito ─────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!verifyCsrf($csrfToken)) {
        echo json_encode(['success' => false, 'error' => 'Token CSRF invalido']);
        exit;
    }

    $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

    if ($productId <= 0) {
        echo json_encode(['success' => false, 'error' => 'Producto no valido']);
        exit;
    }

    switch ($action) {
        case 'add':
            $quantity = max(1, (int)($_POST['quantity'] ?? 1));

            // Verificar producto y stock
            $stmt = $db->prepare('SELECT id, stock, is_active FROM products WHERE id = ?');
            $stmt->execute([$productId]);
            $product = $stmt->fetch();

            if (!$product || !$product['is_active']) {
                echo json_encode(['success' => false, 'error' => 'Producto no disponible']);
                exit;
            }

            // Ver si ya esta en el carrito
            $stmt = $db->prepare('SELECT id, quantity FROM cart_items WHERE user_id = ? AND product_id = ?');
            $stmt->execute([$userId, $productId]);
            $existing = $stmt->fetch();

            if ($existing) {
                $newQty = $existing['quantity'] + $quantity;
                if ($newQty > $product['stock']) {
                    echo json_encode(['success' => false, 'error' => 'No hay suficiente stock']);
                    exit;
                }
                $stmt = $db->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?');
                $stmt->execute([$newQty, $existing['id']]);
            } else {
                if ($quantity > $product['stock']) {
                    echo json_encode(['success' => false, 'error' => 'No hay suficiente stock']);
                    exit;
                }
                $stmt = $db->prepare('INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)');
                $stmt->execute([$userId, $productId, $quantity]);
            }

            // Contar items en carrito
            $stmt = $db->prepare('SELECT SUM(quantity) FROM cart_items WHERE user_id = ?');
            $stmt->execute([$userId]);
            $cartCount = (int)$stmt->fetchColumn();

            echo json_encode(['success' => true, 'cart_count' => $cartCount]);
            break;

        case 'update':
            $quantity = max(1, (int)($_POST['quantity'] ?? 1));

            $stmt = $db->prepare('SELECT stock FROM products WHERE id = ?');
            $stmt->execute([$productId]);
            $product = $stmt->fetch();

            if ($product && $quantity > $product['stock']) {
                $quantity = $product['stock'];
            }

            $stmt = $db->prepare('UPDATE cart_items SET quantity = ? WHERE user_id = ? AND product_id = ?');
            $stmt->execute([$quantity, $userId, $productId]);

            echo json_encode(['success' => true]);
            break;

        case 'remove':
            $stmt = $db->prepare('DELETE FROM cart_items WHERE user_id = ? AND product_id = ?');
            $stmt->execute([$userId, $productId]);

            echo json_encode(['success' => true]);
            break;

        default:
            echo json_encode(['success' => false, 'error' => 'Accion no valida']);
    }
    exit;
}

echo json_encode(['success' => false, 'error' => 'Metodo no soportado']);
