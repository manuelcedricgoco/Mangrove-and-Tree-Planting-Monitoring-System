<?php
/**
 * ============================================================
 * LAYER 9 — RATE LIMITING
 * ============================================================
 * Purpose: throttle repeated requests to sensitive or abusable
 * endpoints (login, register, password reset, form submissions)
 * so a single client can't brute-force a password, spam the
 * registration/report forms, or hammer an AJAX action.
 *
 * How it works:
 *   - Every attempt is recorded as a row in `rate_limits`
 *     (identifier + action + timestamp).
 *   - check_rate_limit() counts how many rows exist for that
 *     identifier+action inside a sliding time window. If the
 *     count is already >= the max allowed, the caller is
 *     blocked and a row is written to `rate_limit_blocks` so
 *     the lockout reason/duration is auditable.
 *   - This is DB-backed (not session-based), so it survives
 *     cleared cookies/incognito and applies per-IP rather than
 *     per-browser-session — closing the gap of the old
 *     `$_SESSION['login_attempts']` counter.
 *
 * Usage:
 *   rate_limit_or_die($pdo, 'login', 5, 300);   // 5 attempts / 5 min
 *   ... proceed with the sensitive action ...
 */

/**
 * Client IP used for rate limiting and audit logs.
 *
 * SECURITY: X-Forwarded-For / CF-Connecting-IP / Client-IP are plain request
 * headers that any client can set. Trusting them unconditionally let an
 * attacker send a different fake IP on every request and bypass every rate
 * limit (login brute-force, reset-token guessing, registration spam).
 * They are now honoured ONLY when the direct peer (REMOTE_ADDR) is listed in
 * the TRUSTED_PROXIES env var (comma-separated IPs), i.e. when the app really
 * sits behind your own reverse proxy / load balancer.
 */
function client_ip(): string {
    $remote = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $trusted = array_filter(array_map('trim', explode(',', (string) getenv('TRUSTED_PROXIES'))));
    if ($trusted && in_array($remote, $trusted, true)) {
        foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_CLIENT_IP'] as $header) {
            if (!empty($_SERVER[$header])) {
                $ip = trim(explode(',', $_SERVER[$header])[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
    }
    return $remote;
}

/**
 * Checks whether an identifier is currently locked out for an action.
 * Returns the number of seconds remaining if blocked, or 0 if not blocked.
 */
function rate_limit_seconds_remaining(PDO $pdo, string $identifier, string $action): int {
    $stmt = $pdo->prepare(
        "SELECT blocked_until FROM rate_limit_blocks
         WHERE identifier = ? AND action = ? AND blocked_until > NOW()
         ORDER BY blocked_until DESC LIMIT 1"
    );
    $stmt->execute([$identifier, $action]);
    $row = $stmt->fetch();
    if (!$row) {
        return 0;
    }
    return max(0, strtotime($row['blocked_until']) - time());
}

/**
 * Records one attempt and checks it against the allowed rate.
 *
 * @param string $identifier   Usually the client IP, or "ip|email" for
 *                              per-account throttling on top of per-IP.
 * @param string $action       Short label, e.g. 'login', 'register'.
 * @param int    $max_attempts How many attempts are allowed per window.
 * @param int    $window_secs  Sliding window size, in seconds.
 * @param int    $lockout_secs How long to lock out once the limit is hit.
 *
 * @return array{allowed: bool, remaining: int, retry_after: int}
 */
function check_rate_limit(
    PDO $pdo,
    string $identifier,
    string $action,
    int $max_attempts = 5,
    int $window_secs = 300,
    int $lockout_secs = 300
): array {
    // Already locked out from a previous burst?
    $remaining = rate_limit_seconds_remaining($pdo, $identifier, $action);
    if ($remaining > 0) {
        return ['allowed' => false, 'remaining' => 0, 'retry_after' => $remaining];
    }

    // Count attempts inside the sliding window.
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM rate_limits
         WHERE identifier = ? AND action = ?
           AND attempted_at >= (NOW() - INTERVAL ? SECOND)"
    );
    $stmt->execute([$identifier, $action, $window_secs]);
    $count = (int) $stmt->fetchColumn();

    // Log this attempt regardless of outcome.
    $ins = $pdo->prepare("INSERT INTO rate_limits (identifier, action, attempted_at) VALUES (?, ?, NOW())");
    $ins->execute([$identifier, $action]);
    $count++;

    if ($count > $max_attempts) {
        $blockedUntil = date('Y-m-d H:i:s', time() + $lockout_secs);
        $blk = $pdo->prepare(
            "INSERT INTO rate_limit_blocks (identifier, action, blocked_until, reason) VALUES (?, ?, ?, ?)"
        );
        $blk->execute([$identifier, $action, $blockedUntil, "Exceeded $max_attempts attempts in {$window_secs}s"]);

        return ['allowed' => false, 'remaining' => 0, 'retry_after' => $lockout_secs];
    }

    return ['allowed' => true, 'remaining' => $max_attempts - $count, 'retry_after' => 0];
}

/**
 * Convenience wrapper for AJAX endpoints: checks the limit and, if
 * exceeded, immediately sends the standard JSON error response and exits.
 * Uses the client IP as the identifier unless $extra_key is given
 * (e.g. pass the submitted email to also throttle per-account).
 */
function rate_limit_or_die(
    PDO $pdo,
    string $action,
    int $max_attempts = 5,
    int $window_secs = 300,
    int $lockout_secs = 300,
    ?string $extra_key = null
): void {
    $identifier = client_ip() . ($extra_key ? '|' . strtolower($extra_key) : '');
    $result = check_rate_limit($pdo, $identifier, $action, $max_attempts, $window_secs, $lockout_secs);

    if (!$result['allowed']) {
        $mins = max(1, (int) ceil($result['retry_after'] / 60));
        if (function_exists('log_activity')) {
            log_activity($pdo, $_SESSION['user_id'] ?? null, 'rate_limit_blocked', "action=$action identifier=$identifier");
        }
        json_response(false, "Too many attempts. Please try again in {$mins} minute" . ($mins === 1 ? '' : 's') . ".");
    }
}

/**
 * Deletes rate-limit rows/blocks older than their usefulness window.
 * Call occasionally (e.g. from an admin maintenance action or cron)
 * to keep the tables small. Safe to call as often as you like.
 */
function rate_limit_cleanup(PDO $pdo): void {
    $pdo->exec("DELETE FROM rate_limits WHERE attempted_at < (NOW() - INTERVAL 1 DAY)");
    $pdo->exec("DELETE FROM rate_limit_blocks WHERE blocked_until < (NOW() - INTERVAL 1 DAY)");
}
