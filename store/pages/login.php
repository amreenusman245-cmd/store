<?php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'Login';
if (isLoggedIn()) redirect(SITE_URL . '/index.php');

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if (!$email || !$password) { $errors[] = 'Email and password are required.'; }
    else {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_name']  = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role']  = $user['role'];
            setFlash('success', 'Welcome back, ' . $user['name'] . '!');
            $redirect = $_GET['redirect'] ?? ($user['role'] === 'admin' ? SITE_URL . '/admin/index.php' : SITE_URL . '/index.php');
            redirect($redirect);
        } else {
            $errors[] = 'Invalid email or password.';
        }
    }
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>
<section class="section">
    <div class="container">
        <div class="form-card">
            <h2>Welcome Back</h2>
            <p>Sign in to your ShopForge account</p>
            <?php if (!empty($errors)): ?>
                <div style="background:rgba(224,85,85,0.1); border:1px solid var(--red); border-radius:var(--radius); padding:12px; margin-bottom:20px;">
                    <?php foreach ($errors as $e): ?><p style="color:var(--red); font-size:13px;"><?= sanitize($e) ?></p><?php endforeach; ?>
                </div>
            <?php endif; ?>
            <form method="POST">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" required placeholder="you@example.com" value="<?= sanitize($_POST['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required placeholder="Your password">
                </div>
                <button type="submit" class="btn btn-gold btn-full" style="margin-top:8px;">
                    <i class="fa fa-sign-in-alt"></i> Sign In
                </button>
            </form>
            <div class="form-divider">or</div>
            <p style="text-align:center; font-size:14px; color:var(--text-muted);">
                New to ShopForge? <a href="register.php" style="color:var(--gold-light);">Create an account</a>
            </p>
            <div style="margin-top:20px; padding:14px; background:var(--bg); border-radius:var(--radius); font-size:12px; color:var(--text-muted);">
                <strong style="color:var(--text);">Demo Credentials:</strong><br>
                Admin: admin@shopforge.com / Admin@123<br>
                Customer: demo@shopforge.com / Demo@123
            </div>
        </div>
    </div>
</section>
<script>window.SITE_URL = '<?= SITE_URL ?>';</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
