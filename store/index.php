<?php
require_once __DIR__ . '/includes/config.php';
$pageTitle = 'Luxury Online Store';
$db = getDB();

// Featured products
$featured = $db->query("
    SELECT p.*, c.name as category_name,
    (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_img
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.is_featured = 1 AND p.is_active = 1
    LIMIT 8
")->fetchAll();

// All categories with counts
$categories = $db->query("
    SELECT c.*, COUNT(p.id) as product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
    GROUP BY c.id
")->fetchAll();

$catIcons = ['electronics' => '💻', 'clothing' => '👔', 'home-living' => '🏠', 'sports-outdoors' => '⚽', 'books' => '📚'];
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<!-- Hero -->
<section class="hero">
    <div class="hero-grid"></div>
    <div class="hero-content">
        <div class="hero-left">
            <div class="hero-eyebrow">
                <i class="fa fa-star"></i> New Arrivals 2024
            </div>
            <h1 class="hero-title">
                Discover <em>Curated</em><br>Luxury Goods
            </h1>
            <p class="hero-desc">
                Every item selected for quality, craftsmanship, and design.
                From electronics to fashion — shop with confidence.
            </p>
            <div class="hero-actions">
                <a href="pages/shop.php" class="btn btn-gold btn-lg">
                    <i class="fa fa-shopping-bag"></i> Shop Now
                </a>
                <a href="#featured" class="btn btn-outline btn-lg">
                    <i class="fa fa-arrow-down"></i> Explore
                </a>
            </div>
            <div class="hero-stats">
                <div>
                    <div class="hero-stat-num"><?= $db->query("SELECT COUNT(*) FROM products WHERE is_active=1")->fetchColumn() ?>+</div>
                    <div class="hero-stat-label">Products</div>
                </div>
                <div>
                    <div class="hero-stat-num"><?= $db->query("SELECT COUNT(*) FROM categories")->fetchColumn() ?></div>
                    <div class="hero-stat-label">Categories</div>
                </div>
                <div>
                    <div class="hero-stat-num">24/7</div>
                    <div class="hero-stat-label">Support</div>
                </div>
            </div>
        </div>

        <div class="hero-visual">
            <?php foreach (array_slice($featured, 0, 4) as $i => $p): ?>
            <?php $img = $p['primary_img'] && file_exists(UPLOAD_PATH . $p['primary_img'])
                ? UPLOAD_URL . $p['primary_img']
                : 'https://placehold.co/400x400/16161f/c9a84c?text=' . urlencode($p['name']); ?>
            <div class="hero-card <?= $i === 0 ? 'large' : '' ?>">
                <img src="<?= $img ?>" alt="<?= sanitize($p['name']) ?>">
                <div class="hero-card-info">
                    <div class="hero-card-name"><?= sanitize($p['name']) ?></div>
                    <div class="hero-card-price">
                        <?php if ($p['discount_percent'] > 0): ?>
                            <?= formatPrice(getDiscountedPrice($p['price'], $p['discount_percent'])) ?>
                        <?php else: ?>
                            <?= formatPrice($p['price']) ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Trust Bar -->
<div class="trust-bar">
    <div class="container">
        <div class="trust-grid">
            <div class="trust-item">
                <i class="fa fa-shipping-fast trust-icon"></i>
                <div>
                    <div class="trust-title">Free Shipping</div>
                    <div class="trust-desc">On orders over $100</div>
                </div>
            </div>
            <div class="trust-item">
                <i class="fa fa-shield-alt trust-icon"></i>
                <div>
                    <div class="trust-title">Secure Payment</div>
                    <div class="trust-desc">256-bit SSL encryption</div>
                </div>
            </div>
            <div class="trust-item">
                <i class="fa fa-undo trust-icon"></i>
                <div>
                    <div class="trust-title">Easy Returns</div>
                    <div class="trust-desc">30-day return policy</div>
                </div>
            </div>
            <div class="trust-item">
                <i class="fa fa-headset trust-icon"></i>
                <div>
                    <div class="trust-title">24/7 Support</div>
                    <div class="trust-desc">Expert team available</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Categories -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <div class="section-eyebrow">Browse by</div>
            <h2 class="section-title">Shop Categories</h2>
            <p class="section-desc">Explore our curated collection across every lifestyle</p>
        </div>
        <div class="categories-grid">
            <?php foreach ($categories as $cat): ?>
            <a href="pages/shop.php?category=<?= $cat['slug'] ?>" class="category-card">
                <div class="category-icon"><?= $catIcons[$cat['slug']] ?? '🛍️' ?></div>
                <div class="category-name"><?= sanitize($cat['name']) ?></div>
                <div class="category-count"><?= $cat['product_count'] ?> products</div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured Products -->
<section class="section section-alt" id="featured">
    <div class="container">
        <div class="section-header">
            <div class="section-eyebrow">Hand-picked for you</div>
            <h2 class="section-title">Featured Products</h2>
            <p class="section-desc">Our most loved items — quality guaranteed</p>
        </div>
        <div class="product-grid">
            <?php foreach ($featured as $p):
                $discountedPrice = $p['discount_percent'] > 0 ? getDiscountedPrice($p['price'], $p['discount_percent']) : null;
                $img = $p['primary_img'] && file_exists(UPLOAD_PATH . $p['primary_img'])
                    ? UPLOAD_URL . $p['primary_img']
                    : 'https://placehold.co/400x400/16161f/c9a84c?text=' . urlencode($p['name']);
            ?>
            <div class="product-card">
                <div class="product-card-img">
                    <img src="<?= $img ?>" alt="<?= sanitize($p['name']) ?>" loading="lazy">
                    <?php if ($p['discount_percent'] > 0): ?>
                        <span class="product-badge">-<?= (int)$p['discount_percent'] ?>%</span>
                    <?php endif; ?>
                    <div class="product-card-quick">
                        <a href="pages/product.php?id=<?= $p['id'] ?>" class="btn btn-gold btn-sm">View Details</a>
                        <button class="btn btn-outline btn-sm add-to-cart-btn" data-product-id="<?= $p['id'] ?>">
                            <i class="fa fa-shopping-bag"></i>
                        </button>
                    </div>
                </div>
                <div class="product-card-body">
                    <div class="product-category"><?= sanitize($p['category_name'] ?? '') ?></div>
                    <h3 class="product-name"><?= sanitize($p['name']) ?></h3>
                    <div class="product-price-row">
                        <span class="price-current"><?= formatPrice($discountedPrice ?? $p['price']) ?></span>
                        <?php if ($discountedPrice): ?>
                            <span class="price-original"><?= formatPrice($p['price']) ?></span>
                            <span class="price-savings">Save <?= (int)$p['discount_percent'] ?>%</span>
                        <?php endif; ?>
                    </div>
                    <a href="pages/product.php?id=<?= $p['id'] ?>" class="btn btn-outline btn-sm btn-full">View Details</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div style="text-align:center; margin-top: 40px;">
            <a href="pages/shop.php" class="btn btn-gold btn-lg">View All Products <i class="fa fa-arrow-right"></i></a>
        </div>
    </div>
</section>

<script>window.SITE_URL = '<?= SITE_URL ?>';</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
