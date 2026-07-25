<?php
/**
 * Authentication and Security Helper Functions
 * Employee Hub - Security Training Platform
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

/**
 * Get current authenticated user session data
 */
function get_current_user_data() {
    if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
        return $_SESSION['user'];
    }
    return null;
}

/**
 * Check if a user is logged in
 */
function is_logged_in() {
    return get_current_user_data() !== null;
}

/**
 * Require authentication or redirect to login
 */
function require_login() {
    if (!is_logged_in()) {
        $_SESSION['flash_error'] = 'Please log in to access this page.';
        header('Location: index.php');
        exit;
    }
}

/**
 * Require Admin role or exit with 403 Forbidden
 */
function require_admin() {
    require_login();
    $user = get_current_user_data();
    if ($user['role_name'] !== 'Administrator' && $user['role_id'] != 1) {
        $_SESSION['flash_error'] = 'Access denied. Administrator privilege required.';
        header('Location: dashboard.php');
        exit;
    }
}

/**
 * Generate CSRF Token
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF Token
 */
function validate_csrf_token($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Log System Activity
 */
function log_activity($action, $details = null) {
    $db = getDBConnection();
    if (!$db) return;

    $user = get_current_user_data();
    $user_id = $user ? $user['id'] : null;
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

    try {
        $stmt = $db->prepare("INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (:user_id, :action, :details, :ip)");
        $stmt->execute([
            ':user_id' => $user_id,
            ':action' => $action,
            ':details' => $details,
            ':ip' => $ip
        ]);
    } catch (PDOException $e) {
        // Log failure silently ignored in background
    }
}

/**
 * Escape HTML output for XSS protection
 */
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}
