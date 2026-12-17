<?php
//sign-up form for buyers and vendors.

require_once 'includes/auth.php';
require_once 'classes/User.php';

// Logged-in users do not need to register again.
if (isLoggedIn()) {
    redirect('index.php');
}

$errors = [];
// Keep what the user typed so they do not have to retype it after an error.
$fullName = '';
$email = '';
$role = 'buyer';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $fullName = trim($_POST['full_name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $role     = $_POST['role'] ?? '';

    //validation
    if ($fullName === '' || strlen($fullName) > 100) {
        $errors[] = 'Please enter your full name (max 100 characters).';
    }
    if (!User::isAshesiEmail($email)) {
        $errors[] = 'Please use your Ashesi email address (ending in @ashesi.edu.gh).';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }
    // Only allow the roles we expect. This stops someone editing the form to sign up as "admin".
    if (!in_array($role, User::SIGNUP_ROLES, true)) {
        $errors[] = 'Please choose Buyer or Vendor.';
    }

    $userModel = new User();
    if (empty($errors) && $userModel->findByEmail($email)) {
        $errors[] = 'An account with this email already exists. Please log in.';
    }

    //save and log in
    if (empty($errors)) {
        $newId = $userModel->register($fullName, $email, $password, $role);
        logInUser($userModel->findById($newId));

        if ($role === 'vendor') {
            setFlash('success', 'Welcome to Ashesimart! Start by creating your shop.');
            redirect('vendor_shop.php');
        }
        setFlash('success', 'Welcome to Ashesimart! Happy shopping.');
        redirect('index.php');
    }
}

$pageTitle = 'Register';
require 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h3 mb-3 text-brand">Create an account</h1>

                <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <form method="POST" action="register.php">
                    <?= csrfField() ?>

                    <div class="mb-3">
                        <label for="full_name" class="form-label">Full name</label>
                        <input type="text" class="form-control" id="full_name" name="full_name"
                            value="<?= e($fullName) ?>" maxlength="100" required>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Ashesi email</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>"
                            placeholder="firstname.lastname@ashesi.edu.gh" required>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password (at least 8 characters)</label>
                        <input type="password" class="form-control" id="password" name="password" minlength="8"
                            required>
                    </div>

                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                            minlength="8" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label d-block">I want to</label>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="role" id="role_buyer" value="buyer"
                                <?= $role === 'buyer' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="role_buyer">Buy (Buyer)</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="role" id="role_vendor" value="vendor"
                                <?= $role === 'vendor' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="role_vendor">Sell (Vendor)</label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-brand w-100">Register</button>
                </form>

                <p class="mt-3 mb-0 text-center">Already have an account? <a href="login.php">Log in</a></p>
            </div>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>