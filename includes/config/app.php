<?php
/**
 * Application-wide configuration
 */
define('APP_NAME', 'Mangrove & Tree Planting Monitoring System');
define('APP_SHORT_NAME', 'MTPMS');
define('BASE_URL', 'http://localhost/mangrove'); // change this to your actual subfolder / domain
define('UPLOAD_PATH', __DIR__ . '/../../uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);

define('MAIL_HOST', getenv('MAIL_HOST') ?: 'smtp.gmail.com');
define('MAIL_PORT', getenv('MAIL_PORT') ?: 587);
define('MAIL_ENCRYPTION', getenv('MAIL_ENCRYPTION') ?: 'tls');
define('MAIL_USERNAME', getenv('MAIL_USERNAME') ?: 'manuelcedricgoco64@gmail.com');
define('MAIL_PASSWORD', getenv('MAIL_PASSWORD') ?: 'wmqwubyymxkdprat');
define('MAIL_FROM_ADDRESS', getenv('MAIL_FROM_ADDRESS') ?: 'manuelcedricgoco64@gmail.com');

// Session hardening
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

date_default_timezone_set('Asia/Manila');
error_reporting(E_ALL);
ini_set('display_errors', 0); // set to 1 only while developing
