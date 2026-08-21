<?php
/**
 * Database Connection (PDO only)
 */
// SECURITY: configure these via .env / server environment, not hard-coded
// values. Defaults below match typical local XAMPP/dev setups only.
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'mangrove_monitoring');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    error_log('DB Connection Error: ' . $e->getMessage());
    die('<h2 style="font-family:sans-serif;text-align:center;margin-top:100px;color:#dc2626">
        Database connection failed. Please check your configuration in includes/config/database.php
        </h2>');
}
