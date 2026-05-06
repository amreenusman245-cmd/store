<?php
require_once __DIR__ . '/../includes/config.php';
header('Content-Type: application/json');

$action    = $_POST['action'] ?? '';
$productId = (int)($_POST['product_id'] ?? 0);
$quantity  = max(1, (int)($_POST['quantity'] ?? 1));

function jsonResponse(bool $success, string $message, array $extra = []): void {
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra));
    exit;
}

if (!$productId) {
    jsonResponse(false, 'Invalid product.');
}

$db = getDB();

switch ($action) {
    case 'add':
        $stmt = $db->prepare("SELECT id, name, price, discount_percent, stock FROM products WHERE id = ? AND is_active = 1");
        $stmt->execute([$productId]);
        $product = $stmt->fetch();
        if (!$product) { jsonResponse(false, 'Product not found.'); }
        if ($product['stock'] < 1) { jsonResponse(false, 'Out of stock.'); }

        $finalPrice = $product['discount_percent'] > 0
            ? getDiscountedPrice($product['price'], $product['discount_percent'])
            : $product['price'];

        if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
        if (isset($_SESSION['cart'][$productId])) {
            $newQty = $_SESSION['cart'][$productId]['quantity'] + $quantity;
            $_SESSION['cart'][$productId]['quantity'] = min($newQty, $product['stock']);
        } else {
            $_SESSION['cart'][$productId] = [
                'product_id' => $productId,
                'name'       => $product['name'],
                'price'      => $finalPrice,
                'orig_price' => $product['price'],
                'quantity'   => min($quantity, $product['stock']),
            ];
        }
        jsonResponse(true, '"' . $product['name'] . '" added to cart!', ['cart_count' => getCartCount()]);

    case 'update':
        if (isset($_SESSION['cart'][$productId])) {
            $_SESSION['cart'][$productId]['quantity'] = $quantity;
        }
        jsonResponse(true, 'Cart updated.', ['cart_count' => getCartCount()]);

    case 'remove':
        unset($_SESSION['cart'][$productId]);
        jsonResponse(true, 'Item removed.', ['cart_count' => getCartCount()]);

    case 'clear':
        $_SESSION['cart'] = [];
        jsonResponse(true, 'Cart cleared.', ['cart_count' => 0]);

    default:
        jsonResponse(false, 'Unknown action.');
}
