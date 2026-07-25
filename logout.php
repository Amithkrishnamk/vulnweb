<?php
/**
 * Logout Handler
 * Employee Hub - Security Training Platform
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

log_activity('LOGOUT', 'User logged out');

// Unset all session variables
$_SESSION = array();

// Destroy session cookie if set
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy session
session_destroy();

// Redirect to login page
header('Location: index.php');
exit;
