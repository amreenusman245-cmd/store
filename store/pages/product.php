<?php
require_once __DIR__ . '/../includes/config.php';
$db = getDB();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { redirect(SITE_URL . '/pages/shop.php'); }

$stmt = $db->prepare("
    SELECT p.*, c.name as category_name, c.slug as category_slug
    FROM products p LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.id = ? AND p.is_active = 1
");
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) { redirect(SITE_URL . '/pages/shop.php'); }

// All images for this product
$images = $db->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC");
$images->execute([$id]);
$images = $images->fetchAll();

// Related products
$related = $db->prepare("
    SELECT p.*, (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_img
    FROM products p WHERE p.category_id = ? AND p.id != ? AND p.is_active = 1 LIMIT 4
");
$related->execute([$product['category_id'], $id]);
$related = $related->fetchAll();

$discountedPrice = $product['discount_percent'] > 0 ? getDiscountedPrice($product['price'], $product['discount_percent']) : null;
$savings = $discountedPrice ? $product['price'] - $discountedPrice : 0;
$pageTitle = $product['name'];

$primaryImg = count($images) > 0 && file_exists(UPLOAD_PATH . $images[0]['image_path'])
    ? UPLOAD_URL . $images[0]['image_path']
    : 'https://placehold.co/600x600/16161f/c9a84c?text=' . urlencode($product['name']);
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<section class="section">
    <div class="container">
        <!-- Breadcrumb -->
        <div class="breadcrumb">
            <a href="<?= SITE_URL ?>">Home</a>
            <i class="fa fa-chevron-right"></i>
            <a href="<?= SITE_URL ?>/pages/shop.php">Shop</a>
            <?php if ($product['category_name']): ?>
            <i class="fa fa-chevron-right"></i>
            <a href="<?= SITE_URL ?>/pages/shop.php?category=<?= $product['category_slug'] ?>"><?= sanitize($product['category_name']) ?></a>
            <?php endif; ?>
            <i class="fa fa-chevron-right"></i>
            <span><?= sanitize($product['name']) ?></span>
        </div>

        <div class="product-detail">
            <!-- Image Gallery -->
            <div class="gallery-section">
                <div class="gallery-main">
                    <img id="galleryMain" src="<?= $primaryImg ?>" alt="<?= sanitize($product['name']) ?>">
                </div>
                <?php if (count($images) > 1): ?>
                <div class="gallery-thumbs">
                    <?php foreach ($images as $i => $img):
                        $src = file_exists(UPLOAD_PATH . $img['image_path'])
                            ? UPLOAD_URL . $img['image_path']
                            : 'https://placehold.co/100x100/16161f/c9a84c?text=img';
                    ?>
                    <div class="gallery-thumb <?= $i===0 ? 'active' : '' ?>" data-src="<?= $src ?>">
                        <img src="<?= $src ?>" alt="<?= sanitize($img['alt_text'] ?? $product['name']) ?>">
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Product Info -->
            <div class="product-detail-info">
                <div class="product-category"><?= sanitize($product['category_name'] ?? '') ?></div>
                <h1 class="product-detail-name"><?= sanitize($product['name']) ?></h1>

                <div class="product-detail-price product-price-row">
                    <span class="price-current"><?= formatPrice($discountedPrice ?? $product['price']) ?></span>
                    <?php if ($discountedPrice): ?>
                        <span class="price-original"><?= formatPrice($product['price']) ?></span>
                        <span class="price-savings">Save <?= formatPrice($savings) ?> (<?= (int)$product['discount_percent'] ?>% off)</span>
                    <?php endif; ?>
                </div>

                <?php if ($product['stock'] > 0): ?>
                    <p style="color: var(--green); font-size: 13px; margin-bottom: 20px;">
                        <i class="fa fa-check-circle"></i> In Stock (<?= $product['stock'] ?> available)
                    </p>
                <?php else: ?>
                    <p style="color: var(--red); font-size: 13px; margin-bottom: 20px;">
                        <i class="fa fa-times-circle"></i> Out of Stock
                    </p>
                <?php endif; ?>

                <p class="product-desc"><?= nl2br(sanitize($product['description'])) ?></p>

                <?php if ($product['stock'] > 0): ?>
                <div class="qty-row">
                    <label style="margin:0;">Qty:</label>
                    <div class="qty-control">
                        <button type="button" class="qty-btn" data-action="dec">−</button>
                        <input type="number" class="qty-input" value="1" min="1" max="<?= $product['stock'] ?>">
                        <button type="button" class="qty-btn" data-action="inc">+</button>
                    </div>
                </div>
                <div class="detail-actions">
                    <button class="btn btn-gold add-to-cart-btn" data-product-id="<?= $product['id'] ?>">
                        <i class="fa fa-shopping-bag"></i> Add to Cart
                    </button>
                    <a href="<?= SITE_URL ?>/pages/checkout.php?buy_now=<?= $product['id'] ?>" class="btn btn-outline">
                        <i class="fa fa-bolt"></i> Buy Now
                    </a>
                </div>
                <?php endif; ?>

                <div style="margin-top:28px; padding-top:24px; border-top:1px solid var(--border); display:flex; gap:24px; font-size:13px; color:var(--text-muted);">
                    <span><i class="fa fa-shipping-fast" style="color:var(--gold);"></i> Free shipping over $100</span>
                    <span><i class="fa fa-undo" style="color:var(--gold);"></i> 30-day returns</span>
                    <span><i class="fa fa-shield-alt" style="color:var(--gold);"></i> Secure checkout</span>
                </div>
            </div>
        </div>

        <!-- Related Products -->
        <?php if (!empty($related)): ?>
        <div style="margin-top: 80px;">
            <h2 class="section-title" style="margin-bottom:32px;">Related Products</h2>
            <div class="product-grid">
                <?php foreach ($related as $r):
                    $rDisc = $r['discount_percent'] > 0 ? getDiscountedPrice($r['price'], $r['discount_percent']) : null;
                    $rImg = $r['primary_img'] && file_exists(UPLOAD_PATH . $r['primary_img'])
                        ? UPLOAD_URL . $r['primary_img']
                        : 'https://placehold.co/400x400/16161f/c9a84c?text=' . urlencode($r['name']);
                ?>
                <div class="product-card">
                    <div class="product-card-img">
                        <img src="<?= $rImg ?>" alt="<?= sanitize($r['name']) ?>" loading="lazy">
                        <?php if ($r['discount_percent'] > 0): ?>
                            <span class="product-badge">-<?= (int)$r['discount_percent'] ?>%</span>
                        <?php endif; ?>
                        <div class="product-card-quick">
                            <a href="product.php?id=<?= $r['id'] ?>" class="btn btn-gold btn-sm">View</a>
                        </div>
                    </div>
                    <div class="product-card-body">
                        <h3 class="product-name"><?= sanitize($r['name']) ?></h3>
                        <div class="product-price-row">
                            <span class="price-current"><?= formatPrice($rDisc ?? $r['price']) ?></span>
                            <?php if ($rDisc): ?>
                                <span class="price-original"><?= formatPrice($r['price']) ?></span>
                            <?php endif; ?>
                        </div>
                        <a href="product.php?id=<?= $r['id'] ?>" class="btn btn-outline btn-sm btn-full">View Details</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<script>window.SITE_URL = '<?= SITE_URL ?>';</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
