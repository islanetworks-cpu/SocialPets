<?php
$pageTitle = 'Tienda';
require_once __DIR__ . '/../includes/header.php';

$db = getDB();

// Parametros de filtro
$categorySlug = $_GET['category'] ?? '';
$species = $_GET['species'] ?? '';
$priceMin = isset($_GET['price_min']) ? (float)$_GET['price_min'] : 0;
$priceMax = isset($_GET['price_max']) ? (float)$_GET['price_max'] : 0;
$search = trim($_GET['q'] ?? '');
$sort = $_GET['sort'] ?? 'popular';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

// Categorias
$categories = $db->query('SELECT * FROM product_categories ORDER BY name')->fetchAll();

// Construir query
$where = ['p.is_active = 1'];
$params = [];

if ($categorySlug) {
    $where[] = 'pc.slug = ?';
    $params[] = $categorySlug;
}
if ($species) {
    $where[] = '(p.species_target = ? OR p.species_target = "todos")';
    $params[] = $species;
}
if ($priceMin > 0) {
    $where[] = 'COALESCE(p.sale_price, p.price) >= ?';
    $params[] = $priceMin;
}
if ($priceMax > 0) {
    $where[] = 'COALESCE(p.sale_price, p.price) <= ?';
    $params[] = $priceMax;
}
if ($search) {
    $where[] = '(p.name LIKE ? OR p.description LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

$whereSQL = implode(' AND ', $where);

$orderSQL = match ($sort) {
    'price_asc' => 'COALESCE(p.sale_price, p.price) ASC',
    'price_desc' => 'COALESCE(p.sale_price, p.price) DESC',
    'newest' => 'p.created_at DESC',
    default => 'p.sales_count DESC',
};

// Total
$stmt = $db->prepare("SELECT COUNT(*) FROM products p LEFT JOIN product_categories pc ON p.category_id = pc.id WHERE $whereSQL");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
$totalPages = max(1, ceil($total / $perPage));

// Productos
$stmt = $db->prepare("
    SELECT p.*, pc.name AS category_name, pc.slug AS category_slug,
           u.username AS seller_name
    FROM products p
    LEFT JOIN product_categories pc ON p.category_id = pc.id
    LEFT JOIN users u ON u.id = p.seller_id
    WHERE $whereSQL
    ORDER BY $orderSQL
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$products = $stmt->fetchAll();

// Productos destacados (solo en pagina 1 sin filtros)
$featured = [];
if ($page === 1 && !$categorySlug && !$species && !$search) {
    $stmt = $db->query('
        SELECT p.*, pc.name AS category_name, u.username AS seller_name
        FROM products p
        LEFT JOIN product_categories pc ON p.category_id = pc.id
        LEFT JOIN users u ON u.id = p.seller_id
        WHERE p.is_active = 1
        ORDER BY p.sales_count DESC
        LIMIT 4
    ');
    $featured = $stmt->fetchAll();
}

$speciesList = ['perro', 'gato', 'ave', 'reptil', 'pez', 'roedor'];
?>

<!-- Hero banner -->
<section class="shop-hero">
    <div class="shop-hero-content">
        <h1><i class="fas fa-store"></i> Tienda para tu mascota</h1>
        <p>Todo lo que tu mejor amigo necesita, de la comunidad SocialPets</p>
        <form class="shop-search-form" method="GET">
            <input type="text" name="q" placeholder="Buscar productos..." value="<?= sanitize($search) ?>">
            <button type="submit"><i class="fas fa-search"></i></button>
        </form>
    </div>
</section>

<!-- Categorias -->
<section class="shop-categories">
    <div class="container">
        <div class="category-cards">
            <?php foreach ($categories as $cat): ?>
            <a href="<?= SITE_URL ?>/shop/?category=<?= sanitize($cat['slug']) ?>" class="category-card <?= $categorySlug === $cat['slug'] ? 'active' : '' ?>">
                <span class="category-icon"><?= $cat['icon'] ?></span>
                <span class="category-name"><?= sanitize($cat['name']) ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<div class="shop-layout container">
    <!-- Sidebar filtros -->
    <aside class="shop-sidebar">
        <form method="GET" class="shop-filters">
            <?php if ($search): ?>
                <input type="hidden" name="q" value="<?= sanitize($search) ?>">
            <?php endif; ?>

            <h4><i class="fas fa-filter"></i> Filtros</h4>

            <div class="filter-group">
                <label>Categoria</label>
                <select name="category">
                    <option value="">Todas</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= sanitize($cat['slug']) ?>" <?= $categorySlug === $cat['slug'] ? 'selected' : '' ?>>
                            <?= $cat['icon'] ?> <?= sanitize($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label>Especie</label>
                <select name="species">
                    <option value="">Todas</option>
                    <?php foreach ($speciesList as $sp): ?>
                        <option value="<?= $sp ?>" <?= $species === $sp ? 'selected' : '' ?>>
                            <?= ucfirst($sp) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label>Precio minimo</label>
                <input type="number" name="price_min" min="0" step="0.01" value="<?= $priceMin ?: '' ?>" placeholder="0">
            </div>

            <div class="filter-group">
                <label>Precio maximo</label>
                <input type="number" name="price_max" min="0" step="0.01" value="<?= $priceMax ?: '' ?>" placeholder="Sin limite">
            </div>

            <div class="filter-group">
                <label>Ordenar por</label>
                <select name="sort">
                    <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Mas popular</option>
                    <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Precio: menor a mayor</option>
                    <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Precio: mayor a menor</option>
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mas reciente</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Aplicar filtros</button>
            <a href="<?= SITE_URL ?>/shop/" class="btn btn-outline btn-block">Limpiar</a>
        </form>
    </aside>

    <!-- Contenido principal -->
    <div class="shop-main">
        <?php if (!empty($featured) && empty($categorySlug) && empty($species) && empty($search)): ?>
        <section class="shop-featured">
            <h3><i class="fas fa-star"></i> Productos destacados</h3>
            <div class="products-grid">
                <?php foreach ($featured as $prod): ?>
                <a href="<?= SITE_URL ?>/shop/product.php?id=<?= $prod['id'] ?>" class="product-card">
                    <div class="product-image">
                        <img src="<?= $prod['image'] ? UPLOAD_URL . 'products/' . sanitize($prod['image']) : SITE_URL . '/img/default-product.png' ?>"
                             alt="<?= sanitize($prod['name']) ?>">
                        <?php if ($prod['sale_price']): ?>
                            <span class="product-badge sale">Oferta</span>
                        <?php endif; ?>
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
                        <div class="product-rating">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star<?= $i <= round($prod['rating_avg']) ? '' : ($i - 0.5 <= $prod['rating_avg'] ? '-half-alt' : '') ?>"
                                   style="color: <?= $i <= round($prod['rating_avg']) ? '#f5a623' : '#ddd' ?>"></i>
                            <?php endfor; ?>
                            <span>(<?= $prod['rating_count'] ?>)</span>
                        </div>
                        <span class="product-seller">por <?= sanitize($prod['seller_name']) ?></span>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <div class="shop-results-header">
            <h3><?= $total ?> producto<?= $total !== 1 ? 's' : '' ?> encontrado<?= $total !== 1 ? 's' : '' ?></h3>
        </div>

        <?php if (empty($products)): ?>
            <div class="empty-state">
                <i class="fas fa-box-open" style="font-size: 3rem; color: #ccc;"></i>
                <p>No se encontraron productos con estos filtros.</p>
            </div>
        <?php else: ?>
        <div class="products-grid">
            <?php foreach ($products as $prod): ?>
            <a href="<?= SITE_URL ?>/shop/product.php?id=<?= $prod['id'] ?>" class="product-card">
                <div class="product-image">
                    <img src="<?= $prod['image'] ? UPLOAD_URL . 'products/' . sanitize($prod['image']) : SITE_URL . '/img/default-product.png' ?>"
                         alt="<?= sanitize($prod['name']) ?>">
                    <?php if ($prod['sale_price']): ?>
                        <span class="product-badge sale">Oferta</span>
                    <?php endif; ?>
                    <?php if ($prod['species_target'] && $prod['species_target'] !== 'todos'): ?>
                        <span class="product-badge species"><?= ucfirst(sanitize($prod['species_target'])) ?></span>
                    <?php endif; ?>
                </div>
                <div class="product-info">
                    <span class="product-category"><?= sanitize($prod['category_name'] ?? '') ?></span>
                    <h4><?= sanitize($prod['name']) ?></h4>
                    <div class="product-price">
                        <?php if ($prod['sale_price']): ?>
                            <span class="price-old"><?= formatPrice($prod['price']) ?></span>
                            <span class="price-current"><?= formatPrice($prod['sale_price']) ?></span>
                        <?php else: ?>
                            <span class="price-current"><?= formatPrice($prod['price']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="product-rating">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star" style="color: <?= $i <= round($prod['rating_avg']) ? '#f5a623' : '#ddd' ?>"></i>
                        <?php endfor; ?>
                        <span>(<?= $prod['rating_count'] ?>)</span>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>

        <!-- Paginacion -->
        <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php
            $queryParams = $_GET;
            for ($p = 1; $p <= $totalPages; $p++):
                $queryParams['page'] = $p;
            ?>
                <a href="<?= SITE_URL ?>/shop/?<?= http_build_query($queryParams) ?>"
                   class="pagination-link <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
