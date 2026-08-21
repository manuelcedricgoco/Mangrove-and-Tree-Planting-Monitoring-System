-- ============================================================
-- Migration 006: Report status history + assignment
--
-- Citizens have been able to submit illegal-cutting reports since launch,
-- but there was no admin page to review or act on them at all — this adds
-- the missing status-change trail (so history is never lost when an admin
-- updates a report) and lightweight assignment fields.
-- ============================================================

CREATE TABLE IF NOT EXISTS report_status_history (
    history_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    report_id    INT UNSIGNED NOT NULL,
    old_status   VARCHAR(30) NULL,
    new_status   VARCHAR(30) NOT NULL,
    changed_by   INT UNSIGNED NULL,
    remarks      TEXT NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reporthist_report FOREIGN KEY (report_id) REFERENCES reports(report_id) ON DELETE CASCADE,
    CONSTRAINT fk_reporthist_user FOREIGN KEY (changed_by) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_reporthist_report (report_id)
) ENGINE=InnoDB;

ALTER TABLE reports
    ADD COLUMN assigned_to INT UNSIGNED NULL AFTER status,
    ADD COLUMN assigned_by INT UNSIGNED NULL AFTER assigned_to,
    ADD COLUMN assigned_at DATETIME NULL AFTER assigned_by,
    ADD CONSTRAINT fk_reports_assigned_to FOREIGN KEY (assigned_to) REFERENCES users(user_id) ON DELETE SET NULL,
    ADD CONSTRAINT fk_reports_assigned_by FOREIGN KEY (assigned_by) REFERENCES users(user_id) ON DELETE SET NULL;
