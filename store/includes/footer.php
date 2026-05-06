<footer class="site-footer">
    <div class="footer-grid">
        <div class="footer-brand">
            <div class="footer-logo">
                <span class="logo-icon">⬡</span>
                <span class="logo-text"><?= SITE_NAME ?></span>
            </div>
            <p>Curated quality for the discerning buyer. Every product, meticulously selected.</p>
            <div class="social-links">
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-pinterest"></i></a>
            </div>
        </div>
        <div class="footer-col">
            <h4>Shop</h4>
            <ul>
                <?php
                $db = getDB();
                $cats = $db->query("SELECT name, slug FROM categories")->fetchAll();
                foreach ($cats as $cat): ?>
                    <li><a href="<?= SITE_URL ?>/pages/shop.php?category=<?= $cat['slug'] ?>"><?= sanitize($cat['name']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div class="footer-col">
            <h4>Account</h4>
            <ul>
                <li><a href="<?= SITE_URL ?>/pages/login.php">Login</a></li>
                <li><a href="<?= SITE_URL ?>/pages/register.php">Register</a></li>
                <li><a href="<?= SITE_URL ?>/pages/cart.php">Cart</a></li>
                <li><a href="<?= SITE_URL ?>/pages/account.php">My Orders</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4>Info</h4>
            <ul>
                <li><a href="#">About Us</a></li>
                <li><a href="#">Shipping Policy</a></li>
                <li><a href="#">Returns</a></li>
                <li><a href="#">Contact</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; <?= date('Y') ?> <?= SITE_NAME ?>. Crafted with precision.</p>
        <p>Powered by PHP & MySQL</p>
    </div>
</footer>

<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>
