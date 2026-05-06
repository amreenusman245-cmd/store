<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();
$pageTitle = 'Users';
$db = getDB();

$users = $db->query("
    SELECT u.*, COUNT(o.id) as order_count, COALESCE(SUM(o.total),0) as total_spent
    FROM users u LEFT JOIN orders o ON o.user_id=u.id
    GROUP BY u.id ORDER BY u.created_at DESC
")->fetchAll();
?>
<?php include __DIR__ . '/admin_header.php'; ?>

<div class="admin-header">
    <h1>Users <span style="font-size:16px; color:var(--text-muted); font-family:var(--font-sans);">(<?= count($users) ?>)</span></h1>
</div>

<table class="data-table">
    <thead>
        <tr>
            <th>#</th>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Orders</th>
            <th>Total Spent</th>
            <th>Joined</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
            <td style="color:var(--text-muted); font-size:12px;"><?= $u['id'] ?></td>
            <td>
                <div style="display:flex; align-items:center; gap:10px;">
                    <div style="width:32px; height:32px; background:var(--gold); border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:13px; font-weight:700; color:var(--bg);">
                        <?= strtoupper(substr($u['name'], 0, 1)) ?>
                    </div>
                    <?= sanitize($u['name']) ?>
                </div>
            </td>
            <td style="color:var(--text-muted); font-size:13px;"><?= sanitize($u['email']) ?></td>
            <td><span class="badge badge-<?= $u['role'] ?>"><?= $u['role'] ?></span></td>
            <td><?= $u['order_count'] ?></td>
            <td style="color:var(--gold-light);"><?= formatPrice($u['total_spent']) ?></td>
            <td style="color:var(--text-muted); font-size:13px;"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php include __DIR__ . '/admin_footer.php'; ?>
