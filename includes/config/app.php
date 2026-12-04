<?php
/**
 * Application-wide configuration
 */
define('APP_NAME', 'Mangrove & Tree Planting Monitoring System');
define('APP_SHORT_NAME', 'MTPMS');
// Public URL of the app (no trailing slash). Set APP_URL in .env for any
// deployment that isn't http://localhost/mangrove.
define('BASE_URL', rtrim(getenv('APP_URL') ?: 'http://localhost/mangrove', '/'));
define('UPLOAD_PATH', __DIR__ . '/../../uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);

// Layer: GPS validation — a submitted planting record's coordinates must be
// within this radius (in kilometers) of the selected site's registered
// location, or it's rejected as likely mis-tagged/fabricated. Configurable
// because site GPS pins are approximate and phone GPS has its own error
// margin; tune this per deployment if sites are very large or very close together.
define('PLANTING_GPS_TOLERANCE_KM', (float) (getenv('PLANTING_GPS_TOLERANCE_KM') ?: 5.0));

// SECURITY: credentials must come from environment variables (.env, server
// vhost config, etc.) ONLY. Never hard-code real credentials here — a value
// committed to source control (even as a "fallback default") must be treated
// as permanently compromised and rotated, since removing it later does not
// undo the exposure. See .env.example for the variables this app expects.
define('MAIL_HOST', getenv('MAIL_HOST') ?: 'smtp.gmail.com');
define('MAIL_PORT', getenv('MAIL_PORT') ?: 587);
define('MAIL_ENCRYPTION', getenv('MAIL_ENCRYPTION') ?: 'tls');
define('MAIL_USERNAME', getenv('MAIL_USERNAME') ?: '');
define('MAIL_PASSWORD', getenv('MAIL_PASSWORD') ?: '');
define('MAIL_FROM_ADDRESS', getenv('MAIL_FROM_ADDRESS') ?: (getenv('MAIL_USERNAME') ?: 'no-reply@example.com'));

// Missing SMTP credentials are reported (logged) by the code that sends mail,
// at the moment it is needed — not on every single request.

// Session hardening
if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || str_starts_with(BASE_URL, 'https://');
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.use_strict_mode', 1);          // reject attacker-supplied session IDs
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.cookie_secure', $is_https ? 1 : 0); // never send the cookie over plain HTTP when served via HTTPS
    session_name('MTPMSSESSID');
    session_start();
}

date_default_timezone_set('Asia/Manila');
error_reporting(E_ALL);
ini_set('display_errors', 0); // set to 1 only while developing
