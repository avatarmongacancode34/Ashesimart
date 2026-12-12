<?php
/**
 * checkout.php
 *   GET  -> show an order summary, grouped by shop
 *   POST -> place the orders, empty the cart, go to "My Orders"
 *
 * There is no online payment. After ordering, the buyer contacts each
 * vendor (links are on orders.php) to arrange payment and pickup.
 */

require_once 'includes/auth.php';
require_once 'classes/Product.php';
require_once 'classes/Order.php';

requireRole('buyer');

$productModel = new Product();
$cart = $productModel->getCartItems($_SESSION['cart'] ?? []);

if (empty($cart['items'])) {
    setFlash('info', 'Your cart is empty.');
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $orderModel = new Order();
    try {
        $orderCount = $orderModel->createFromCart(currentUserId(), $cart['items']);
        $_SESSION['cart'] = []; // empty the cart
        setFlash('success', "Order placed! ($orderCount order(s)). Contact the vendor(s) below to arrange payment and pickup.");
        redirect('orders.php');
    } catch (PDOException $e) {
        // A database error: log the details, show a general message.
        error_log('Checkout failed: ' . $e->getMessage());
        setFlash('danger', 'Something went wrong while placing your order. Please try again.');
        redirect('cart.php');
    } catch (Exception $e) {
        // Our own friendly messages, e.g. "not enough stock".
        setFlash('danger', $e->getMessage());
        redirect('cart.php');
    }
}

// Group items by shop name, just for showing the summary.
$itemsByShop = [];
foreach ($cart['items'] as $item) {
    $itemsByShop[$item['shop_name']][] = $item;
}

$pageTitle = 'Checkout';
require 'includes/header.php';
?>

<h1 class="h3 text-brand mb-3">Checkout</h1>

<div class="alert alert-info">
    <strong>How payment works:</strong> Ashesimart does not take payments.
    After you place your order, contact each vendor on WhatsApp, Instagram or Snapchat
    to pay and arrange pickup. You will find their links on your <em>My Orders</em> page.
</div>

<?php foreach ($itemsByShop as $shopName => $items): ?>
    <div class="card shadow-sm mb-3">
        <div class="card-header bg-white fw-bold"><?= e($shopName) ?></div>
        <ul class="list-group list-group-flush">
            <?php foreach ($items as $item): ?>
                <li class="list-group-item d-flex justify-content-between">
                    <span><?= e($item['name']) ?> &times; <?= (int) $item['quantity'] ?></span>
                    <span><?= formatPrice($item['line_total']) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endforeach; ?>

<div class="d-flex justify-content-between align-items-center">
    <a href="cart.php" class="btn btn-outline-secondary">Back to cart</a>
    <form method="POST" action="checkout.php" class="text-end">
        <?= csrfField() ?>
        <div class="fs-5 mb-2">Total: <strong><?= formatPrice($cart['total']) ?></strong></div>
        <button type="submit" class="btn btn-brand">Place order</button>
    </form>
</div>

<?php require 'includes/footer.php'; ?>
