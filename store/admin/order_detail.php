<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect(SITE_URL . '/admin/orders.php');

$order = $db->prepare("SELECT o.*, u.name as customer_name FROM orders o LEFT JOIN users u ON o.user_id=u.id WHERE o.id=?");
$order->execute([$id]);
$order = $order->fetch();
if (!$order) { setFlash('error','Order not found.'); redirect(SITE_URL . '/admin/orders.php'); }

$items = $db->prepare("SELECT oi.*, p.slug FROM order_items oi LEFT JOIN products p ON oi.product_id=p.id WHERE oi.order_id=?");
$items->execute([$id]);
$items = $items->fetchAll();
$pageTitle = 'Order ' . $order['order_number'];
?>
<?php include __DIR__ . '/admin_header.php'; ?>

<div class="admin-header">
    <div>
        <a href="orders.php" style="color:var(--text-muted); font-size:13px;"><i class="fa fa-arrow-left"></i> Back to Orders</a>
        <h1 style="margin-top:6px;"><?= sanitize($order['order_number']) ?></h1>
    </div>
    <span class="badge badge-<?= $order['status'] ?>" style="font-size:14px; padding:6px 16px;"><?= ucfirst($order['status']) ?></span>
</div>

<div style="display:grid; grid-template-columns:2fr 1fr; gap:24px;">
    <div>
        <!-- Order Items -->
        <div class="form-section">
            <h3>Order Items</h3>
            <table class="data-table">
                <thead>
                    <tr><th>Product</th><th>Price</th><th>Qty</th><th>Total</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td>
                            <?php if ($item['slug']): ?>
                                <a href="<?= SITE_URL ?>/pages/product.php?id=<?= $item['product_id'] ?>" target="_blank"><?= sanitize($item['product_name']) ?></a>
                            <?php else: ?>
                                <?= sanitize($item['product_name']) ?> <span style="color:var(--text-faint); font-size:11px;">(deleted)</span>
                            <?php endif; ?>
                        </td>
                        <td><?= formatPrice($item['product_price']) ?></td>
                        <td><?= $item['quantity'] ?></td>
                        <td style="color:var(--gold-light); font-weight:600;"><?= formatPrice($item['line_total']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div style="text-align:right; margin-top:16px; padding-top:16px; border-top:1px solid var(--border);">
                <div style="display:flex; justify-content:flex-end; gap:40px; font-size:14px; color:var(--text-muted); margin-bottom:8px;">
                    <span>Subtotal</span><span><?= formatPrice($order['subtotal']) ?></span>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:40px; font-size:14px; color:var(--text-muted); margin-bottom:8px;">
                    <span>Shipping</span><span><?= $order['shipping_cost'] > 0 ? formatPrice($order['shipping_cost']) : 'FREE' ?></span>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:40px; font-size:18px; font-weight:600; color:var(--gold-light);">
                    <span>Total</span><span><?= formatPrice($order['total']) ?></span>
                </div>
            </div>
        </div>

        <?php if ($order['notes']): ?>
        <div class="form-section">
            <h3>Customer Notes</h3>
            <p style="color:var(--text-muted); font-size:14px;"><?= nl2br(sanitize($order['notes'])) ?></p>
        </div>
        <?php endif; ?>
    </div>

    <div>
        <!-- Customer Info -->
        <div class="form-section">
            <h3>Customer</h3>
            <div style="font-size:14px; display:flex; flex-direction:column; gap:8px; color:var(--text-muted);">
                <div><strong style="color:var(--text);"><?= sanitize($order['shipping_name']) ?></strong></div>
                <div><i class="fa fa-envelope" style="width:16px;"></i> <?= sanitize($order['shipping_email']) ?></div>
                <?php if ($order['shipping_phone']): ?>
                <div><i class="fa fa-phone" style="width:16px;"></i> <?= sanitize($order['shipping_phone']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-section">
            <h3>Shipping Address</h3>
            <p style="font-size:14px; color:var(--text-muted); line-height:1.7;"><?= nl2br(sanitize($order['shipping_address'])) ?></p>
        </div>

        <!-- Update Status -->
        <div class="form-section">
            <h3>Update Status</h3>
            <form method="POST" action="orders.php">
                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                <input type="hidden" name="update_status" value="1">
                <select name="status" style="width:100%; margin-bottom:12px;">
                    <?php foreach (['pending','processing','shipped','delivered','cancelled'] as $s): ?>
                    <option value="<?= $s ?>" <?= $order['status']===$s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-gold btn-full">Update Status</button>
            </form>
        </div>

        <div class="form-section">
            <h3>Order Info</h3>
            <div style="font-size:13px; color:var(--text-muted); display:flex; flex-direction:column; gap:8px;">
                <div>Placed: <?= date('M j, Y H:i', strtotime($order['created_at'])) ?></div>
                <div>Order ID: #<?= $order['id'] ?></div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/admin_footer.php'; ?>
