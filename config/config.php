<?php
/**
 * Application Configuration File
 * Employee Hub - Security Training Platform
 */

// Application Info
define('APP_NAME', 'Employee Hub');
define('APP_VERSION', '1.0.0');
define('APP_ENV', 'development');

// Path Constants
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_DIR', BASE_PATH . '/uploads/');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5 MB Limit

// Allowed Upload MIME types & extensions for document management
$ALLOWED_FILE_TYPES = [
    'application/pdf' => 'pdf',
    'application/msword' => 'doc',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
    'application/vnd.ms-excel' => 'xls',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
    'text/plain' => 'txt',
    'image/jpeg' => 'jpg',
    'image/png' => 'png'
];

// Start session securely if not already active
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}
