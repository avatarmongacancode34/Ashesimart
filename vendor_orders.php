<?php
/**
 * vendor_orders.php — orders placed with this vendor's shop.
 * The vendor moves each order forward: Pending -> Accepted -> Ready -> Completed.
 */

require_once 'includes/auth.php';
require_once 'classes/Shop.php';
require_once 'classes/Order.php';

requireRole('vendor');

$shop = (new Shop())->findByVendor(currentUserId());
if (!$shop) {
    setFlash('info', 'Please create your shop first.');
    redirect('vendor_shop.php');
}

$orderModel = new Order();

// "Mark as ..." button was clicked
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $orderId = (int) ($_POST['order_id'] ?? 0);
    $newStatus = $orderModel->advanceStatus($orderId, $shop['id']); // includes ownership check

    if ($newStatus) {
        setFlash('success', "Order #$orderId is now $newStatus.");
    } else {
        setFlash('danger', 'That order could not be updated.');
    }
    // Redirect after POST so refreshing the page does not submit the form again.
    redirect('vendor_orders.php');
}

$orders = $orderModel->findByShop($shop['id']);

$pageTitle = 'Shop Orders';
require 'includes/header.php';
?>

<h1 class="h3 text-brand mb-3">Orders for <?= e($shop['shop_name']) ?></h1>

<?php if (empty($orders)): ?>
    <div class="alert alert-info">No orders yet.</div>
<?php endif; ?>

<?php foreach ($orders as $order): ?>
    <?php
    $items = $orderModel->getItems($order['id']);
    $next = Order::nextStatus($order['status']);
    ?>
    <div class="card shadow-sm mb-3">
        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <strong>Order #<?= (int) $order['id'] ?></strong>
                &middot; <?= e($order['buyer_name']) ?>
                (<a href="mailto:<?= e($order['buyer_email']) ?>"><?= e($order['buyer_email']) ?></a>)
                <small class="text-muted ms-2"><?= e(date('j M Y, g:ia', strtotime($order['created_at']))) ?></small>
            </div>
            <span class="badge bg-<?= statusBadgeClass($order['status']) ?>"><?= e($order['status']) ?></span>
        </div>

        <ul class="list-group list-group-flush">
            <?php foreach ($items as $item): ?>
                <li class="list-group-item d-flex justify-content-between">
                    <span><?= e($item['product_name']) ?> &times; <?= (int) $item['quantity'] ?></span>
                    <span><?= formatPrice($item['unit_price'] * $item['quantity']) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>

        <div class="card-body d-flex justify-content-between align-items-center">
            <strong>Total: <?= formatPrice($order['total_amount']) ?></strong>
            <?php if ($next): ?>
                <form method="POST" action="vendor_orders.php">
                    <?= csrfField() ?>
                    <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-brand">Mark as <?= e($next) ?></button>
                </form>
            <?php else: ?>
                <span class="text-success">Done</span>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>

<?php require 'includes/footer.php'; ?>
