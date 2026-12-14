<?php
/**
 * api/cart.php — JSON endpoint for the AJAX cart.
 *
 * The cart is stored in the session: $_SESSION['cart'] = [product_id => quantity]
 *
 * JavaScript sends a POST request with a JSON body, for example:
 *     {"action": "add",    "product_id": 3, "quantity": 1, "csrf_token": "..."}
 *     {"action": "update", "product_id": 3, "quantity": 4, "csrf_token": "..."}
 *     {"action": "remove", "product_id": 3,                 "csrf_token": "..."}
 *
 * It always answers with JSON, for example:
 *     {"success": true, "message": "Added to cart.", "cartCount": 3, "cartTotal": 45.0, "lineTotal": 30.0}
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../classes/Product.php';

header('Content-Type: application/json');

/**
 * Send a JSON answer and stop.
 */
function sendJson($data, $statusCode = 200)
{
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

// Only logged-in buyers can use the cart.
if (currentRole() !== 'buyer') {
    sendJson(['success' => false, 'message' => 'Please log in as a buyer to use the cart.'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson(['success' => false, 'message' => 'Only POST requests are allowed.'], 405);
}

// Read the JSON body and turn it into a PHP array.
$input = json_decode(file_get_contents('php://input'), true);

// CSRF check: the token comes from the <meta name="csrf-token"> tag on the page.
if (!is_array($input) || !verifyCsrf($input['csrf_token'] ?? '')) {
    sendJson(['success' => false, 'message' => 'Invalid request. Please refresh the page.'], 403);
}

$action    = $input['action'] ?? '';
$productId = (int) ($input['product_id'] ?? 0);
$quantity  = (int) ($input['quantity'] ?? 1);

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$productModel = new Product();
$message = '';

if ($action === 'remove') {
    unset($_SESSION['cart'][$productId]);
    $message = 'Item removed.';

} elseif ($action === 'add' || $action === 'update') {
    $product = $productModel->findAvailableById($productId);
    if (!$product) {
        sendJson(['success' => false, 'message' => 'This product is no longer available.'], 404);
    }

    // "add" increases the current amount; "update" sets an exact amount.
    $currentQty = $_SESSION['cart'][$productId] ?? 0;
    $newQty = ($action === 'add') ? $currentQty + $quantity : $quantity;

    if ($newQty < 1) {
        sendJson(['success' => false, 'message' => 'Quantity must be at least 1.'], 400);
    }
    if ($newQty > $product['stock']) {
        sendJson(['success' => false, 'message' => 'Sorry, only ' . $product['stock'] . ' left in stock.'], 400);
    }

    $_SESSION['cart'][$productId] = $newQty;
    $message = ($action === 'add') ? $product['name'] . ' added to cart.' : 'Cart updated.';

} else {
    sendJson(['success' => false, 'message' => 'Unknown action.'], 400);
}

// Work out the new totals to send back to the page.
$details = $productModel->getCartItems($_SESSION['cart']);
$lineTotal = 0;
foreach ($details['items'] as $item) {
    if ($item['id'] == $productId) {
        $lineTotal = $item['line_total'];
    }
}

sendJson([
    'success'   => true,
    'message'   => $message,
    'cartCount' => cartCount(),
    'cartTotal' => $details['total'],
    'lineTotal' => $lineTotal,
]);
