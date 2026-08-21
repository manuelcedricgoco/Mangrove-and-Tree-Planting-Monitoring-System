<?php
/**
 * CSRF Protection
 */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

function csrf_verify(?string $token): bool {
    if (empty($token) || empty($_SESSION['csrf_token'])) return false;
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Verifies the CSRF token for the current request or halts execution.
 *
 * Accepts the token from (in order): an explicitly-passed value (e.g. an
 * already-decoded JSON body), $_POST, $_GET, or the X-CSRF-Token header.
 * Most of this app's AJAX endpoints send a raw JSON body via php://input
 * rather than classic form-encoded $_POST, so callers that already decoded
 * that JSON should pass the token through explicitly to avoid decoding the
 * request body twice.
 */
function csrf_verify_or_die(?string $token = null): void {
    if ($token === null) {
        $token = $_POST['csrf_token']
            ?? $_GET['csrf_token']
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? '';
        if ($token === '') {
            // Fall back to a raw JSON body (only read once, cached via php://input's
            // internal buffer which PHP allows re-reading within the same request).
            $raw = file_get_contents('php://input');
            if ($raw) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded) && !empty($decoded['csrf_token'])) {
                    $token = $decoded['csrf_token'];
                }
            }
        }
    }
    if (!csrf_verify($token)) {
        http_response_code(403);
        if (is_ajax_request()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Invalid or expired security token. Please refresh the page.']);
        } else {
            echo 'Invalid CSRF token.';
        }
        exit;
    }
}

function is_ajax_request(): bool {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}
