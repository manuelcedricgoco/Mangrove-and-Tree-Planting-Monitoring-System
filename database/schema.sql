-- ============================================================
-- Mangrove and Tree Planting Monitoring System
-- Complete MySQL Schema
-- Engine: InnoDB | Charset: utf8mb4
-- ============================================================

CREATE DATABASE IF NOT EXISTS mangrove_monitoring
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mangrove_monitoring;

SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 1. USERS
-- ------------------------------------------------------------
CREATE TABLE users (
    user_id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    first_name        VARCHAR(60)  NOT NULL,
    middle_name       VARCHAR(60)  NULL,
    last_name         VARCHAR(60)  NOT NULL,
    birthdate         DATE         NOT NULL,
    gender            ENUM('Male','Female','Other') NOT NULL,
    address            VARCHAR(255) NOT NULL,
    barangay          VARCHAR(100) NOT NULL,
    municipality      VARCHAR(100) NOT NULL,
    province          VARCHAR(100) NOT NULL,
    phone_number      VARCHAR(20)  NOT NULL,
    email             VARCHAR(150) NOT NULL UNIQUE,
    password_hash     VARCHAR(255) NOT NULL,
    password_reset_token   VARCHAR(64) NULL,
    password_reset_expires DATETIME NULL,
    role              ENUM('admin','volunteer','citizen') NOT NULL DEFAULT 'citizen',
    profile_picture   VARCHAR(255) NULL DEFAULT NULL,
    status            ENUM('pending','active','suspended','archived','rejected') NOT NULL DEFAULT 'active',
    remember_token    VARCHAR(100) NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_role (role),
    INDEX idx_users_status (status),
    INDEX idx_users_barangay (barangay),
    INDEX idx_users_password_reset_token (password_reset_token),
    INDEX idx_users_password_reset_expires (password_reset_expires)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 2. TREE SPECIES
-- ------------------------------------------------------------
CREATE TABLE tree_species (
    species_id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    common_name       VARCHAR(100) NOT NULL,
    scientific_name   VARCHAR(150) NOT NULL,
    category          ENUM('Mangrove','Upland Tree','Fruit Tree','Other') NOT NULL DEFAULT 'Mangrove',
    description       TEXT NULL,
    image_path        VARCHAR(255) NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_species_category (category)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 3. PLANTING SITES
-- ------------------------------------------------------------
CREATE TABLE planting_sites (
    site_id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    site_name         VARCHAR(150) NOT NULL,
    barangay          VARCHAR(100) NOT NULL,
    municipality      VARCHAR(100) NOT NULL,
    province          VARCHAR(100) NOT NULL,
    latitude          DECIMAL(10,7) NOT NULL,
    longitude         DECIMAL(10,7) NOT NULL,
    area_hectares     DECIMAL(8,2)  NULL,
    site_type         ENUM('Coastal','Riverine','Upland','Urban') NOT NULL DEFAULT 'Coastal',
    description       TEXT NULL,
    created_by        INT UNSIGNED NOT NULL,
    status            ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_sites_creator FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE RESTRICT,
    INDEX idx_sites_location (barangay, municipality),
    INDEX idx_sites_coords (latitude, longitude)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 4. VOLUNTEER EVENTS
-- ------------------------------------------------------------
CREATE TABLE volunteer_events (
    event_id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title             VARCHAR(150) NOT NULL,
    description       TEXT NULL,
    site_id           INT UNSIGNED NOT NULL,
    event_date        DATE NOT NULL,
    start_time        TIME NOT NULL,
    end_time          TIME NULL,
    max_volunteers    INT UNSIGNED NOT NULL DEFAULT 50,
    qr_code_token     VARCHAR(64) NOT NULL,
    status            ENUM('upcoming','ongoing','completed','cancelled') NOT NULL DEFAULT 'upcoming',
    created_by        INT UNSIGNED NOT NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_events_site FOREIGN KEY (site_id) REFERENCES planting_sites(site_id) ON DELETE RESTRICT,
    CONSTRAINT fk_events_creator FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE RESTRICT,
    UNIQUE KEY uq_qr_token (qr_code_token),
    INDEX idx_events_date (event_date),
    INDEX idx_events_status (status)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 5. EVENT PARTICIPANTS
-- ------------------------------------------------------------
CREATE TABLE event_participants (
    participant_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id          INT UNSIGNED NOT NULL,
    user_id           INT UNSIGNED NOT NULL,
    registered_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    attendance_status ENUM('registered','attended','absent') NOT NULL DEFAULT 'registered',
    checked_in_at     DATETIME NULL,
    certificate_issued TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_participants_event FOREIGN KEY (event_id) REFERENCES volunteer_events(event_id) ON DELETE CASCADE,
    CONSTRAINT fk_participants_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE RESTRICT,
    UNIQUE KEY uq_event_user (event_id, user_id),
    INDEX idx_participants_status (attendance_status)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 6. PLANTING RECORDS
-- ------------------------------------------------------------
CREATE TABLE planting_records (
    record_id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    volunteer_id      INT UNSIGNED NOT NULL,
    site_id           INT UNSIGNED NOT NULL,
    event_id          INT UNSIGNED NULL,
    species_id        INT UNSIGNED NOT NULL,
    planting_date     DATE NOT NULL,
    quantity          INT UNSIGNED NOT NULL DEFAULT 1,
    latitude          DECIMAL(10,7) NOT NULL,
    longitude         DECIMAL(10,7) NOT NULL,
    barangay          VARCHAR(100) NOT NULL,
    municipality      VARCHAR(100) NOT NULL,
    photo_path        VARCHAR(255) NULL,
    remarks           TEXT NULL,
    status            ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_records_volunteer FOREIGN KEY (volunteer_id) REFERENCES users(user_id) ON DELETE RESTRICT,
    CONSTRAINT fk_records_site FOREIGN KEY (site_id) REFERENCES planting_sites(site_id) ON DELETE RESTRICT,
    CONSTRAINT fk_records_event FOREIGN KEY (event_id) REFERENCES volunteer_events(event_id) ON DELETE SET NULL,
    CONSTRAINT fk_records_species FOREIGN KEY (species_id) REFERENCES tree_species(species_id) ON DELETE RESTRICT,
    INDEX idx_records_date (planting_date),
    INDEX idx_records_status (status),
    INDEX idx_records_location (barangay, municipality),
    INDEX idx_records_site_status (site_id, status),
    INDEX idx_records_volunteer_status (volunteer_id, status)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 7. SURVIVAL MONITORING
-- ------------------------------------------------------------
CREATE TABLE survival_monitoring (
    monitoring_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    record_id         INT UNSIGNED NOT NULL,
    monitoring_date   DATE NOT NULL,
    healthy_count     INT UNSIGNED NOT NULL DEFAULT 0,
    dead_count        INT UNSIGNED NOT NULL DEFAULT 0,
    missing_count     INT UNSIGNED NOT NULL DEFAULT 0,
    growth_stage      ENUM('Seedling','Sapling','Juvenile','Mature') NOT NULL DEFAULT 'Seedling',
    survival_rate     DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    notes             TEXT NULL,
    recorded_by       INT UNSIGNED NOT NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_survival_record FOREIGN KEY (record_id) REFERENCES planting_records(record_id) ON DELETE CASCADE,
    CONSTRAINT fk_survival_recorder FOREIGN KEY (recorded_by) REFERENCES users(user_id) ON DELETE RESTRICT,
    INDEX idx_survival_date (monitoring_date),
    INDEX idx_survival_rate (survival_rate),
    INDEX idx_survival_record_latest (record_id, monitoring_date, monitoring_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 8. ILLEGAL CUTTING REPORTS (citizen reports)
-- ------------------------------------------------------------
CREATE TABLE reports (
    report_id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reported_by       INT UNSIGNED NOT NULL,
    report_type       ENUM('illegal_cutting','system_report') NOT NULL DEFAULT 'illegal_cutting',
    title             VARCHAR(150) NOT NULL,
    description       TEXT NOT NULL,
    latitude          DECIMAL(10,7) NULL,
    longitude         DECIMAL(10,7) NULL,
    barangay          VARCHAR(100) NULL,
    municipality      VARCHAR(100) NULL,
    evidence_path     VARCHAR(255) NULL,
    status            ENUM('pending','under_review','resolved','dismissed') NOT NULL DEFAULT 'pending',
    assigned_to       INT UNSIGNED NULL,
    assigned_by       INT UNSIGNED NULL,
    assigned_at       DATETIME NULL,
    admin_remarks     TEXT NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_reports_user FOREIGN KEY (reported_by) REFERENCES users(user_id) ON DELETE RESTRICT,
    CONSTRAINT fk_reports_assigned_to FOREIGN KEY (assigned_to) REFERENCES users(user_id) ON DELETE SET NULL,
    CONSTRAINT fk_reports_assigned_by FOREIGN KEY (assigned_by) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_reports_status (status),
    INDEX idx_reports_type (report_type),
    INDEX idx_reports_assigned (assigned_to, status)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 8B. REPORT STATUS HISTORY
-- ------------------------------------------------------------
CREATE TABLE report_status_history (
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

-- ------------------------------------------------------------
-- 9. NOTIFICATIONS
-- ------------------------------------------------------------
CREATE TABLE notifications (
    notification_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id           INT UNSIGNED NOT NULL,
    title             VARCHAR(150) NOT NULL,
    message           TEXT NOT NULL,
    type              ENUM('success','warning','info','danger') NOT NULL DEFAULT 'info',
    is_read           TINYINT(1) NOT NULL DEFAULT 0,
    link              VARCHAR(255) NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_notif_user_read (user_id, is_read)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 10. ACTIVITY LOGS
-- ------------------------------------------------------------
CREATE TABLE activity_logs (
    log_id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id           INT UNSIGNED NULL,
    action            VARCHAR(150) NOT NULL,
    details           TEXT NULL,
    ip_address        VARCHAR(45) NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_logs_action (action),
    INDEX idx_logs_created (created_at)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 11. LOGIN ACTIVITY / SECURITY TRACKING
-- ------------------------------------------------------------
CREATE TABLE login_activity (
    login_id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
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
    is_suspicious       TINYINT(1) NOT NULL DEFAULT 0,
    suspicious_reason  VARCHAR(255) NULL,
    created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_login_activity_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_login_activity_user (user_id),
    INDEX idx_login_activity_status (status),
    INDEX idx_login_activity_created (created_at),
    INDEX idx_login_activity_ip (ip_address),
    INDEX idx_login_activity_suspicious (is_suspicious)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 11B. VOLUNTEER REQUESTS (citizen -> volunteer role change)
-- ------------------------------------------------------------
CREATE TABLE volunteer_requests (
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

-- ------------------------------------------------------------
-- 12. RATE LIMITING (Layer 9)
-- ------------------------------------------------------------
CREATE TABLE rate_limits (
    limit_id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    identifier         VARCHAR(150) NOT NULL,
    action             VARCHAR(60)  NOT NULL,
    attempted_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_rate_limits_lookup (identifier, action, attempted_at),
    INDEX idx_rate_limits_cleanup (attempted_at)
) ENGINE=InnoDB;

CREATE TABLE rate_limit_blocks (
    block_id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    identifier          VARCHAR(150) NOT NULL,
    action              VARCHAR(60)  NOT NULL,
    blocked_until       DATETIME NOT NULL,
    reason              VARCHAR(255) NULL,
    created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_rate_blocks_lookup (identifier, action, blocked_until)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 13. MIGRATION TRACKING (used by database/run_migrations.php)
-- A fresh install from this file already contains migrations 001-006 and
-- 008, so they are pre-marked as applied. 007 (demo data) is optional.
-- ------------------------------------------------------------
CREATE TABLE schema_migrations (
    filename    VARCHAR(190) NOT NULL PRIMARY KEY,
    applied_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO schema_migrations (filename) VALUES
 ('001_add_password_reset_tokens.sql'),
 ('002_add_login_activity.sql'),
 ('003_add_rate_limiting.sql'),
 ('004_fix_cascade_deletes.sql'),
 ('005_add_volunteer_requests.sql'),
 ('006_add_report_status_history.sql'),
 ('008_add_monitoring_indexes.sql');

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- SEED / DUMMY DATA
-- ============================================================

-- ------------------------------------------------------------
-- USERS (1 admin, 4 volunteers, 4 citizens)
-- Default admin account email: admin@mangrove.gov.ph
-- The seeded password hashes below are PLACEHOLDERS that match no password.
-- After importing, set a real admin password from the command line:
--   php database/set_password.php admin@mangrove.gov.ph
-- ------------------------------------------------------------
INSERT INTO users
(first_name, middle_name, last_name, birthdate, gender, address, barangay, municipality, province, phone_number, email, password_hash, role, status)
VALUES
('System', NULL, 'Administrator', '1990-01-01', 'Other', 'City Hall', 'Poblacion', 'Sample Municipality', 'Sample Province', '09171234567',
 'admin@mangrove.gov.ph', '$2y$10$92Iy8x6P1J1kK3F0m9m0Gu3S1FZ6z1uS9y7Q4z1e1U1Wf1cV3s5Zu', 'admin', 'active'),

('Juan', 'Santos', 'Dela Cruz', '1995-03-14', 'Male', '12 Mabini St.', 'Poblacion', 'Sample Municipality', 'Sample Province', '09181112222',
 'juan.delacruz@example.com', '$2y$10$92Iy8x6P1J1kK3F0m9m0Gu3S1FZ6z1uS9y7Q4z1e1U1Wf1cV3s5Zu', 'volunteer', 'active'),

('Maria', 'Reyes', 'Santos', '1998-07-22', 'Female', '45 Rizal Ave.', 'San Isidro', 'Sample Municipality', 'Sample Province', '09182223333',
 'maria.santos@example.com', '$2y$10$92Iy8x6P1J1kK3F0m9m0Gu3S1FZ6z1uS9y7Q4z1e1U1Wf1cV3s5Zu', 'volunteer', 'active'),

('Pedro', 'Garcia', 'Ramos', '1992-11-05', 'Male', '78 Bonifacio St.', 'Malinis', 'Sample Municipality', 'Sample Province', '09183334444',
 'pedro.ramos@example.com', '$2y$10$92Iy8x6P1J1kK3F0m9m0Gu3S1FZ6z1uS9y7Q4z1e1U1Wf1cV3s5Zu', 'volunteer', 'active'),

('Ana', 'Lopez', 'Villanueva', '2000-02-18', 'Female', '9 Mangrove Rd.', 'Poblacion', 'Sample Municipality', 'Sample Province', '09184445555',
 'ana.villanueva@example.com', '$2y$10$92Iy8x6P1J1kK3F0m9m0Gu3S1FZ6z1uS9y7Q4z1e1U1Wf1cV3s5Zu', 'volunteer', 'pending'),

('Carlos', 'Torres', 'Mendoza', '1988-05-30', 'Male', '23 Sampaguita St.', 'San Isidro', 'Sample Municipality', 'Sample Province', '09185556666',
 'carlos.mendoza@example.com', '$2y$10$92Iy8x6P1J1kK3F0m9m0Gu3S1FZ6z1uS9y7Q4z1e1U1Wf1cV3s5Zu', 'citizen', 'active'),

('Liza', 'Bautista', 'Fernandez', '1996-09-09', 'Female', '5 Coastal Ave.', 'Malinis', 'Sample Municipality', 'Sample Province', '09186667777',
 'liza.fernandez@example.com', '$2y$10$92Iy8x6P1J1kK3F0m9m0Gu3S1FZ6z1uS9y7Q4z1e1U1Wf1cV3s5Zu', 'citizen', 'active'),

('Michael', 'Cruz', 'Aquino', '1993-12-01', 'Male', '31 Del Pilar St.', 'Poblacion', 'Sample Municipality', 'Sample Province', '09187778888',
 'michael.aquino@example.com', '$2y$10$92Iy8x6P1J1kK3F0m9m0Gu3S1FZ6z1uS9y7Q4z1e1U1Wf1cV3s5Zu', 'citizen', 'suspended'),

('Grace', 'Navarro', 'Pascual', '1999-04-27', 'Female', '17 Seaside St.', 'San Isidro', 'Sample Municipality', 'Sample Province', '09188889999',
 'grace.pascual@example.com', '$2y$10$92Iy8x6P1J1kK3F0m9m0Gu3S1FZ6z1uS9y7Q4z1e1U1Wf1cV3s5Zu', 'citizen', 'active');

-- ------------------------------------------------------------
-- TREE SPECIES
-- ------------------------------------------------------------
INSERT INTO tree_species (common_name, scientific_name, category, description) VALUES
('Bakhaw Lalaki', 'Rhizophora apiculata', 'Mangrove', 'Common red mangrove species, ideal for coastal reforestation.'),
('Bakhaw Babae', 'Rhizophora mucronata', 'Mangrove', 'Red mangrove with large propagules, high survival rate.'),
('Pagatpat', 'Sonneratia alba', 'Mangrove', 'Grows in seaward zones, tolerant of strong wave action.'),
('Api-api', 'Avicennia marina', 'Mangrove', 'Pioneer species, tolerant of high salinity.'),
('Narra', 'Pterocarpus indicus', 'Upland Tree', 'Philippine national tree, used in upland reforestation.'),
('Molave', 'Vitex parviflora', 'Upland Tree', 'Hardwood species native to the Philippines.'),
('Mangga', 'Mangifera indica', 'Fruit Tree', 'Common fruit-bearing tree used in agroforestry programs.');

-- ------------------------------------------------------------
-- PLANTING SITES
-- ------------------------------------------------------------
INSERT INTO planting_sites (site_name, barangay, municipality, province, latitude, longitude, area_hectares, site_type, description, created_by, status) VALUES
('Coastal Rehabilitation Site A', 'Poblacion', 'Sample Municipality', 'Sample Province', 14.5995000, 120.9842000, 2.50, 'Coastal', 'Primary mangrove rehabilitation site along the coastline.', 1, 'active'),
('San Isidro Riverbank Site', 'San Isidro', 'Sample Municipality', 'Sample Province', 14.6100000, 120.9700000, 1.75, 'Riverine', 'Riverbank stabilization project using mangrove buffer.', 1, 'active'),
('Malinis Estuary Site', 'Malinis', 'Sample Municipality', 'Sample Province', 14.5850000, 120.9950000, 3.20, 'Coastal', 'Estuary rehabilitation with mixed mangrove species.', 2, 'active'),
('Upland Reforestation Zone B', 'Poblacion', 'Sample Municipality', 'Sample Province', 14.6200000, 120.9600000, 4.00, 'Upland', 'Upland tree planting for erosion control.', 1, 'inactive');

-- ------------------------------------------------------------
-- VOLUNTEER EVENTS
-- ------------------------------------------------------------
INSERT INTO volunteer_events (title, description, site_id, event_date, start_time, end_time, max_volunteers, qr_code_token, status, created_by) VALUES
('Coastal Cleanup and Planting Day', 'Community mangrove planting and shoreline cleanup activity.', 1, '2026-06-15', '07:00:00', '11:00:00', 60, 'QR-EVT-0001-A1B2C3D4', 'completed', 1),
('San Isidro Riverbank Planting', 'Riverbank stabilization planting with local volunteers.', 2, '2026-07-20', '06:30:00', '10:30:00', 40, 'QR-EVT-0002-B2C3D4E5', 'completed', 1),
('Malinis Estuary Restoration', 'Mixed mangrove species planting along the estuary.', 3, '2026-08-10', '07:00:00', '11:30:00', 50, 'QR-EVT-0003-C3D4E5F6', 'upcoming', 2),
('Youth Environmental Day', 'School partnership planting activity for youth volunteers.', 1, '2026-09-05', '08:00:00', '12:00:00', 80, 'QR-EVT-0004-D4E5F6G7', 'upcoming', 1);

-- ------------------------------------------------------------
-- EVENT PARTICIPANTS
-- ------------------------------------------------------------
INSERT INTO event_participants (event_id, user_id, attendance_status, checked_in_at, certificate_issued) VALUES
(1, 2, 'attended', '2026-06-15 06:55:00', 1),
(1, 3, 'attended', '2026-06-15 07:02:00', 1),
(1, 4, 'absent', NULL, 0),
(2, 3, 'attended', '2026-07-20 06:28:00', 1),
(2, 4, 'attended', '2026-07-20 06:40:00', 1),
(3, 2, 'registered', NULL, 0),
(3, 5, 'registered', NULL, 0),
(4, 2, 'registered', NULL, 0),
(4, 3, 'registered', NULL, 0);

-- ------------------------------------------------------------
-- PLANTING RECORDS
-- ------------------------------------------------------------
INSERT INTO planting_records (volunteer_id, site_id, event_id, species_id, planting_date, quantity, latitude, longitude, barangay, municipality, photo_path, remarks, status) VALUES
(2, 1, 1, 1, '2026-06-15', 150, 14.5996000, 120.9843000, 'Poblacion', 'Sample Municipality', 'planting/rec1.jpg', 'Planted along the northern shoreline.', 'verified'),
(3, 1, 1, 2, '2026-06-15', 120, 14.5994000, 120.9841000, 'Poblacion', 'Sample Municipality', 'planting/rec2.jpg', 'Good soil condition observed.', 'verified'),
(3, 2, 2, 3, '2026-07-20', 90, 14.6101000, 120.9701000, 'San Isidro', 'Sample Municipality', 'planting/rec3.jpg', 'Riverbank area, moderate current.', 'verified'),
(4, 2, 2, 4, '2026-07-20', 75, 14.6099000, 120.9699000, 'San Isidro', 'Sample Municipality', 'planting/rec4.jpg', NULL, 'pending'),
(2, 3, NULL, 1, '2026-05-02', 60, 14.5851000, 120.9951000, 'Malinis', 'Sample Municipality', NULL, 'Independent planting activity, not tied to an event.', 'pending');

-- ------------------------------------------------------------
-- SURVIVAL MONITORING
-- ------------------------------------------------------------
INSERT INTO survival_monitoring (record_id, monitoring_date, healthy_count, dead_count, missing_count, growth_stage, survival_rate, notes, recorded_by) VALUES
(1, '2026-07-15', 130, 15, 5, 'Sapling', 86.67, 'Overall healthy growth, some losses due to strong tides.', 2),
(1, '2026-08-15', 125, 20, 5, 'Sapling', 83.33, 'Slight decline, recommend replanting in eroded areas.', 2),
(2, '2026-07-15', 110, 8, 2, 'Sapling', 91.67, 'Strong survival rate observed.', 3),
(3, '2026-08-20', 80, 6, 4, 'Seedling', 88.89, 'Early growth stage monitoring.', 3);

-- ------------------------------------------------------------
-- REPORTS (illegal cutting / system reports)
-- ------------------------------------------------------------
INSERT INTO reports (reported_by, report_type, title, description, latitude, longitude, barangay, municipality, evidence_path, status, admin_remarks) VALUES
(6, 'illegal_cutting', 'Unauthorized mangrove cutting near estuary', 'Observed several cut mangrove trees near the Malinis estuary boardwalk.', 14.5848000, 120.9948000, 'Malinis', 'Sample Municipality', 'gallery/rep1.jpg', 'under_review', NULL),
(7, 'illegal_cutting', 'Suspicious clearing activity at riverbank', 'Saw workers clearing vegetation without visible permits along the river.', 14.6102000, 120.9702000, 'San Isidro', 'Sample Municipality', 'gallery/rep2.jpg', 'pending', NULL),
(9, 'system_report', 'App map not loading on mobile', 'The site map on the citizen portal fails to load on mobile browsers.', NULL, NULL, NULL, NULL, NULL, 'resolved', 'Fixed by updating the map API key configuration.');

-- ------------------------------------------------------------
-- NOTIFICATIONS
-- ------------------------------------------------------------
INSERT INTO notifications (user_id, title, message, type, is_read, link) VALUES
(2, 'Event Reminder', 'Your registered event "Malinis Estuary Restoration" is coming up on Aug 10.', 'info', 0, '/events/3'),
(3, 'Certificate Ready', 'Your certificate for "San Isidro Riverbank Planting" is now available.', 'success', 0, '/certificates/2'),
(6, 'Report Update', 'Your report "Unauthorized mangrove cutting near estuary" is now under review.', 'warning', 1, '/reports/1'),
(1, 'New Report Submitted', 'A new illegal cutting report was submitted by Liza Fernandez.', 'danger', 0, '/admin/reports/2');

-- ------------------------------------------------------------
-- ACTIVITY LOGS
-- ------------------------------------------------------------
INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES
(1, 'login', 'Admin logged in successfully.', '192.168.1.10'),
(2, 'register_event', 'Registered for event ID 1 (Coastal Cleanup and Planting Day).', '192.168.1.21'),
(3, 'submit_planting_record', 'Submitted planting record ID 2 at Site 1.', '192.168.1.22'),
(6, 'submit_report', 'Submitted illegal cutting report ID 1.', '192.168.1.30'),
(1, 'update_report_status', 'Updated report ID 1 status to under_review.', '192.168.1.10');
