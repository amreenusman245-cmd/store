<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? sanitize($pageTitle) . ' — ' : '' ?><?= SITE_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>

<?php $flash = getFlash(); ?>
<?php if ($flash): ?>
<div class="flash-banner flash-<?= $flash['type'] ?>" id="flashBanner">
    <span><?= sanitize($flash['message']) ?></span>
    <button onclick="document.getElementById('flashBanner').remove()"><i class="fa fa-times"></i></button>
</div>
<?php endif; ?>

<header class="site-header">
    <div class="header-inner">
        <a href="<?= SITE_URL ?>/index.php" class="logo">
            <span class="logo-icon">⬡</span>
            <span class="logo-text"><?= SITE_NAME ?></span>
        </a>

        <nav class="main-nav">
            <a href="<?= SITE_URL ?>/index.php">Home</a>
            <a href="<?= SITE_URL ?>/pages/shop.php">Shop</a>
            <?php
            $db = getDB();
            $cats = $db->query("SELECT name, slug FROM categories LIMIT 5")->fetchAll();
            foreach ($cats as $cat): ?>
                <a href="<?= SITE_URL ?>/pages/shop.php?category=<?= $cat['slug'] ?>"><?= sanitize($cat['name']) ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="header-actions">
            <?php if (isLoggedIn()): ?>
                <a href="<?= SITE_URL ?>/pages/account.php" class="icon-btn" title="My Account">
                    <i class="fa fa-user"></i>
                </a>
                <?php if (isAdmin()): ?>
                    <a href="<?= SITE_URL ?>/admin/index.php" class="icon-btn admin-btn" title="Admin">
                        <i class="fa fa-cog"></i>
                    </a>
                <?php endif; ?>
                <a href="<?= SITE_URL ?>/pages/logout.php" class="icon-btn" title="Logout">
                    <i class="fa fa-sign-out-alt"></i>
                </a>
            <?php else: ?>
                <a href="<?= SITE_URL ?>/pages/login.php" class="icon-btn" title="Login">
                    <i class="fa fa-user"></i>
                </a>
            <?php endif; ?>
            <a href="<?= SITE_URL ?>/pages/cart.php" class="icon-btn cart-btn" title="Cart">
                <i class="fa fa-shopping-bag"></i>
                <?php $count = getCartCount(); ?>
                <?php if ($count > 0): ?>
                    <span class="cart-badge"><?= $count ?></span>
                <?php endif; ?>
            </a>
            <button class="mobile-menu-btn" id="mobileMenuBtn">
                <i class="fa fa-bars"></i>
            </button>
        </div>
    </div>
    <div class="mobile-nav" id="mobileNav">
        <a href="<?= SITE_URL ?>/index.php">Home</a>
        <a href="<?= SITE_URL ?>/pages/shop.php">Shop</a>
        <?php foreach ($cats as $cat): ?>
            <a href="<?= SITE_URL ?>/pages/shop.php?category=<?= $cat['slug'] ?>"><?= sanitize($cat['name']) ?></a>
        <?php endforeach; ?>
        <?php if (isLoggedIn()): ?>
            <a href="<?= SITE_URL ?>/pages/account.php">My Account</a>
            <a href="<?= SITE_URL ?>/pages/logout.php">Logout</a>
        <?php else: ?>
            <a href="<?= SITE_URL ?>/pages/login.php">Login / Register</a>
        <?php endif; ?>
    </div>
</header>
<div class="header-spacer"></div>
