<?php
/**
 * product_delete.php — deletes one of the vendor's products.
 * Only accepts POST (from the Delete button on the dashboard), never GET,
 * so a link or image on another site cannot delete products.
 */

require_once 'includes/auth.php';
require_once 'includes/upload.php';
require_once 'classes/Shop.php';
require_once 'classes/Product.php';

requireRole('vendor');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('vendor_dashboard.php');
}
requireCsrf();

$shop = (new Shop())->findByVendor(currentUserId());
$productId = (int) ($_POST['id'] ?? 0);
$productModel = new Product();

// Ownership check: only find the product if it is in THIS vendor's shop.
$product = $shop ? $productModel->findByIdForShop($productId, $shop['id']) : false;

if ($product && $productModel->deleteForShop($productId, $shop['id'])) {
    deleteImage($product['image_path']); // remove the image file too
    setFlash('success', 'Product deleted.');
} else {
    setFlash('danger', 'Product not found.');
}

redirect('vendor_dashboard.php');
