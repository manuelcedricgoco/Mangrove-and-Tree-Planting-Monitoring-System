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

if (MAIL_USERNAME === '' || MAIL_PASSWORD === '') {
    // Fail loudly in logs rather than silently sending mail as a broken/empty account.
    error_log('[MTPMS] WARNING: MAIL_USERNAME/MAIL_PASSWORD are not set via environment variables. Email sending (password reset, notifications) will not work until configured.');
}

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
