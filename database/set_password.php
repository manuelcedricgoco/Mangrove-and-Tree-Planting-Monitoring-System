<?php
/**
 * Set (or reset) a user's password from the command line.
 *
 * Use this right after importing schema.sql: the seeded accounts ship with
 * placeholder hashes that match no password, so nobody can log in until a
 * real password is set here.
 *
 * Usage:
 *   php database/set_password.php admin@mangrove.gov.ph
 *   (you will be prompted for the new password; it is never echoed or logged)
 *
 * Optionally pass --activate to also set the account status to 'active'.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

require_once __DIR__ . '/../includes/bootstrap.php';

$email = $argv[1] ?? '';
$activate = in_array('--activate', $argv, true);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php database/set_password.php <email> [--activate]\n");
    exit(1);
}

$stmt = $pdo->prepare("SELECT user_id, role, status FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();
if (!$user) {
    fwrite(STDERR, "No account with that email.\n");
    exit(1);
}

function prompt_hidden(string $label): string {
    echo $label;
    $is_tty = function_exists('posix_isatty') ? posix_isatty(STDIN) : true;
    if ($is_tty && DIRECTORY_SEPARATOR === '/') system('stty -echo');
    $value = rtrim((string) fgets(STDIN), "\r\n");
    if ($is_tty && DIRECTORY_SEPARATOR === '/') { system('stty echo'); echo PHP_EOL; }
    return $value;
}

$password = prompt_hidden('New password (min 8 characters): ');
$confirm  = prompt_hidden('Confirm password: ');
if (strlen($password) < 8 || strlen($password) > 72) {
    fwrite(STDERR, "Password must be 8-72 characters.\n");
    exit(1);
}
if ($password !== $confirm) {
    fwrite(STDERR, "Passwords do not match.\n");
    exit(1);
}

$sql = "UPDATE users SET password_hash = ?, password_reset_token = NULL, password_reset_expires = NULL"
     . ($activate ? ", status = 'active'" : '') . " WHERE user_id = ?";
$pdo->prepare($sql)->execute([password_hash($password, PASSWORD_DEFAULT), $user['user_id']]);
log_activity($pdo, null, 'password_set_cli', "Password set from CLI for user #{$user['user_id']}");

echo "Password updated for {$email} ({$user['role']}, status: " . ($activate ? 'active' : $user['status']) . ").\n";
