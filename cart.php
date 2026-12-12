<?php
/**
 * cart.php — shows the buyer's cart.
 * PHP prints the table; JavaScript (app.js) updates quantities and removes
 * items through api/cart.php without reloading the page.
 */

require_once 'includes/auth.php';
require_once 'classes/Product.php';

requireRole('buyer');

$productModel = new Product();
$cart = $productModel->getCartItems($_SESSION['cart'] ?? []);

$pageTitle = 'Your Cart';
require 'includes/header.php';
?>

<h1 class="h3 text-brand mb-3">Your cart</h1>

<?php if (empty($cart['items'])): ?>
    <div class="alert alert-info">Your cart is empty. <a href="index.php">Start shopping</a>.</div>
<?php else: ?>
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table align-middle" id="cart-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Shop</th>
                            <th>Price</th>
                            <th style="width: 110px;">Qty</th>
                            <th>Total</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart['items'] as $item): ?>
                            <tr id="cart-row-<?= (int) $item['id'] ?>">
                                <td>
                                    <img src="<?= e(imageOrPlaceholder($item['image_path'])) ?>" alt="" class="thumb me-2">
                                    <?= e($item['name']) ?>
                                </td>
                                <td><?= e($item['shop_name']) ?></td>
                                <td><?= formatPrice($item['unit_price']) ?></td>
                                <td>
                                    <input type="number" class="form-control form-control-sm cart-qty"
                                           data-product-id="<?= (int) $item['id'] ?>"
                                           value="<?= (int) $item['quantity'] ?>"
                                           min="1" max="<?= (int) $item['stock'] ?>">
                                </td>
                                <td id="line-total-<?= (int) $item['id'] ?>"><?= formatPrice($item['line_total']) ?></td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-danger cart-remove"
                                            data-product-id="<?= (int) $item['id'] ?>">Remove</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center">
                <a href="index.php" class="btn btn-outline-secondary">Continue shopping</a>
                <div class="text-end">
                    <div class="fs-5 mb-2">Total: <strong id="cart-total"><?= formatPrice($cart['total']) ?></strong></div>
                    <a href="checkout.php" class="btn btn-brand">Proceed to checkout</a>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
