-- ============================================================
-- Migration: Add Rate Limiting (Layer 9)
-- Tracks request attempts per identifier (IP address, or
-- IP+email) per action, so brute-force logins, registration
-- spam, password-reset abuse, and repeated form submissions
-- can be throttled with a sliding time window.
-- ============================================================

CREATE TABLE rate_limits (
    limit_id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    identifier         VARCHAR(150) NOT NULL,   -- e.g. IP address, or "ip|email"
    action             VARCHAR(60)  NOT NULL,   -- e.g. 'login', 'register', 'report_submit'
    attempted_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_rate_limits_lookup (identifier, action, attempted_at),
    INDEX idx_rate_limits_cleanup (attempted_at)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Blocklist: records when an identifier gets temporarily
-- locked out after exceeding the limit, and why. Lets the
-- admin see rate-limit lockouts in one place (and lets us
-- return a precise "try again in Xm" message).
-- ------------------------------------------------------------
CREATE TABLE rate_limit_blocks (
    block_id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    identifier          VARCHAR(150) NOT NULL,
    action              VARCHAR(60)  NOT NULL,
    blocked_until       DATETIME NOT NULL,
    reason              VARCHAR(255) NULL,
    created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_rate_blocks_lookup (identifier, action, blocked_until)
) ENGINE=InnoDB;
