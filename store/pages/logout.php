<?php
require_once __DIR__ . '/../includes/config.php';
session_destroy();
session_start();
setFlash('info', 'You have been logged out.');
header('Location: ' . SITE_URL . '/index.php');
exit;
