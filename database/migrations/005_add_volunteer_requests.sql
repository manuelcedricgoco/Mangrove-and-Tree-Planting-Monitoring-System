-- ============================================================
-- Migration 005: Dedicated volunteer request table
--
-- Volunteer ("become a volunteer") requests were previously tracked only
-- as a row in activity_logs, which is meant to be an audit trail, not
-- business-data storage — it has no status, no admin remarks, and
-- nothing stops a citizen from submitting the request again after being
-- rejected. This gives requests a proper lifecycle.
-- ============================================================

CREATE TABLE IF NOT EXISTS volunteer_requests (
    request_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NOT NULL,
    status          ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
    reason          TEXT NULL,
    admin_id        INT UNSIGNED NULL,
    admin_remarks   TEXT NULL,
    requested_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at     DATETIME NULL,
    CONSTRAINT fk_volreq_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE RESTRICT,
    CONSTRAINT fk_volreq_admin FOREIGN KEY (admin_id) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_volreq_status (status),
    INDEX idx_volreq_user (user_id)
) ENGINE=InnoDB;
