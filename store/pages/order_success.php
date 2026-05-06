<?php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'Order Confirmed';
$orderNum = sanitize($_GET['order'] ?? '');
if (!$orderNum) redirect(SITE_URL . '/index.php');
$db = getDB();
$order = $db->prepare("SELECT * FROM orders WHERE order_number = ? LIMIT 1");
$order->execute([$orderNum]);
$order = $order->fetch();
if (!$order) redirect(SITE_URL . '/index.php');
?>
<?php include __DIR__ . '/../includes/header.php'; ?>
<section class="section">
    <div class="container" style="max-width:600px;">
        <div class="confirm-card">
            <div class="confirm-icon"><i class="fa fa-check-circle"></i></div>
            <h2>Order Placed!</h2>
            <p style="color:var(--text-muted); margin-bottom:16px;">Thank you for your purchase. We'll send a confirmation email shortly.</p>
            <div class="confirm-number">Order #<?= sanitize($order['order_number']) ?></div>
            <div style="text-align:left; background:var(--bg); border-radius:var(--radius); padding:20px; margin-bottom:28px;">
                <div style="display:flex; justify-content:space-between; margin-bottom:8px;"><span style="color:var(--text-muted)">Name:</span><span><?= sanitize($order['shipping_name']) ?></span></div>
                <div style="display:flex; justify-content:space-between; margin-bottom:8px;"><span style="color:var(--text-muted)">Email:</span><span><?= sanitize($order['shipping_email']) ?></span></div>
                <div style="display:flex; justify-content:space-between; margin-bottom:8px;"><span style="color:var(--text-muted)">Total:</span><span style="color:var(--gold-light);"><?= formatPrice($order['total']) ?></span></div>
                <div style="display:flex; justify-content:space-between;"><span style="color:var(--text-muted)">Status:</span><span style="color:var(--green); text-transform:capitalize;"><?= $order['status'] ?></span></div>
            </div>
            <div style="display:flex; gap:12px; justify-content:center;">
                <a href="<?= SITE_URL ?>/pages/shop.php" class="btn btn-gold">Continue Shopping</a>
                <?php if (isLoggedIn()): ?>
                    <a href="<?= SITE_URL ?>/pages/account.php" class="btn btn-outline">My Orders</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<script>window.SITE_URL = '<?= SITE_URL ?>';</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
