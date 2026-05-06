<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin();
$pageTitle = 'My Account';
$db = getDB();
$user = $db->prepare("SELECT * FROM users WHERE id = ?");
$user->execute([$_SESSION['user_id']]);
$user = $user->fetch();
$orders = $db->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$orders->execute([$_SESSION['user_id']]);
$orders = $orders->fetchAll();
$statusColors = ['pending'=>'var(--gold)', 'processing'=>'var(--blue)', 'shipped'=>'var(--blue)', 'delivered'=>'var(--green)', 'cancelled'=>'var(--red)'];
?>
<?php include __DIR__ . '/../includes/header.php'; ?>
<div class="page-hero">
    <div class="container">
        <h1>My Account</h1>
        <p>Welcome back, <?= sanitize($user['name']) ?></p>
    </div>
</div>
<section class="section">
    <div class="container" style="max-width:900px;">
        <div style="display:grid; grid-template-columns:1fr 2fr; gap:28px; align-items:start;">
            <!-- Profile -->
            <div class="form-section">
                <h3>Profile</h3>
                <div style="text-align:center; margin-bottom:20px;">
                    <div style="width:72px; height:72px; background:var(--gold); border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:28px; color:var(--bg); margin:0 auto 12px; font-family:var(--font-serif);">
                        <?= strtoupper(substr($user['name'], 0, 1)) ?>
                    </div>
                    <div style="font-family:var(--font-serif); font-size:18px;"><?= sanitize($user['name']) ?></div>
                    <div style="font-size:13px; color:var(--text-muted);"><?= sanitize($user['email']) ?></div>
                    <div style="margin-top:8px;"><span style="background:rgba(201,168,76,0.15); color:var(--gold); font-size:11px; padding:3px 10px; border-radius:10px; text-transform:uppercase; letter-spacing:1px;"><?= $user['role'] ?></span></div>
                </div>
                <div style="font-size:13px; color:var(--text-muted); text-align:center;">
                    Member since <?= date('M Y', strtotime($user['created_at'])) ?>
                </div>
                <div style="margin-top:20px; display:flex; flex-direction:column; gap:8px;">
                    <a href="<?= SITE_URL ?>/pages/shop.php" class="btn btn-gold btn-sm btn-full"><i class="fa fa-shopping-bag"></i> Continue Shopping</a>
                    <?php if (isAdmin()): ?>
                        <a href="<?= SITE_URL ?>/admin/index.php" class="btn btn-outline btn-sm btn-full"><i class="fa fa-cog"></i> Admin Dashboard</a>
                    <?php endif; ?>
                </div>
            </div>
            <!-- Orders -->
            <div>
                <h3 style="font-family:var(--font-serif); font-size:22px; margin-bottom:20px;">Order History</h3>
                <?php if (empty($orders)): ?>
                    <div class="empty-state" style="padding:40px 0;">
                        <div class="empty-state-icon" style="font-size:40px;"><i class="fa fa-box"></i></div>
                        <h3 style="font-size:20px;">No Orders Yet</h3>
                        <p>Your order history will appear here.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                    <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:var(--radius-lg); padding:20px; margin-bottom:12px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                            <div>
                                <div style="font-size:13px; font-weight:600; color:var(--text);"><?= sanitize($order['order_number']) ?></div>
                                <div style="font-size:12px; color:var(--text-muted);"><?= date('M j, Y', strtotime($order['created_at'])) ?></div>
                            </div>
                            <div style="text-align:right;">
                                <div style="font-size:17px; font-weight:600; color:var(--gold-light);"><?= formatPrice($order['total']) ?></div>
                                <span style="font-size:11px; color:<?= $statusColors[$order['status']] ?? 'var(--text-muted)' ?>; text-transform:capitalize; font-weight:600;"><?= $order['status'] ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<script>window.SITE_URL = '<?= SITE_URL ?>';</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
