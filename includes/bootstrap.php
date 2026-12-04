<?php
/**
 * Bootstrap — include this at the very top of every entry-point page.
 */
require_once __DIR__ . '/env.php';
load_env(__DIR__ . '/../.env');

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/functions/helpers.php';
require_once __DIR__ . '/functions/csrf.php';
require_once __DIR__ . '/functions/auth.php';
require_once __DIR__ . '/functions/rate_limit.php';
require_once __DIR__ . '/functions/backup.php';
require_once __DIR__ . '/functions/stats.php';

// Basic security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
// Field staff need GPS (planting records / reports) and the camera (QR check-in);
// nothing else in the app needs powerful browser features.
header('Permissions-Policy: geolocation=(self), camera=(self), microphone=(), payment=(), usb=()');
