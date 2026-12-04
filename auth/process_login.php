<?php
require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Invalid request method.');
}

csrf_verify_or_die();

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    json_response(false, 'Please enter both email and password.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(false, 'Please enter a valid email address.');
}

// Layer 9 — rate limiting: throttle brute-force attempts per IP+email.
// (Persistent/DB-backed, so it can't be bypassed by clearing cookies.)
rate_limit_or_die($pdo, 'login', 5, 300, 300, $email);

$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
$stmt->execute([$email]);
$user = $stmt->fetch();

// Always run one bcrypt verification, even for unknown emails, so response
// timing doesn't reveal which email addresses have accounts.
$hash_to_check = $user['password_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
$password_ok = password_verify($password, $hash_to_check);

if (!$user || !$password_ok) {
    log_activity($pdo, is_array($user) ? $user['user_id'] : null, 'login_failed', "Failed login attempt for email: $email");
    record_login_activity($pdo, is_array($user) ? $user['user_id'] : null, $email, 'failed', 'Invalid email or password');
    json_response(false, 'Invalid email or password.');
}

// After verifying credentials are correct (password_verify passed)...

if ($user['status'] === 'archived') {
    record_login_activity($pdo, $user['user_id'], $email, 'failed', 'Account archived');
    json_response(false, 'Your account has been archived by the administrator. Please contact support if you believe this is a mistake.');
}

if ($user['status'] === 'suspended') {
    record_login_activity($pdo, $user['user_id'], $email, 'failed', 'Account suspended');
    json_response(false, 'Your account has been suspended by the administrator.');
}

if ($user['status'] === 'pending') {
    record_login_activity($pdo, $user['user_id'], $email, 'failed', 'Account pending approval');
    json_response(false, 'Your account is still pending approval.');
}

if ($user['status'] === 'rejected') {
    record_login_activity($pdo, $user['user_id'], $email, 'failed', 'Registration rejected');
    json_response(false, 'Your registration was not approved.');
}

if ($user['status'] !== 'active') {
    record_login_activity($pdo, $user['user_id'], $email, 'failed', 'Account not active');
    json_response(false, 'Your account cannot log in at this time.');
}

// status === 'active' -> proceed to set session and redirect

if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
    $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?")->execute([password_hash($password, PASSWORD_DEFAULT), $user['user_id']]);
}

login_user($user);
log_activity($pdo, $user['user_id'], 'login_success', 'User logged in.');
record_login_activity($pdo, $user['user_id'], $email, 'success');

$redirect = dashboard_url_for_role($user['role']);
json_response(true, 'Login successful.', ['redirect' => $redirect]);
