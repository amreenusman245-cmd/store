<?php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'Shop';
$db = getDB();

$category = isset($_GET['category']) ? sanitize($_GET['category']) : '';
$sort     = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'newest';
$search   = isset($_GET['q']) ? sanitize($_GET['q']) : '';
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 12;
$offset   = ($page - 1) * $perPage;

// Build WHERE clause
$where = ['p.is_active = 1'];
$params = [];
if ($category) {
    $where[] = 'c.slug = ?';
    $params[] = $category;
}
if ($search) {
    $where[] = '(p.name LIKE ? OR p.description LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$whereSQL = 'WHERE ' . implode(' AND ', $where);

$orderSQL = match($sort) {
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'name_asc'   => 'p.name ASC',
    default      => 'p.created_at DESC',
};

// Count
$countStmt = $db->prepare("SELECT COUNT(*) FROM products p LEFT JOIN categories c ON p.category_id = c.id $whereSQL");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$totalPages = (int)ceil($total / $perPage);

// Products
$stmt = $db->prepare("
    SELECT p.*, c.name as category_name, c.slug as category_slug,
    (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_img
    FROM products p LEFT JOIN categories c ON p.category_id = c.id
    $whereSQL ORDER BY $orderSQL LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$products = $stmt->fetchAll();

// Categories for filter
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();

$currentCat = null;
if ($category) {
    foreach ($categories as $c) { if ($c['slug'] === $category) { $currentCat = $c; break; } }
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="page-hero">
    <div class="container">
        <h1><?= $currentCat ? sanitize($currentCat['name']) : ($search ? "Search: \"$search\"" : 'All Products') ?></h1>
        <p><?= $total ?> product<?= $total !== 1 ? 's' : '' ?> found</p>
    </div>
</div>

<section class="section">
    <div class="container">
        <!-- Search + Filter Bar -->
        <div class="filter-bar">
            <form method="GET" style="display:flex; gap:10px; flex:1; flex-wrap:wrap; align-items:center;">
                <?php if ($category): ?>
                    <input type="hidden" name="category" value="<?= $category ?>">
                <?php endif; ?>
                <input type="text" name="q" value="<?= $search ?>" placeholder="Search products..." style="flex:1; min-width:200px;">
                <select name="category" onchange="this.form.submit()">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['slug'] ?>" <?= $category === $c['slug'] ? 'selected' : '' ?>>
                            <?= sanitize($c['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select name="sort" onchange="this.form.submit()">
                    <option value="newest"     <?= $sort==='newest'     ? 'selected' : '' ?>>Newest</option>
                    <option value="price_asc"  <?= $sort==='price_asc'  ? 'selected' : '' ?>>Price: Low to High</option>
                    <option value="price_desc" <?= $sort==='price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                    <option value="name_asc"   <?= $sort==='name_asc'   ? 'selected' : '' ?>>Name A-Z</option>
                </select>
                <button type="submit" class="btn btn-gold btn-sm"><i class="fa fa-search"></i></button>
                <?php if ($search || $category || $sort !== 'newest'): ?>
                    <a href="shop.php" class="btn btn-ghost btn-sm">Clear</a>
                <?php endif; ?>
            </form>
            <div class="filter-count"><?= $total ?> items</div>
        </div>

        <?php if (empty($products)): ?>
        <div class="empty-state">
            <div class="empty-state-icon"><i class="fa fa-search"></i></div>
            <h3>No Products Found</h3>
            <p>Try adjusting your filters or search terms.</p>
            <a href="shop.php" class="btn btn-gold" style="margin-top:20px;">Browse All</a>
        </div>
        <?php else: ?>
        <div class="product-grid">
            <?php foreach ($products as $p):
                $discountedPrice = $p['discount_percent'] > 0 ? getDiscountedPrice($p['price'], $p['discount_percent']) : null;
                $img = $p['primary_img'] && file_exists(UPLOAD_PATH . $p['primary_img'])
                    ? UPLOAD_URL . $p['primary_img']
                    : 'https://placehold.co/400x400/16161f/c9a84c?text=' . urlencode($p['name']);
            ?>
            <div class="product-card">
                <div class="product-card-img">
                    <img src="<?= $img ?>" alt="<?= sanitize($p['name']) ?>" loading="lazy">
                    <?php if ($p['discount_percent'] > 0): ?>
                        <span class="product-badge">-<?= (int)$p['discount_percent'] ?>%</span>
                    <?php endif; ?>
                    <div class="product-card-quick">
                        <a href="product.php?id=<?= $p['id'] ?>" class="btn btn-gold btn-sm">View Details</a>
                        <button class="btn btn-outline btn-sm add-to-cart-btn" data-product-id="<?= $p['id'] ?>">
                            <i class="fa fa-shopping-bag"></i>
                        </button>
                    </div>
                </div>
                <div class="product-card-body">
                    <div class="product-category"><?= sanitize($p['category_name'] ?? '') ?></div>
                    <h3 class="product-name"><?= sanitize($p['name']) ?></h3>
                    <div class="product-price-row">
                        <span class="price-current"><?= formatPrice($discountedPrice ?? $p['price']) ?></span>
                        <?php if ($discountedPrice): ?>
                            <span class="price-original"><?= formatPrice($p['price']) ?></span>
                            <span class="price-savings">Save <?= (int)$p['discount_percent'] ?>%</span>
                        <?php endif; ?>
                    </div>
                    <a href="product.php?id=<?= $p['id'] ?>" class="btn btn-outline btn-sm btn-full">View Details</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="page-btn"><i class="fa fa-chevron-left"></i></a>
            <?php endif; ?>
            <?php for ($i = max(1, $page-2); $i <= min($totalPages, $page+2); $i++): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
            <?php if ($page < $totalPages): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="page-btn"><i class="fa fa-chevron-right"></i></a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<script>window.SITE_URL = '<?= SITE_URL ?>';</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
