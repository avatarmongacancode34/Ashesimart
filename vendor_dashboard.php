<?php
/**
 * vendor_dashboard.php — the vendor's home page: shop status and product list.
 */

require_once 'includes/auth.php';
require_once 'classes/Shop.php';
require_once 'classes/Product.php';

requireRole('vendor');

$shopModel = new Shop();
$shop = $shopModel->findByVendor(currentUserId());

// A vendor must create a shop before they can do anything else.
if (!$shop) {
    setFlash('info', 'Please create your shop first.');
    redirect('vendor_shop.php');
}

$productModel = new Product();
$products = $productModel->findByShop($shop['id']);

$pageTitle = 'Vendor Dashboard';
require 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h3 text-brand mb-0"><?= e($shop['shop_name']) ?></h1>
    <div>
        <a href="vendor_shop.php" class="btn btn-outline-brand btn-sm">Edit shop</a>
        <a href="vendor_orders.php" class="btn btn-outline-brand btn-sm">View orders</a>
        <a href="product_form.php" class="btn btn-brand btn-sm">+ Add product</a>
    </div>
</div>

<?php if ($shop['status'] === 'pending'): ?>
    <div class="alert alert-warning">
        Your shop is <strong>waiting for admin approval</strong>.
        You can add products now, but buyers will only see them after approval.
    </div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <h2 class="h5">Your products (<?= count($products) ?>)</h2>

        <?php if (empty($products)): ?>
            <p class="text-muted mb-0">No products yet. Click "Add product" to list your first item.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Price</th>
                            <th>Discount</th>
                            <th>Final price</th>
                            <th>Stock</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td><img src="<?= e(imageOrPlaceholder($product['image_path'])) ?>" alt="" class="thumb"></td>
                                <td><?= e($product['name']) ?></td>
                                <td><?= formatPrice($product['price']) ?></td>
                                <td><?= (int) $product['discount_percent'] ?>%</td>
                                <td><?= formatPrice(Product::finalPrice($product['price'], $product['discount_percent'])) ?></td>
                                <td>
                                    <?php if ($product['stock'] == 0): ?>
                                        <span class="badge bg-danger">Out of stock</span>
                                    <?php else: ?>
                                        <?= (int) $product['stock'] ?>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="product_form.php?id=<?= (int) $product['id'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                                    <!-- Delete is a POST form (with CSRF token), never a plain link -->
                                    <form method="POST" action="product_delete.php" class="d-inline"
                                          onsubmit="return confirm('Delete this product?');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
