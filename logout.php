<?php
//end the session and go back to the login page.

require_once 'includes/auth.php';

// Remove all session data (user id, role, cart, ...) and destroy the session.
$_SESSION = [];
session_destroy();

// Start a fresh, empty session only to carry the "logged out" message.
session_start();
setFlash('success', 'You have been logged out.');

redirect('login.php');