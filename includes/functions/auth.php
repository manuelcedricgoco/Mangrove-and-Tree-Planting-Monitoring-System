<?php
/**
 * Authentication & Role-Based Access Control (RBAC)
 */

function is_logged_in(): bool {
    return !empty($_SESSION['user_id']);
}

function current_user(): ?array {
    if (!is_logged_in()) return null;
    return [
        'user_id' => $_SESSION['user_id'],
        'name'    => $_SESSION['user_name'],
        'email'   => $_SESSION['user_email'],
        'role'    => $_SESSION['user_role'],
        'photo'   => $_SESSION['user_photo'] ?? null,
    ];
}

/**
 * Call at the top of every protected page.
 * Redirects to login if not authenticated, or to 403 if role doesn't match.
 */
function require_role(string|array $allowed_roles): void {
    if (!is_logged_in()) {
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }
    $allowed = is_array($allowed_roles) ? $allowed_roles : [$allowed_roles];
    if (!in_array($_SESSION['user_role'], $allowed, true)) {
        header('Location: ' . BASE_URL . '/403.php');
        exit;
    }
    // Session fixation / idle timeout protection (30 min)
    $timeout = 1800;
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
        session_unset();
        session_destroy();
        header('Location: ' . BASE_URL . '/auth/login.php?expired=1');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

function login_user(array $user): void {
    session_regenerate_id(true);
    $_SESSION['user_id']       = $user['user_id'];
    $_SESSION['user_name']     = trim($user['first_name'] . ' ' . $user['last_name']);
    $_SESSION['user_email']    = $user['email'];
    $_SESSION['user_role']     = $user['role'];
    $_SESSION['user_photo']    = $user['profile_picture'];
    $_SESSION['last_activity'] = time();
}

function logout_user(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function dashboard_url_for_role(string $role): string {
    return match ($role) {
        'admin'     => BASE_URL . '/admin/dashboard.php',
        'volunteer' => BASE_URL . '/volunteer/dashboard.php',
        'citizen'   => BASE_URL . '/citizen/dashboard.php',
        default     => BASE_URL . '/auth/login.php',
    };
}

/**
 * Generate a password reset token
 * Returns array with token and hash
 */
function generate_reset_token(): array {
    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);
    return ['token' => $token, 'hash' => $hash];
}

/**
 * Validate password reset token
 */
function validate_reset_token(string $email, string $token_hash): bool {
    global $pdo;
    $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ? AND password_reset_token = ? AND password_reset_expires > NOW()');
    $stmt->execute([$email, $token_hash]);
    return $stmt->fetch() !== false;
}

/**
 * Clear password reset token for user
 */
function clear_reset_token(int $user_id): void {
    global $pdo;
    $stmt = $pdo->prepare('UPDATE users SET password_reset_token = NULL, password_reset_expires = NULL WHERE user_id = ?');
    $stmt->execute([$user_id]);
}
