<?php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'Shopping Cart';
$cart = $_SESSION['cart'] ?? [];
$subtotal = getCartTotal();
$shipping = $subtotal >= 100 ? 0 : 9.99;
$total = $subtotal + $shipping;
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="page-hero">
    <div class="container">
        <h1>Shopping Cart</h1>
        <p><?= getCartCount() ?> item<?= getCartCount() !== 1 ? 's' : '' ?> in your cart</p>
    </div>
</div>

<section class="section">
    <div class="container">
        <?php if (empty($cart)): ?>
        <div class="empty-state">
            <div class="empty-state-icon"><i class="fa fa-shopping-bag"></i></div>
            <h3>Your Cart is Empty</h3>
            <p>Looks like you haven't added anything yet.</p>
            <a href="shop.php" class="btn btn-gold" style="margin-top:20px;">Start Shopping</a>
        </div>
        <?php else: ?>
        <div class="cart-layout">
            <!-- Cart Items -->
            <div>
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                    <h2 style="font-family:var(--font-serif); font-size:22px;">Your Items</h2>
                    <button onclick="cartAction('clear',0,0).then(()=>location.reload())" class="btn btn-ghost btn-sm">
                        <i class="fa fa-trash"></i> Clear Cart
                    </button>
                </div>
                <?php foreach ($cart as $pid => $item): ?>
                <?php
                $db = getDB();
                $imgStmt = $db->prepare("SELECT image_path FROM product_images WHERE product_id = ? AND is_primary = 1 LIMIT 1");
                $imgStmt->execute([$pid]);
                $imgPath = $imgStmt->fetchColumn();
                $imgSrc = $imgPath && file_exists(UPLOAD_PATH . $imgPath)
                    ? UPLOAD_URL . $imgPath
                    : 'https://placehold.co/90x90/16161f/c9a84c?text=img';
                ?>
                <div class="cart-item">
                    <img src="<?= $imgSrc ?>" alt="<?= sanitize($item['name']) ?>" class="cart-item-img">
                    <div>
                        <div class="cart-item-name"><?= sanitize($item['name']) ?></div>
                        <div class="cart-item-price"><?= formatPrice($item['price']) ?> each</div>
                        <div class="qty-control" style="margin-top:10px;">
                            <button type="button" class="qty-btn" onclick="
                                var inp=this.nextElementSibling;
                                inp.value=Math.max(1,parseInt(inp.value)-1);
                                cartAction('update',<?= $pid ?>,inp.value).then(()=>location.reload());
                            ">−</button>
                            <input type="number" class="qty-input cart-qty-input" value="<?= $item['quantity'] ?>" min="1" max="99" data-product-id="<?= $pid ?>" style="width:50px;">
                            <button type="button" class="qty-btn" onclick="
                                var inp=this.previousElementSibling;
                                inp.value=Math.min(99,parseInt(inp.value)+1);
                                cartAction('update',<?= $pid ?>,inp.value).then(()=>location.reload());
                            ">+</button>
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:18px; font-weight:600; color:var(--gold-light); margin-bottom:8px;">
                            <?= formatPrice($item['price'] * $item['quantity']) ?>
                        </div>
                        <button class="cart-item-remove" onclick="removeFromCart(<?= $pid ?>)">
                            <i class="fa fa-trash"></i>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Order Summary -->
            <div class="cart-summary">
                <h3>Order Summary</h3>
                <div class="summary-row">
                    <span>Subtotal (<?= getCartCount() ?> items)</span>
                    <span><?= formatPrice($subtotal) ?></span>
                </div>
                <div class="summary-row">
                    <span>Shipping</span>
                    <span><?= $shipping === 0 ? '<span style="color:var(--green)">FREE</span>' : formatPrice($shipping) ?></span>
                </div>
                <?php if ($subtotal < 100): ?>
                <p style="font-size:12px; color:var(--text-muted); margin-bottom:12px;">
                    Add <?= formatPrice(100 - $subtotal) ?> more for free shipping!
                </p>
                <?php endif; ?>
                <div class="summary-row total">
                    <span>Total</span>
                    <span class="price-current"><?= formatPrice($total) ?></span>
                </div>
                <a href="<?= SITE_URL ?>/pages/checkout.php" class="btn btn-gold btn-full btn-lg" style="margin-top:20px;">
                    <i class="fa fa-lock"></i> Proceed to Checkout
                </a>
                <a href="shop.php" class="btn btn-ghost btn-full btn-sm" style="margin-top:10px;">
                    <i class="fa fa-arrow-left"></i> Continue Shopping
                </a>
                <div style="margin-top:20px; padding-top:20px; border-top:1px solid var(--border); display:flex; justify-content:center; gap:16px; font-size:20px; color:var(--text-faint);">
                    <i class="fab fa-cc-visa"></i>
                    <i class="fab fa-cc-mastercard"></i>
                    <i class="fab fa-cc-paypal"></i>
                    <i class="fab fa-cc-stripe"></i>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<script>window.SITE_URL = '<?= SITE_URL ?>';</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
