-- ============================================================
-- Migration: Add Login Activity / Security Tracking
-- Records every login attempt (successful or failed) with
-- device, browser, OS, IP, approximate location, and
-- suspicious-activity flags. Never stores passwords.
-- ============================================================

CREATE TABLE login_activity (
    login_id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id            INT UNSIGNED NULL,
    email_attempted    VARCHAR(150) NOT NULL,
    status             ENUM('success','failed') NOT NULL,
    failure_reason     VARCHAR(150) NULL,
    ip_address         VARCHAR(45) NULL,
    user_agent         VARCHAR(255) NULL,
    device_type        ENUM('Desktop','Mobile','Tablet','Unknown') NOT NULL DEFAULT 'Unknown',
    browser            VARCHAR(60) NULL,
    operating_system   VARCHAR(60) NULL,
    approx_location    VARCHAR(150) NULL,
    is_suspicious      TINYINT(1) NOT NULL DEFAULT 0,
    suspicious_reason  VARCHAR(255) NULL,
    created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_login_activity_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_login_activity_user (user_id),
    INDEX idx_login_activity_status (status),
    INDEX idx_login_activity_created (created_at),
    INDEX idx_login_activity_ip (ip_address),
    INDEX idx_login_activity_suspicious (is_suspicious)
) ENGINE=InnoDB;
