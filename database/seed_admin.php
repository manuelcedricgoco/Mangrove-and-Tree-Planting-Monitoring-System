<?php
/**
 * ONE-TIME SETUP SCRIPT
 * Run this once in your browser (http://localhost/mangrove/database/seed_admin.php)
 * right after importing schema.sql. It safely sets a bcrypt password hash for
 * the default admin account using PHP's own password_hash() function
 * (hashes cannot be safely hand-written into a .sql file).
 *
 * Default admin login after running this script:
 *   Email:    admin@mangrove.gov.ph
 *   Password: Admin@12345
 *
 * DELETE THIS FILE after running it once in production.
 */
require_once __DIR__ . '/../includes/config/database.php';

$email    = 'admin@mangrove.gov.ph';
$password = 'Admin@12345';
$hash     = password_hash($password, PASSWORD_BCRYPT);

$stmt = $pdo->prepare("UPDATE users SET password_hash = :hash WHERE email = :email AND role = 'admin'");
$stmt->execute(['hash' => $hash, 'email' => $email]);

if ($stmt->rowCount() > 0) {
    echo "<h2 style='font-family:sans-serif;color:#16a34a'>✅ Admin password set successfully.</h2>";
    echo "<p style='font-family:sans-serif'>Email: <b>$email</b><br>Password: <b>$password</b></p>";
    echo "<p style='font-family:sans-serif;color:#dc2626'>⚠ Please delete database/seed_admin.php now.</p>";
} else {
    echo "<h2 style='font-family:sans-serif;color:#dc2626'>Admin row not found. Did you import schema.sql?</h2>";
}
