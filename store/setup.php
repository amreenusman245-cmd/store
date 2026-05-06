<?php
/**
 * ShopForge Setup & Password Reset Tool
 * ─────────────────────────────────────
 * Run this in your browser ONCE after first deployment:
 *   http://yoursite.com/store/setup.php
 *
 * It will:
 *   1. Test your database connection
 *   2. Generate correct bcrypt hashes at runtime (PHP's own engine)
 *   3. Update / insert the admin and demo user accounts
 *   4. Show you the credentials so you can log in immediately
 *
 * DELETE or rename this file after setup is complete.
 */

require_once __DIR__ . '/includes/config.php';

$results = [];
$error   = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $db = getDB();
        $results[] = ['ok', 'Database connection successful.'];

        $adminPass = 'Admin@123';
        $demoPass  = 'Demo@123';

        // Generate hashes using PHP's own engine — guaranteed to work with password_verify()
        $adminHash = password_hash($adminPass, PASSWORD_BCRYPT, ['cost' => 10]);
        $demoHash  = password_hash($demoPass,  PASSWORD_BCRYPT, ['cost' => 10]);

        // Verify immediately to catch any edge-case issues
        if (!password_verify($adminPass, $adminHash)) throw new Exception('Hash self-test failed for admin password.');
        if (!password_verify($demoPass,  $demoHash))  throw new Exception('Hash self-test failed for demo password.');
        $results[] = ['ok', 'Password hashes generated and self-verified successfully.'];

        // Upsert admin
        $check = $db->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute(['admin@shopforge.com']);
        if ($check->fetch()) {
            $db->prepare("UPDATE users SET password = ?, role = 'admin', name = 'Admin User' WHERE email = ?")
               ->execute([$adminHash, 'admin@shopforge.com']);
            $results[] = ['ok', 'Admin user password updated.'];
        } else {
            $db->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'admin')")
               ->execute(['Admin User', 'admin@shopforge.com', $adminHash]);
            $results[] = ['ok', 'Admin user created.'];
        }

        // Upsert demo customer
        $check->execute(['demo@shopforge.com']);
        if ($check->fetch()) {
            $db->prepare("UPDATE users SET password = ?, role = 'customer', name = 'Demo Customer' WHERE email = ?")
               ->execute([$demoHash, 'demo@shopforge.com']);
            $results[] = ['ok', 'Demo user password updated.'];
        } else {
            $db->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'customer')")
               ->execute(['Demo Customer', 'demo@shopforge.com', $demoHash]);
            $results[] = ['ok', 'Demo user created.'];
        }

        $results[] = ['ok', 'Setup complete! You can now log in with the credentials below.'];

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ShopForge Setup</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: 'Segoe UI', system-ui, sans-serif; background: #0e0e14; color: #e8e6e0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; }
  .card { background: #16161f; border: 1px solid #2a2a3a; border-radius: 16px; padding: 40px; max-width: 560px; width: 100%; }
  .logo { font-size: 28px; font-weight: 700; color: #c9a84c; margin-bottom: 8px; }
  .subtitle { color: #8a8898; font-size: 14px; margin-bottom: 32px; }
  h2 { font-size: 20px; margin-bottom: 20px; }
  .btn { display: inline-flex; align-items: center; gap: 8px; padding: 13px 28px; background: #c9a84c; color: #0e0e14; border: none; border-radius: 8px; font-size: 15px; font-weight: 700; cursor: pointer; width: 100%; justify-content: center; transition: background 0.2s; }
  .btn:hover { background: #e2b96c; }
  .result { margin-top: 24px; display: flex; flex-direction: column; gap: 10px; }
  .result-item { display: flex; gap: 10px; align-items: flex-start; font-size: 14px; padding: 10px 14px; border-radius: 8px; }
  .result-item.ok    { background: rgba(76,175,130,0.1); border: 1px solid rgba(76,175,130,0.3); color: #4caf82; }
  .result-item.error { background: rgba(224,85,85,0.1);  border: 1px solid rgba(224,85,85,0.3);  color: #e05555; }
  .creds { margin-top: 24px; background: #0e0e14; border: 1px solid #2a2a3a; border-radius: 10px; padding: 20px; }
  .creds h3 { font-size: 13px; letter-spacing: 1.5px; text-transform: uppercase; color: #8a8898; margin-bottom: 16px; }
  .cred-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; font-size: 14px; }
  .cred-row:last-child { margin-bottom: 0; }
  .cred-label { color: #8a8898; }
  .cred-val { background: #16161f; padding: 4px 10px; border-radius: 6px; font-family: monospace; font-size: 13px; color: #e2b96c; border: 1px solid #2a2a3a; }
  .warning { margin-top: 20px; background: rgba(224,85,85,0.08); border: 1px solid rgba(224,85,85,0.25); border-radius: 8px; padding: 14px 16px; font-size: 13px; color: #e05555; }
  .links { margin-top: 24px; display: flex; gap: 12px; }
  .link-btn { flex: 1; text-align: center; padding: 10px; border: 1px solid #2a2a3a; border-radius: 8px; font-size: 13px; color: #8a8898; text-decoration: none; transition: all 0.2s; }
  .link-btn:hover { border-color: #c9a84c; color: #e2b96c; }
  .error-box { background: rgba(224,85,85,0.1); border: 1px solid rgba(224,85,85,0.4); border-radius: 8px; padding: 16px; margin-top: 20px; color: #e05555; font-size: 14px; }
  .step-note { font-size: 13px; color: #4a4a5a; margin-bottom: 20px; line-height: 1.6; background: #1e1e2a; border-radius: 8px; padding: 14px 16px; }
  .step-note strong { color: #8a8898; }
</style>
</head>
<body>
<div class="card">
    <div class="logo">⬡ ShopForge</div>
    <div class="subtitle">Setup & Password Reset Tool</div>

    <?php if (empty($results)): ?>
    <h2>First-Time Setup</h2>
    <div class="step-note">
        <strong>What this does:</strong> Generates fresh bcrypt password hashes using <em>your server's PHP engine</em> and saves them directly to the database. This solves any cross-platform hash compatibility issues.
    </div>
    <form method="POST">
        <button type="submit" class="btn">⚡ Run Setup & Fix Passwords</button>
    </form>
    <?php else: ?>

    <div class="result">
        <?php foreach ($results as [$type, $msg]): ?>
        <div class="result-item <?= $type ?>">
            <?= $type === 'ok' ? '✓' : '✗' ?> <?= htmlspecialchars($msg) ?>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if ($error): ?>
    <div class="error-box">⚠ <?= htmlspecialchars($error) ?></div>
    <?php else: ?>

    <div class="creds">
        <h3>Login Credentials</h3>
        <div class="cred-row">
            <span class="cred-label">Admin Email</span>
            <span class="cred-val">admin@shopforge.com</span>
        </div>
        <div class="cred-row">
            <span class="cred-label">Admin Password</span>
            <span class="cred-val">Admin@123</span>
        </div>
        <div style="height:1px; background:#2a2a3a; margin:14px 0;"></div>
        <div class="cred-row">
            <span class="cred-label">Demo Email</span>
            <span class="cred-val">demo@shopforge.com</span>
        </div>
        <div class="cred-row">
            <span class="cred-label">Demo Password</span>
            <span class="cred-val">Demo@123</span>
        </div>
    </div>

    <div class="links">
        <a href="pages/login.php" class="link-btn">→ Customer Login</a>
        <a href="admin/index.php" class="link-btn">→ Admin Dashboard</a>
    </div>

    <div class="warning">
        🔒 <strong>Security:</strong> Delete or rename <code>setup.php</code> after logging in successfully.
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>
