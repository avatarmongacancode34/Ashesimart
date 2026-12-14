<?php
//The top menu. It shows different links depending on the user's role.
$role = currentRole();
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-brand">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">Ashesimart</a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
            aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="index.php">Shop</a></li>

                <?php if ($role === 'buyer'): ?>
                <li class="nav-item">
                    <a class="nav-link" href="cart.php">
                        Cart <span id="cart-count" class="badge bg-light text-brand"><?= cartCount() ?></span>
                    </a>
                </li>
                <li class="nav-item"><a class="nav-link" href="orders.php">My Orders</a></li>

                <?php elseif ($role === 'vendor'): ?>
                <li class="nav-item"><a class="nav-link" href="vendor_dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="vendor_orders.php">Orders</a></li>
                <li class="nav-item"><a class="nav-link" href="vendor_shop.php">My Shop</a></li>

                <?php elseif ($role === 'admin'): ?>
                <li class="nav-item"><a class="nav-link" href="admin.php">Admin</a></li>
                <?php endif; ?>

                <?php if (isLoggedIn()): ?>
                <li class="nav-item">
                    <span class="navbar-text ms-lg-3 me-lg-2">Hi, <?= e($_SESSION['full_name']) ?></span>
                </li>
                <li class="nav-item"><a class="btn btn-light btn-sm text-brand" href="logout.php">Logout</a></li>
                <?php else: ?>
                <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                <li class="nav-item"><a class="btn btn-light btn-sm text-brand ms-lg-2" href="register.php">Register</a>
                </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>