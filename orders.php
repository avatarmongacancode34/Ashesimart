<?php
/**
 * orders.php — the buyer's order history, with links to contact each vendor.
 */

require_once 'includes/auth.php';
require_once 'classes/Order.php';
require_once 'classes/Shop.php';

requireRole('buyer');

$orderModel = new Order();
$orders = $orderModel->findByBuyer(currentUserId()); // only THIS buyer's orders

$pageTitle = 'My Orders';
require 'includes/header.php';
?>

<h1 class="h3 text-brand mb-3">My orders</h1>

<?php if (empty($orders)): ?>
    <div class="alert alert-info">You have not placed any orders yet. <a href="index.php">Start shopping</a>.</div>
<?php endif; ?>

<?php foreach ($orders as $order): ?>
    <?php $items = $orderModel->getItems($order['id']); ?>
    <div class="card shadow-sm mb-3">
        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <strong>Order #<?= (int) $order['id'] ?></strong> &middot; <?= e($order['shop_name']) ?>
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

        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <span class="me-2">Contact vendor:</span>
                <?php foreach (Shop::contactLinks($order) as $label => $url): ?>
                    <!-- rel="noopener" stops the opened site from controlling this tab -->
                    <a href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer"
                       class="btn btn-sm btn-outline-brand"><?= e($label) ?></a>
                <?php endforeach; ?>
            </div>
            <strong>Total: <?= formatPrice($order['total_amount']) ?></strong>
        </div>
    </div>
<?php endforeach; ?>

<?php require 'includes/footer.php'; ?>
