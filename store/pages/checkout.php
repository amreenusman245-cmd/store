<?php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'Checkout';

// Handle Buy Now
if (isset($_GET['buy_now'])) {
    $pid = (int)$_GET['buy_now'];
    $db = getDB();
    $p = $db->prepare("SELECT id, name, price, discount_percent, stock FROM products WHERE id = ? AND is_active = 1");
    $p->execute([$pid]);
    $p = $p->fetch();
    if ($p && $p['stock'] > 0) {
        $price = $p['discount_percent'] > 0 ? getDiscountedPrice($p['price'], $p['discount_percent']) : $p['price'];
        $_SESSION['cart'][$pid] = ['product_id' => $pid, 'name' => $p['name'], 'price' => $price, 'orig_price' => $p['price'], 'quantity' => 1];
    }
}

$cart = $_SESSION['cart'] ?? [];
if (empty($cart)) { redirect(SITE_URL . '/pages/cart.php'); }

$subtotal = getCartTotal();
$shipping = $subtotal >= 100 ? 0 : 9.99;
$total = $subtotal + $shipping;

// Process Order
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $notes   = trim($_POST['notes'] ?? '');

    if (!$name)  $errors[] = 'Full name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required.';
    if (!$address) $errors[] = 'Shipping address is required.';

    if (empty($errors)) {
        $db = getDB();
        $orderNum = generateOrderNumber();
        $userId = $_SESSION['user_id'] ?? null;

        $stmt = $db->prepare("INSERT INTO orders (user_id, order_number, subtotal, shipping_cost, total, shipping_name, shipping_email, shipping_phone, shipping_address, notes) VALUES (?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$userId, $orderNum, $subtotal, $shipping, $total, $name, $email, $phone, $address, $notes]);
        $orderId = $db->lastInsertId();

        foreach ($cart as $item) {
            $stmt2 = $db->prepare("INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity, line_total) VALUES (?,?,?,?,?,?)");
            $stmt2->execute([$orderId, $item['product_id'], $item['name'], $item['price'], $item['quantity'], $item['price'] * $item['quantity']]);
            $db->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock > 0")->execute([$item['quantity'], $item['product_id']]);
        }

        $_SESSION['cart'] = [];
        setFlash('success', "Order #$orderNum placed successfully!");
        redirect(SITE_URL . '/pages/order_success.php?order=' . urlencode($orderNum));
    }
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="page-hero">
    <div class="container">
        <h1>Checkout</h1>
        <p>Secure & encrypted payment</p>
    </div>
</div>

<section class="section">
    <div class="container">
        <?php if (!empty($errors)): ?>
        <div style="background:rgba(224,85,85,0.1); border:1px solid var(--red); border-radius:var(--radius); padding:16px; margin-bottom:24px; max-width:680px; margin-left:auto; margin-right:auto;">
            <?php foreach ($errors as $e): ?>
                <p style="color:var(--red); font-size:14px;"><i class="fa fa-exclamation-circle"></i> <?= sanitize($e) ?></p>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <form method="POST" class="checkout-layout">
            <!-- Shipping Info -->
            <div>
                <div class="form-section">
                    <h3><i class="fa fa-map-marker-alt"></i> Shipping Information</h3>
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="name" required value="<?= sanitize($_SESSION['user_name'] ?? '') ?>" placeholder="John Doe">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Email *</label>
                            <input type="email" name="email" required value="<?= sanitize($_SESSION['user_email'] ?? '') ?>" placeholder="you@example.com">
                        </div>
                        <div class="form-group">
                            <label>Phone</label>
                            <input type="tel" name="phone" placeholder="+1 234 567 8900">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Shipping Address *</label>
                        <textarea name="address" required rows="3" placeholder="123 Main Street, City, State, ZIP, Country"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Order Notes (optional)</label>
                        <textarea name="notes" rows="2" placeholder="Any special instructions?"></textarea>
                    </div>
                </div>

                <div class="form-section">
                    <h3><i class="fa fa-credit-card"></i> Payment (Demo)</h3>
                    <p style="color:var(--text-muted); font-size:13px; margin-bottom:16px;">This is a demo store. No real payment is processed.</p>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Card Number</label>
                            <input type="text" placeholder="4242 4242 4242 4242" maxlength="19">
                        </div>
                        <div class="form-group">
                            <label>Name on Card</label>
                            <input type="text" placeholder="John Doe">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Expiry</label>
                            <input type="text" placeholder="MM / YY" maxlength="7">
                        </div>
                        <div class="form-group">
                            <label>CVV</label>
                            <input type="text" placeholder="123" maxlength="4">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Summary -->
            <div class="cart-summary" style="position:sticky; top:90px;">
                <h3>Order Summary</h3>
                <?php foreach ($cart as $item): ?>
                <div style="display:flex; justify-content:space-between; font-size:13px; margin-bottom:10px; color:var(--text-muted);">
                    <span><?= sanitize($item['name']) ?> × <?= $item['quantity'] ?></span>
                    <span><?= formatPrice($item['price'] * $item['quantity']) ?></span>
                </div>
                <?php endforeach; ?>
                <hr style="border-color:var(--border); margin:14px 0;">
                <div class="summary-row">
                    <span>Subtotal</span>
                    <span><?= formatPrice($subtotal) ?></span>
                </div>
                <div class="summary-row">
                    <span>Shipping</span>
                    <span><?= $shipping === 0 ? '<span style="color:var(--green)">FREE</span>' : formatPrice($shipping) ?></span>
                </div>
                <div class="summary-row total">
                    <span>Total</span>
                    <span class="price-current"><?= formatPrice($total) ?></span>
                </div>
                <button type="submit" class="btn btn-gold btn-full btn-lg" style="margin-top:20px;">
                    <i class="fa fa-lock"></i> Place Order
                </button>
                <p style="font-size:11px; color:var(--text-faint); text-align:center; margin-top:12px;">
                    <i class="fa fa-shield-alt"></i> Secured with 256-bit SSL encryption
                </p>
            </div>
        </form>
    </div>
</section>

<script>window.SITE_URL = '<?= SITE_URL ?>';</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
