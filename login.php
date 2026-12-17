<?php
//log in with Ashesi email and password.

require_once 'includes/auth.php';
require_once 'classes/User.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $userModel = new User();
    $user = $userModel->login($email, $password);

    if ($user) {
        logInUser($user);
        setFlash('success', 'Welcome back, ' . $user['full_name'] . '!');

        // Send each role to the page they use most.
        if ($user['role'] === 'admin') {
            redirect('admin.php');
        } elseif ($user['role'] === 'vendor') {
            redirect('vendor_dashboard.php');
        } else {
            redirect('index.php');
        }
    }

    // Same message for "wrong email" and "wrong password", so attackers
    // cannot use this form to find out which emails have accounts.
    $error = 'Incorrect email or password.';
}

$pageTitle = 'Login';
require 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h3 mb-3 text-brand">Log in</h1>

                <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="POST" action="login.php">
                    <?= csrfField() ?>

                    <div class="mb-3">
                        <label for="email" class="form-label">Ashesi email</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>"
                            required>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>

                    <button type="submit" class="btn btn-brand w-100">Log in</button>
                </form>

                <p class="mt-3 mb-0 text-center">New here? <a href="register.php">Create an account</a></p>
            </div>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>