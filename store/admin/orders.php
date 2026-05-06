<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();
$pageTitle = 'Orders';
$db = getDB();

// Update status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $orderId = (int)$_POST['order_id'];
    $status  = $_POST['status'];
    $validStatuses = ['pending','processing','shipped','delivered','cancelled'];
    if (in_array($status, $validStatuses)) {
        $db->prepare("UPDATE orders SET status=? WHERE id=?")->execute([$status, $orderId]);
        setFlash('success', 'Order status updated.');
    }
    redirect(SITE_URL . '/admin/orders.php');
}

$statusFilter = $_GET['status'] ?? '';
$where = $statusFilter ? "WHERE status = ?" : '';
$params = $statusFilter ? [$statusFilter] : [];

$stmt = $db->prepare("
    SELECT o.*, u.name as customer_name
    FROM orders o LEFT JOIN users u ON o.user_id = u.id
    $where ORDER BY o.created_at DESC
");
$stmt->execute($params);
$orders = $stmt->fetchAll();

$statuses = ['','pending','processing','shipped','delivered','cancelled'];
?>
<?php include __DIR__ . '/admin_header.php'; ?>

<div class="admin-header">
    <h1>Orders <span style="font-size:16px; color:var(--text-muted); font-family:var(--font-sans);">(<?= count($orders) ?>)</span></h1>
</div>

<!-- Filter tabs -->
<div style="display:flex; gap:8px; margin-bottom:24px; flex-wrap:wrap;">
    <?php foreach ($statuses as $s): ?>
    <a href="?status=<?= $s ?>" class="btn btn-sm <?= $statusFilter === $s ? 'btn-gold' : 'btn-outline' ?>" style="text-transform:capitalize;">
        <?= $s ?: 'All' ?>
    </a>
    <?php endforeach; ?>
</div>

<table class="data-table">
    <thead>
        <tr>
            <th>Order #</th>
            <th>Customer</th>
            <th>Email</th>
            <th>Total</th>
            <th>Status</th>
            <th>Date</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($orders as $o): ?>
        <tr>
            <td style="font-size:12px; font-weight:600;"><?= sanitize($o['order_number']) ?></td>
            <td><?= sanitize($o['customer_name'] ?? $o['shipping_name']) ?></td>
            <td style="color:var(--text-muted); font-size:13px;"><?= sanitize($o['shipping_email']) ?></td>
            <td style="color:var(--gold-light); font-weight:600;"><?= formatPrice($o['total']) ?></td>
            <td>
                <form method="POST" style="display:flex; gap:6px; align-items:center;">
                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                    <select name="status" style="padding:4px 8px; font-size:12px; width:130px;" onchange="this.form.submit()">
                        <?php foreach (['pending','processing','shipped','delivered','cancelled'] as $s): ?>
                        <option value="<?= $s ?>" <?= $o['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="update_status" value="1">
                </form>
            </td>
            <td style="color:var(--text-muted); font-size:13px; white-space:nowrap;"><?= date('M j, Y H:i', strtotime($o['created_at'])) ?></td>
            <td>
                <a href="order_detail.php?id=<?= $o['id'] ?>" class="btn btn-outline btn-sm">
                    <i class="fa fa-eye"></i> View
                </a>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($orders)): ?>
        <tr><td colspan="7" style="text-align:center; color:var(--text-muted); padding:40px;">No orders found.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php include __DIR__ . '/admin_footer.php'; ?>
