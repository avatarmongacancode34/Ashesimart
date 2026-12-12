<?php
/**
 * product_form.php — add a new product, or edit one (product_form.php?id=5).
 */

require_once 'includes/auth.php';
require_once 'includes/upload.php';
require_once 'classes/Shop.php';
require_once 'classes/Product.php';

requireRole('vendor');

$shop = (new Shop())->findByVendor(currentUserId());
if (!$shop) {
    setFlash('info', 'Please create your shop first.');
    redirect('vendor_shop.php');
}

$productModel = new Product();
$product = false;

// Editing? Load the product, but ONLY if it belongs to this vendor's shop (ownership check).
if (isset($_GET['id'])) {
    $product = $productModel->findByIdForShop((int) $_GET['id'], $shop['id']);
    if (!$product) {
        setFlash('danger', 'Product not found.');
        redirect('vendor_dashboard.php');
    }
}
$isEditing = ($product !== false);

$errors = [];
$form = [
    'name'             => $product['name'] ?? '',
    'description'      => $product['description'] ?? '',
    'category'         => $product['category'] ?? $shop['category'],
    'price'            => $product['price'] ?? '',
    'discount_percent' => $product['discount_percent'] ?? 0,
    'stock'            => $product['stock'] ?? 1,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $form['name']             = trim($_POST['name'] ?? '');
    $form['description']      = trim($_POST['description'] ?? '');
    $form['category']         = $_POST['category'] ?? '';
    $form['price']            = trim($_POST['price'] ?? '');
    $form['discount_percent'] = trim($_POST['discount_percent'] ?? '0');
    $form['stock']            = trim($_POST['stock'] ?? '');

    // ---- Validation ----
    if ($form['name'] === '' || strlen($form['name']) > 100) {
        $errors[] = 'Product name is required (max 100 characters).';
    }
    if (!in_array($form['category'], Product::CATEGORIES, true)) {
        $errors[] = 'Please choose a category.';
    }
    if (!is_numeric($form['price']) || $form['price'] <= 0 || $form['price'] > 100000) {
        $errors[] = 'Price must be a number greater than 0.';
    }
    // filter_var with FILTER_VALIDATE_INT returns false if the value is not a whole number in the range.
    $discount = filter_var($form['discount_percent'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 90]]);
    if ($discount === false) {
        $errors[] = 'Discount must be a whole number from 0 to 90.';
    }
    $stock = filter_var($form['stock'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 10000]]);
    if ($stock === false) {
        $errors[] = 'Stock must be a whole number (0 or more).';
    }

    // ---- Image ----
    $imagePath = $product['image_path'] ?? null; // keep the old image by default
    if (empty($errors)) {
        $upload = uploadImage($_FILES['image'] ?? null);
        if (!$upload['success']) {
            $errors[] = $upload['error'];
        } elseif ($upload['path'] !== null) {
            deleteImage($imagePath);
            $imagePath = $upload['path'];
        }
    }

    // ---- Save ----
    if (empty($errors)) {
        $data = [
            'name'             => $form['name'],
            'description'      => $form['description'],
            'category'         => $form['category'],
            'price'            => round((float) $form['price'], 2),
            'discount_percent' => $discount,
            'stock'            => $stock,
            'image_path'       => $imagePath,
        ];

        if ($isEditing) {
            $productModel->update($product['id'], $shop['id'], $data);
            setFlash('success', 'Product updated.');
        } else {
            $productModel->create($shop['id'], $data);
            setFlash('success', 'Product added.');
        }
        redirect('vendor_dashboard.php');
    }
}

$pageTitle = $isEditing ? 'Edit Product' : 'Add Product';
require 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <h1 class="h3 mb-3 text-brand"><?= $isEditing ? 'Edit product' : 'Add a product' ?></h1>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- The form posts back to this same page, keeping ?id=... when editing -->
        <form method="POST"
              action="product_form.php<?= $isEditing ? '?id=' . (int) $product['id'] : '' ?>"
              enctype="multipart/form-data" class="card card-body shadow-sm">
            <?= csrfField() ?>

            <div class="mb-3">
                <label for="name" class="form-label">Product name</label>
                <input type="text" class="form-control" id="name" name="name"
                       value="<?= e($form['name']) ?>" maxlength="100" required>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label">Description</label>
                <textarea class="form-control" id="description" name="description" rows="3"><?= e($form['description']) ?></textarea>
            </div>

            <div class="mb-3">
                <label for="category" class="form-label">Category</label>
                <select class="form-select" id="category" name="category" required>
                    <?php foreach (Product::CATEGORIES as $category): ?>
                        <option value="<?= e($category) ?>" <?= $form['category'] === $category ? 'selected' : '' ?>>
                            <?= e($category) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="price" class="form-label">Price (GH₵)</label>
                    <input type="number" class="form-control" id="price" name="price"
                           value="<?= e($form['price']) ?>" step="0.01" min="0.01" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="discount_percent" class="form-label">Discount (%)</label>
                    <input type="number" class="form-control" id="discount_percent" name="discount_percent"
                           value="<?= e($form['discount_percent']) ?>" min="0" max="90" step="1">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="stock" class="form-label">Stock</label>
                    <input type="number" class="form-control" id="stock" name="stock"
                           value="<?= e($form['stock']) ?>" min="0" step="1" required>
                </div>
            </div>

            <div class="mb-3">
                <label for="image" class="form-label">Image (optional, JPG/PNG/WEBP, max 2MB)</label>
                <?php if (!empty($product['image_path'])): ?>
                    <div class="mb-2"><img src="<?= e($product['image_path']) ?>" alt="Current image" class="thumb"></div>
                <?php endif; ?>
                <input type="file" class="form-control" id="image" name="image" accept=".jpg,.jpeg,.png,.webp">
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-brand"><?= $isEditing ? 'Save changes' : 'Add product' ?></button>
                <a href="vendor_dashboard.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
