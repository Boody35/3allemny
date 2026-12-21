<?php
// Log out. Only accepts POST with a valid CSRF token,
// so another website cannot log the user out with a link.
require_once 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_valid_csrf()) {
    redirect(is_logged_in() ? 'home.php' : 'login.php');
}

$_SESSION = array();
session_destroy();

// Start a fresh session only to show the message on the sign-in page.
session_start();
session_regenerate_id(true);
$_SESSION['flash'] = 'You have logged out.';
redirect('login.php');
