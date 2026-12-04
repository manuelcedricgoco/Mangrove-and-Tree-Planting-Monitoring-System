<?php
/**
 * Authentication & Role-Based Access Control (RBAC)
 */

/** Idle session timeout, in seconds. */
const SESSION_IDLE_TIMEOUT = 1800;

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
 * Sends the "not allowed" response appropriate to the request type:
 * JSON for AJAX/JSON endpoints, a redirect for normal page loads.
 */
function auth_deny(string $redirect_path, string $message, int $http_code): void {
    $wants_json = is_ajax_request()
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
        || str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json');
    if ($wants_json) {
        http_response_code($http_code);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $message, 'redirect' => BASE_URL . $redirect_path]);
        exit;
    }
    header('Location: ' . BASE_URL . $redirect_path);
    exit;
}

/**
 * Validates the current session: idle timeout, and that the account still
 * exists, is still active, and still has the role stored in the session.
 *
 * SECURITY: the session used to be trusted until logout/timeout, so a user
 * that an admin suspended/archived kept full access, and a citizen promoted
 * to volunteer kept the old role. The account row is now re-read on every
 * protected request (a single primary-key lookup).
 */
function require_login(): void {
    global $pdo;

    if (!is_logged_in()) {
        auth_deny('/auth/login.php', 'Your session has ended. Please log in again.', 401);
    }

    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_IDLE_TIMEOUT)) {
        logout_user();
        auth_deny('/auth/login.php?expired=1', 'Your session expired. Please log in again.', 401);
    }

    if ($pdo instanceof PDO) {
        $stmt = $pdo->prepare("SELECT user_id, first_name, last_name, email, role, status, profile_picture FROM users WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        if (!$user || $user['status'] !== 'active') {
            logout_user();
            auth_deny('/auth/login.php', 'Your account is no longer active.', 401);
        }
        // Keep the session in sync with admin-side changes (role promotion, profile edits).
        $_SESSION['user_role']  = $user['role'];
        $_SESSION['user_name']  = trim($user['first_name'] . ' ' . $user['last_name']);
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_photo'] = $user['profile_picture'];
    }

    $_SESSION['last_activity'] = time();
}

/**
 * Call at the top of every protected page / endpoint.
 * Redirects (or returns JSON for AJAX) if not authenticated, or 403 if the role doesn't match.
 */
function require_role(string|array $allowed_roles): void {
    require_login();
    $allowed = is_array($allowed_roles) ? $allowed_roles : [$allowed_roles];
    if (!in_array($_SESSION['user_role'], $allowed, true)) {
        auth_deny('/403.php', 'You do not have permission to perform this action.', 403);
    }
}

function login_user(array $user): void {
    session_regenerate_id(true);
    $_SESSION['user_id']       = (int) $user['user_id'];
    $_SESSION['user_name']     = trim($user['first_name'] . ' ' . $user['last_name']);
    $_SESSION['user_email']    = $user['email'];
    $_SESSION['user_role']     = $user['role'];
    $_SESSION['user_photo']    = $user['profile_picture'];
    $_SESSION['last_activity'] = time();
    // Fresh CSRF token per authenticated session.
    unset($_SESSION['csrf_token']);
}

function logout_user(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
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
