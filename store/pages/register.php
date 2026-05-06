<?php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'Register';
if (isLoggedIn()) redirect(SITE_URL . '/index.php');

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';
    if (!$name)  $errors[] = 'Full name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';
    if (empty($errors)) {
        $db = getDB();
        $check = $db->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) { $errors[] = 'Email already registered.'; }
        else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $db->prepare("INSERT INTO users (name, email, password) VALUES (?,?,?)");
            $stmt->execute([$name, $email, $hash]);
            $uid = $db->lastInsertId();
            $_SESSION['user_id']    = $uid;
            $_SESSION['user_name']  = $name;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_role']  = 'customer';
            setFlash('success', 'Account created! Welcome, ' . $name . '!');
            redirect(SITE_URL . '/index.php');
        }
    }
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>
<section class="section">
    <div class="container">
        <div class="form-card">
            <h2>Create Account</h2>
            <p>Join ShopForge for a premium shopping experience</p>
            <?php if (!empty($errors)): ?>
                <div style="background:rgba(224,85,85,0.1); border:1px solid var(--red); border-radius:var(--radius); padding:12px; margin-bottom:20px;">
                    <?php foreach ($errors as $e): ?><p style="color:var(--red); font-size:13px;"><?= sanitize($e) ?></p><?php endforeach; ?>
                </div>
            <?php endif; ?>
            <form method="POST">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="name" required placeholder="John Doe" value="<?= sanitize($_POST['name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" required placeholder="you@example.com" value="<?= sanitize($_POST['email'] ?? '') ?>">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" required placeholder="Min. 6 characters">
                    </div>
                    <div class="form-group">
                        <label>Confirm Password</label>
                        <input type="password" name="confirm" required placeholder="Repeat password">
                    </div>
                </div>
                <button type="submit" class="btn btn-gold btn-full" style="margin-top:8px;">
                    <i class="fa fa-user-plus"></i> Create Account
                </button>
            </form>
            <div class="form-divider">or</div>
            <p style="text-align:center; font-size:14px; color:var(--text-muted);">
                Already have an account? <a href="login.php" style="color:var(--gold-light);">Sign in</a>
            </p>
        </div>
    </div>
</section>
<script>window.SITE_URL = '<?= SITE_URL ?>';</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
