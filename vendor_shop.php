<?php
/**
 * vendor_shop.php — a vendor creates their shop, or edits it if it already exists.
 * One page handles both: if the vendor has no shop yet we INSERT, otherwise we UPDATE.
 */

require_once 'includes/auth.php';
require_once 'includes/upload.php';
require_once 'classes/Shop.php';
require_once 'classes/Product.php';

requireRole('vendor');

$shopModel = new Shop();
$shop = $shopModel->findByVendor(currentUserId()); // false if no shop yet
$isEditing = ($shop !== false);

$errors = [];

// Start the form with the saved values (editing) or empty values (creating).
$form = [
    'shop_name'   => $shop['shop_name'] ?? '',
    'category'    => $shop['category'] ?? '',
    'description' => $shop['description'] ?? '',
    'whatsapp'    => $shop['whatsapp'] ?? '',
    'instagram'   => $shop['instagram'] ?? '',
    'snapchat'    => $shop['snapchat'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $form['shop_name']   = trim($_POST['shop_name'] ?? '');
    $form['category']    = $_POST['category'] ?? '';
    $form['description'] = trim($_POST['description'] ?? '');
    $form['whatsapp']    = trim($_POST['whatsapp'] ?? '');
    $form['instagram']   = ltrim(trim($_POST['instagram'] ?? ''), '@'); // allow "@name" or "name"
    $form['snapchat']    = ltrim(trim($_POST['snapchat'] ?? ''), '@');

    // ---- Validation ----
    if ($form['shop_name'] === '' || strlen($form['shop_name']) > 100) {
        $errors[] = 'Shop name is required (max 100 characters).';
    }
    if (!in_array($form['category'], Product::CATEGORIES, true)) {
        $errors[] = 'Please choose a category.';
    }
    // WhatsApp: digits only, 9 to 15 of them (e.g. 233241234567)
    if ($form['whatsapp'] !== '' && !preg_match('/^[0-9]{9,15}$/', $form['whatsapp'])) {
        $errors[] = 'WhatsApp number should be digits only, with country code, e.g. 233241234567.';
    }
    // Usernames: letters, numbers, dot, underscore, dash (max 30)
    if ($form['instagram'] !== '' && !preg_match('/^[A-Za-z0-9._-]{1,30}$/', $form['instagram'])) {
        $errors[] = 'Instagram username can only use letters, numbers, dots, underscores and dashes.';
    }
    if ($form['snapchat'] !== '' && !preg_match('/^[A-Za-z0-9._-]{1,30}$/', $form['snapchat'])) {
        $errors[] = 'Snapchat username can only use letters, numbers, dots, underscores and dashes.';
    }
    // Buyers need at least one way to reach the vendor.
    if ($form['whatsapp'] === '' && $form['instagram'] === '' && $form['snapchat'] === '') {
        $errors[] = 'Add at least one contact (WhatsApp, Instagram or Snapchat) so buyers can reach you.';
    }

    // ---- Image (only upload if everything else is valid) ----
    $imagePath = $shop['image_path'] ?? null; // keep the old image by default
    if (empty($errors)) {
        $upload = uploadImage($_FILES['image'] ?? null);
        if (!$upload['success']) {
            $errors[] = $upload['error'];
        } elseif ($upload['path'] !== null) {
            deleteImage($imagePath);       // remove the old file
            $imagePath = $upload['path'];  // use the new one
        }
    }

    // ---- Save ----
    if (empty($errors)) {
        $data = $form;
        $data['image_path'] = $imagePath;
        // Save empty contact fields as NULL in the database
        $data['whatsapp']  = $form['whatsapp'] ?: null;
        $data['instagram'] = $form['instagram'] ?: null;
        $data['snapchat']  = $form['snapchat'] ?: null;

        if ($isEditing) {
            $shopModel->update($shop['id'], currentUserId(), $data);
            setFlash('success', 'Shop details updated.');
        } else {
            $shopModel->create(currentUserId(), $data);
            setFlash('success', 'Shop created! An admin will approve it soon. You can add products now.');
        }
        redirect('vendor_dashboard.php');
    }
}

$pageTitle = $isEditing ? 'Edit Shop' : 'Create Shop';
require 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <h1 class="h3 mb-3 text-brand"><?= $isEditing ? 'Edit your shop' : 'Create your shop' ?></h1>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- enctype="multipart/form-data" is required for file uploads -->
        <form method="POST" action="vendor_shop.php" enctype="multipart/form-data" class="card card-body shadow-sm">
            <?= csrfField() ?>

            <div class="mb-3">
                <label for="shop_name" class="form-label">Shop name</label>
                <input type="text" class="form-control" id="shop_name" name="shop_name"
                       value="<?= e($form['shop_name']) ?>" maxlength="100" required>
            </div>

            <div class="mb-3">
                <label for="category" class="form-label">Category</label>
                <select class="form-select" id="category" name="category" required>
                    <option value="">Choose...</option>
                    <?php foreach (Product::CATEGORIES as $category): ?>
                        <option value="<?= e($category) ?>" <?= $form['category'] === $category ? 'selected' : '' ?>>
                            <?= e($category) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label">Description</label>
                <textarea class="form-control" id="description" name="description" rows="3"><?= e($form['description']) ?></textarea>
            </div>

            <h2 class="h6 mt-2">Contact links (at least one)</h2>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="whatsapp" class="form-label">WhatsApp number</label>
                    <input type="text" class="form-control" id="whatsapp" name="whatsapp"
                           value="<?= e($form['whatsapp']) ?>" placeholder="233241234567">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="instagram" class="form-label">Instagram username</label>
                    <input type="text" class="form-control" id="instagram" name="instagram"
                           value="<?= e($form['instagram']) ?>" placeholder="myshop">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="snapchat" class="form-label">Snapchat username</label>
                    <input type="text" class="form-control" id="snapchat" name="snapchat"
                           value="<?= e($form['snapchat']) ?>" placeholder="myshop">
                </div>
            </div>

            <div class="mb-3">
                <label for="image" class="form-label">Shop logo (optional, JPG/PNG/WEBP, max 2MB)</label>
                <?php if (!empty($shop['image_path'])): ?>
                    <div class="mb-2"><img src="<?= e($shop['image_path']) ?>" alt="Current logo" class="thumb"></div>
                <?php endif; ?>
                <input type="file" class="form-control" id="image" name="image" accept=".jpg,.jpeg,.png,.webp">
            </div>

            <button type="submit" class="btn btn-brand"><?= $isEditing ? 'Save changes' : 'Create shop' ?></button>
        </form>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
