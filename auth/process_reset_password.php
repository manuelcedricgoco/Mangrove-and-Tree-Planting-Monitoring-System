<?php
require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json');

// Validate CSRF token
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Security validation failed']);
    exit;
}

$token = $_POST['token'] ?? '';
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';
$password_confirm = $_POST['password_confirm'] ?? '';

// Validation
if (empty($email) || empty($token) || empty($password) || empty($password_confirm)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email format']);
    exit;
}

if ($password !== $password_confirm) {
    echo json_encode(['success' => false, 'message' => 'Passwords do not match']);
    exit;
}

if (strlen($password) < 8) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters long']);
    exit;
}

// Layer 9 — rate limiting: stop brute-force guessing of the reset token.
rate_limit_or_die($pdo, 'reset_password', 8, 600, 900, $email);

try {
    // Validate reset token
    $reset_token_hash = hash('sha256', $token);
    $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ? AND password_reset_token = ? AND password_reset_expires > NOW()');
    $stmt->execute([$email, $reset_token_hash]);
    $user = $stmt->fetch();

    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'Invalid or expired reset link']);
        exit;
    }

    // Hash new password
    $password_hash = password_hash($password, PASSWORD_ARGON2ID);

    // Update password and clear reset token
    $stmt = $pdo->prepare('UPDATE users SET password_hash = ?, password_reset_token = NULL, password_reset_expires = NULL WHERE user_id = ?');
    $stmt->execute([$password_hash, $user['user_id']]);

    // Log the action
    $stmt = $pdo->prepare('INSERT INTO activity_logs (user_id, action, details, created_at) VALUES (?, ?, ?, NOW())');
    $stmt->execute([
        $user['user_id'],
        'password_reset',
        'Password successfully reset'
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Password reset successful. Redirecting to login...'
    ]);

} catch (Exception $e) {
    error_log('Password reset error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred. Please try again later.'
    ]);
}
?>
