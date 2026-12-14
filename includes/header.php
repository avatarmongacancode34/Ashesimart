<?php
//The top of every page.
require_once __DIR__ . '/auth.php';

$pageTitle = $pageTitle ?? 'Welcome';
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- JavaScript reads this token and sends it with AJAX requests (CSRF protection) -->
    <meta name="csrf-token" content="<?= e(csrfToken()) ?>">
    <title><?= e($pageTitle) ?> | Ashesimart</title>

    <!-- Bootstrap 5 from a CDN (no installation needed) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <!-- Our own styles (red-and-white theme) -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="d-flex flex-column min-vh-100">

    <?php require __DIR__ . '/navbar.php'; ?>

    <main class="container py-4 flex-grow-1">

        <!-- JavaScript puts short pop-up messages here (e.g. "Added to cart") -->
        <div id="ajax-message" class="ajax-message"></div>

        <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>