<?php
// admin/logout.php
require_once dirname(__DIR__) . '/includes/config.php';

// Clear the standard admin session variables.
unset(
    $_SESSION['admin_id'],
    $_SESSION['admin_name'],
    $_SESSION['admin_email'],
    $_SESSION['admin_role']
);

// Destroy the whole session and its cookie for a clean logout.
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

redirect(SITE_URL . '/admin/login.php');
