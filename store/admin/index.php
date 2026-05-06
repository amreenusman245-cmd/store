<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();
$pageTitle = 'Dashboard';
$db = getDB();

$totalProducts  = $db->query("SELECT COUNT(*) FROM products WHERE is_active=1")->fetchColumn();
$totalOrders    = $db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$totalRevenue   = $db->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status != 'cancelled'")->fetchColumn();
$totalUsers     = $db->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();

$recentOrders = $db->query("
    SELECT o.*, u.name as customer_name
    FROM orders o LEFT JOIN users u ON o.user_id = u.id
    ORDER BY o.created_at DESC LIMIT 8
")->fetchAll();

$lowStock = $db->query("
    SELECT id, name, stock FROM products WHERE stock <= 5 AND is_active=1 ORDER BY stock ASC LIMIT 6
")->fetchAll();
?>
<?php include __DIR__ . '/admin_header.php'; ?>

<div class="admin-header">
    <div>
        <h1>Dashboard</h1>
        <p style="color:var(--text-muted); font-size:14px; margin-top:4px;">Welcome back, <?= sanitize($_SESSION['user_name']) ?></p>
    </div>
    <a href="add_product.php" class="btn btn-gold"><i class="fa fa-plus"></i> Add Product</a>
</div>

<!-- Stats -->
<div class="admin-stats">
    <div class="stat-card">
        <div class="stat-icon"><i class="fa fa-box"></i></div>
        <div class="stat-num"><?= $totalProducts ?></div>
        <div class="stat-label">Active Products</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon"><i class="fa fa-shopping-cart"></i></div>
        <div class="stat-num"><?= $totalOrders ?></div>
        <div class="stat-label">Total Orders</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon"><i class="fa fa-dollar-sign"></i></div>
        <div class="stat-num"><?= formatPrice($totalRevenue) ?></div>
        <div class="stat-label">Total Revenue</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon"><i class="fa fa-users"></i></div>
        <div class="stat-num"><?= $totalUsers ?></div>
        <div class="stat-label">Customers</div>
    </div>
</div>

<div style="display:grid; grid-template-columns: 2fr 1fr; gap:24px; align-items:start;">
    <!-- Recent Orders -->
    <div>
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <h3 style="font-family:var(--font-serif); font-size:20px;">Recent Orders</h3>
            <a href="orders.php" class="btn btn-ghost btn-sm">View All <i class="fa fa-arrow-right"></i></a>
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentOrders as $o): ?>
                <tr>
                    <td style="font-size:12px; color:var(--text-muted);"><?= sanitize($o['order_number']) ?></td>
                    <td><?= sanitize($o['customer_name'] ?? $o['shipping_name']) ?></td>
                    <td style="color:var(--gold-light);"><?= formatPrice($o['total']) ?></td>
                    <td><span class="badge badge-<?= $o['status'] ?>"><?= $o['status'] ?></span></td>
                    <td style="color:var(--text-muted); font-size:13px;"><?= date('M j', strtotime($o['created_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($recentOrders)): ?>
                <tr><td colspan="5" style="text-align:center; color:var(--text-muted); padding:30px;">No orders yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Low Stock -->
    <div>
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <h3 style="font-family:var(--font-serif); font-size:20px;">Low Stock Alert</h3>
        </div>
        <?php if (empty($lowStock)): ?>
            <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:var(--radius-lg); padding:24px; text-align:center; color:var(--green);">
                <i class="fa fa-check-circle" style="font-size:28px; margin-bottom:8px; display:block;"></i>
                All stock levels OK
            </div>
        <?php else: ?>
            <?php foreach ($lowStock as $p): ?>
            <div style="display:flex; justify-content:space-between; align-items:center; background:var(--bg-card); border:1px solid <?= $p['stock'] == 0 ? 'var(--red)' : 'var(--border)' ?>; border-radius:var(--radius); padding:12px 16px; margin-bottom:8px;">
                <a href="edit_product.php?id=<?= $p['id'] ?>" style="font-size:13px; color:var(--text);"><?= sanitize($p['name']) ?></a>
                <span style="font-size:12px; font-weight:700; color:<?= $p['stock'] == 0 ? 'var(--red)' : 'var(--gold)' ?>;">
                    <?= $p['stock'] == 0 ? 'OUT' : $p['stock'] . ' left' ?>
                </span>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/admin_footer.php'; ?>
