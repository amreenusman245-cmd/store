<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();
$pageTitle = 'Products';
$db = getDB();

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delId = (int)$_POST['delete_id'];
    // Delete images from disk
    $imgs = $db->prepare("SELECT image_path FROM product_images WHERE product_id = ?");
    $imgs->execute([$delId]);
    foreach ($imgs->fetchAll() as $img) {
        $path = UPLOAD_PATH . $img['image_path'];
        if (file_exists($path)) unlink($path);
    }
    $db->prepare("DELETE FROM products WHERE id = ?")->execute([$delId]);
    setFlash('success', 'Product deleted.');
    redirect(SITE_URL . '/admin/products.php');
}

$search = trim($_GET['q'] ?? '');
$catFilter = (int)($_GET['cat'] ?? 0);
$where = ['p.is_active IS NOT NULL'];
$params = [];
if ($search) { $where[] = 'p.name LIKE ?'; $params[] = "%$search%"; }
if ($catFilter) { $where[] = 'p.category_id = ?'; $params[] = $catFilter; }
$whereSQL = 'WHERE ' . implode(' AND ', $where);

$stmt = $db->prepare("
    SELECT p.*, c.name as cat_name,
    (SELECT image_path FROM product_images WHERE product_id=p.id AND is_primary=1 LIMIT 1) as thumb
    FROM products p LEFT JOIN categories c ON p.category_id=c.id
    $whereSQL ORDER BY p.created_at DESC
");
$stmt->execute($params);
$products = $stmt->fetchAll();
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
?>
<?php include __DIR__ . '/admin_header.php'; ?>

<div class="admin-header">
    <h1>Products <span style="font-size:16px; color:var(--text-muted); font-family:var(--font-sans);">(<?= count($products) ?>)</span></h1>
    <a href="add_product.php" class="btn btn-gold"><i class="fa fa-plus"></i> Add Product</a>
</div>

<!-- Search/Filter -->
<form method="GET" style="display:flex; gap:10px; margin-bottom:24px; flex-wrap:wrap;">
    <input type="text" name="q" value="<?= sanitize($search) ?>" placeholder="Search products..." style="flex:1; min-width:200px;">
    <select name="cat" style="width:180px;" onchange="this.form.submit()">
        <option value="">All Categories</option>
        <?php foreach ($categories as $c): ?>
        <option value="<?= $c['id'] ?>" <?= $catFilter === (int)$c['id'] ? 'selected' : '' ?>><?= sanitize($c['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-gold btn-sm"><i class="fa fa-search"></i></button>
    <?php if ($search || $catFilter): ?>
        <a href="products.php" class="btn btn-ghost btn-sm">Clear</a>
    <?php endif; ?>
</form>

<table class="data-table">
    <thead>
        <tr>
            <th style="width:60px;">Image</th>
            <th>Name</th>
            <th>Category</th>
            <th>Price</th>
            <th>Discount</th>
            <th>Stock</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($products as $p): ?>
        <?php
        $imgSrc = $p['thumb'] && file_exists(UPLOAD_PATH . $p['thumb'])
            ? UPLOAD_URL . $p['thumb']
            : 'https://placehold.co/48x48/16161f/c9a84c?text=?';
        ?>
        <tr>
            <td><img src="<?= $imgSrc ?>" class="table-img" alt=""></td>
            <td>
                <a href="../pages/product.php?id=<?= $p['id'] ?>" target="_blank" style="color:var(--text); font-weight:500;">
                    <?= sanitize($p['name']) ?>
                </a>
            </td>
            <td style="color:var(--text-muted);"><?= sanitize($p['cat_name'] ?? '—') ?></td>
            <td><?= formatPrice($p['price']) ?></td>
            <td><?= $p['discount_percent'] > 0 ? '<span style="color:var(--green);">-'.(int)$p['discount_percent'].'%</span>' : '—' ?></td>
            <td>
                <span style="color:<?= $p['stock'] == 0 ? 'var(--red)' : ($p['stock'] <= 5 ? 'var(--gold)' : 'var(--text-muted)') ?>;">
                    <?= $p['stock'] ?>
                </span>
            </td>
            <td><span class="badge badge-<?= $p['is_active'] ? 'active' : 'inactive' ?>"><?= $p['is_active'] ? 'Active' : 'Hidden' ?></span></td>
            <td>
                <div class="table-actions">
                    <a href="edit_product.php?id=<?= $p['id'] ?>" class="btn btn-outline btn-sm" title="Edit">
                        <i class="fa fa-edit"></i>
                    </a>
                    <form method="POST" id="del<?= $p['id'] ?>" style="display:inline;">
                        <input type="hidden" name="delete_id" value="<?= $p['id'] ?>">
                        <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('del<?= $p['id'] ?>','Delete &quot;<?= addslashes($p['name']) ?>&quot;?')" title="Delete">
                            <i class="fa fa-trash"></i>
                        </button>
                    </form>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($products)): ?>
        <tr><td colspan="8" style="text-align:center; color:var(--text-muted); padding:40px;">No products found.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php include __DIR__ . '/admin_footer.php'; ?>
