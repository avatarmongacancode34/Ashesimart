<?php
/**
 * Included at the TOP of every page and API file. It:
 *   1. starts the session (so we know who is logged in),
 *   2. provides login / role-check functions,
 *   3. provides CSRF token functions,
 *   4. provides a helper for the session cart count.
 */

require_once __DIR__ . '/helpers.php';


//Starting the session (only once)

if (session_status() === PHP_SESSION_NONE) {
    // httponly: JavaScript cannot read the session cookie (helps against XSS).
    // samesite=Lax: the cookie is not sent with most cross-site requests (helps against CSRF).
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// 2. Login and role checks

//Save the user in the session after a correct email + password.
function logInUser($user)
{
    // Give the user a brand-new session ID. This stops "session fixation",
    // where an attacker tricks someone into using a session ID the attacker knows.
    session_regenerate_id(true);

    $_SESSION['user_id']   = $user['id'];
    $_SESSION['role']      = $user['role'];
    $_SESSION['full_name'] = $user['full_name'];
}

function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

function currentUserId()
{
    return $_SESSION['user_id'] ?? null;
}

function currentRole()
{
    return $_SESSION['role'] ?? null;
}

//Put this at the top of any page that needs a logged-in user.
function requireLogin()
{
    if (!isLoggedIn()) {
        setFlash('warning', 'Please log in first.');
        redirect('login.php');
    }
}

//Put this at the top of pages for one role only, e.g. requireRole('vendor').
function requireRole($role)
{
    requireLogin();
    if (currentRole() !== $role) {
        setFlash('danger', 'You do not have permission to view that page.');
        redirect('index.php');
    }
}

// 3. CSRF protection
// A random secret token is stored in the session and added as a hidden
// field to every POST form. When the form is submitted, we check that the
// token matches. A fake form on another website cannot know the token.
function csrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // 64 random hex characters
    }
    return $_SESSION['csrf_token'];
}

//Prints the hidden input. Use inside every POST form: <?= csrfField() ?>
function csrfField()
{
return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/**
* Returns true if the given token matches the one in the session.
* hash_equals() compares safely (it takes the same time whether the
* strings match or not, so attackers cannot guess it character by character).
*/
function verifyCsrf($token)
{
return is_string($token) && hash_equals(csrfToken(), $token);
}

/**
* Stop the request if a submitted form has a missing or wrong token.
*/
function requireCsrf()
{
if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
http_response_code(403);
die('Invalid form submission. Please go back, refresh the page and try again.');
}
}

// 4. Cart helper
// The cart lives in the session as: [product_id => quantity, ...]

function cartCount()
{
$cart = $_SESSION['cart'] ?? [];
return array_sum($cart); // total number of items, e.g. 2 pies + 1 drink = 3
}