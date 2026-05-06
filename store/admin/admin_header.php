<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? sanitize($pageTitle) . ' — ' : '' ?>Admin | <?= SITE_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css">
</head>
<body>
<?php $flash = getFlash(); ?>
<?php if ($flash): ?>
<div class="flash-banner flash-<?= $flash['type'] ?>" id="flashBanner">
    <span><?= sanitize($flash['message']) ?></span>
    <button onclick="document.getElementById('flashBanner').remove()"><i class="fa fa-times"></i></button>
</div>
<?php endif; ?>
<div class="admin-layout">
<aside class="admin-sidebar">
    <div class="admin-sidebar-brand">
        <a href="<?= SITE_URL ?>" class="logo">
            <span class="logo-icon">⬡</span>
            <span class="logo-text"><?= SITE_NAME ?></span>
        </a>
        <div style="font-size:11px; color:var(--text-faint); margin-top:6px; text-transform:uppercase; letter-spacing:1px;">Admin Panel</div>
    </div>
    <nav class="admin-nav">
        <?php
        $currentFile = basename($_SERVER['PHP_SELF']);
        $navItems = [
            ['index.php',    'fa-chart-bar',   'Dashboard'],
            ['products.php', 'fa-box',         'Products'],
            ['add_product.php','fa-plus-circle','Add Product'],
            ['categories.php','fa-tags',       'Categories'],
            ['orders.php',   'fa-shopping-cart','Orders'],
            ['users.php',    'fa-users',       'Users'],
        ];
        foreach ($navItems as [$file, $icon, $label]):
        ?>
        <a href="<?= $file ?>" class="<?= $currentFile === $file ? 'active' : '' ?>">
            <i class="fa <?= $icon ?>"></i> <?= $label ?>
        </a>
        <?php endforeach; ?>
        <hr style="border-color:var(--border); margin:12px 16px;">
        <a href="<?= SITE_URL ?>/index.php">
            <i class="fa fa-store"></i> View Store
        </a>
        <a href="<?= SITE_URL ?>/pages/logout.php">
            <i class="fa fa-sign-out-alt"></i> Logout
        </a>
    </nav>
</aside>
<main class="admin-content">
