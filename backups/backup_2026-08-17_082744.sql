-- ============================================================
-- Mangrove & Tree Planting Monitoring System — Database Backup
-- Generated: 2026-08-17 08:27:44 (triggered by: admin:12)
-- ============================================================

SET FOREIGN_KEY_CHECKS=0;

-- ------------------------------------------------------------
-- Table: activity_logs
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `activity_logs`;
CREATE TABLE `activity_logs` (
  `log_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `action` varchar(150) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`log_id`),
  KEY `fk_logs_user` (`user_id`),
  KEY `idx_logs_action` (`action`),
  KEY `idx_logs_created` (`created_at`),
  CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=110 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `activity_logs` (`log_id`,`user_id`,`action`,`details`,`ip_address`,`created_at`) VALUES
('1','1','login','Admin logged in successfully.','192.168.1.10','2026-08-06 17:18:16'),
('2',NULL,'register_event','Registered for event ID 1 (Coastal Cleanup and Planting Day).','192.168.1.21','2026-08-06 17:18:16'),
('3','3','submit_planting_record','Submitted planting record ID 2 at Site 1.','192.168.1.22','2026-08-06 17:18:16'),
('4','6','submit_report','Submitted illegal cutting report ID 1.','192.168.1.30','2026-08-06 17:18:16'),
('5','1','update_report_status','Updated report ID 1 status to under_review.','192.168.1.10','2026-08-06 17:18:16'),
('6','5','logout','User logged out.','::1','2026-08-06 17:50:48'),
('7','10','register','New volunteer account registered.','::1','2026-08-07 11:29:16'),
('8','10','login_success','User logged in.','::1','2026-08-07 11:29:33'),
('9','11','register','New citizen account registered.','::1','2026-08-07 17:18:07'),
('10','11','login_success','User logged in.','::1','2026-08-07 17:18:15'),
('11','11','report_submit','Filed illegal cutting report: Illegal Cutting of Trees Near Coastal Area','::1','2026-08-07 17:25:58'),
('12',NULL,'login_failed','Failed login attempt for email: manuelcedricgoco64@gmail.com','::1','2026-08-15 09:58:37'),
('13',NULL,'login_failed','Failed login attempt for email: manuelcedricgoco64@gmail.com','::1','2026-08-15 09:58:43'),
('14',NULL,'login_failed','Failed login attempt for email: manuelcedricgoco64@gmail.com','::1','2026-08-15 09:58:45'),
('15',NULL,'login_failed','Failed login attempt for email: manuelcedricgoco64@gmail.com','::1','2026-08-15 09:58:46'),
('16','11','login_success','User logged in.','::1','2026-08-15 09:58:59'),
('17','11','logout','User logged out.','::1','2026-08-15 10:01:41'),
('18',NULL,'login_failed','Failed login attempt for email: manuelcedricgoco64@gmail.com','::1','2026-08-15 10:02:21'),
('19',NULL,'login_failed','Failed login attempt for email: manuelcedricgoco64@gmail.com','::1','2026-08-15 21:33:09'),
('20','11','login_success','User logged in.','::1','2026-08-15 21:33:20'),
('21','11','logout','User logged out.','::1','2026-08-15 21:33:53'),
('22','10','login_success','User logged in.','::1','2026-08-15 21:34:08'),
('23','10','event_join','Joined event #3','::1','2026-08-15 21:34:50'),
('24','10','logout','User logged out.','::1','2026-08-15 21:35:04'),
('25',NULL,'login_failed','Failed login attempt for email: manuelcedricgoco64@gmail.com','::1','2026-08-15 21:35:13'),
('26','1','login_failed','Failed login attempt for email: admin@mangrove.gov.ph','::1','2026-08-15 21:36:29'),
('27','1','login_failed','Failed login attempt for email: admin@mangrove.gov.ph','::1','2026-08-15 21:38:51'),
('28','1','login_failed','Failed login attempt for email: admin@mangrove.gov.ph','::1','2026-08-15 21:41:41'),
('29','1','login_failed','Failed login attempt for email: admin@mangrove.gov.ph','::1','2026-08-15 21:41:46'),
('30','1','login_failed','Failed login attempt for email: admin@mangrove.gov.ph','::1','2026-08-15 21:42:02'),
('31','1','login_failed','Failed login attempt for email: admin@mangrove.gov.ph','::1','2026-08-15 21:42:05'),
('32','1','login_failed','Failed login attempt for email: admin@mangrove.gov.ph','::1','2026-08-15 21:42:05'),
('33','11','login_success','User logged in.','::1','2026-08-15 21:56:32'),
('34','11','logout','User logged out.','::1','2026-08-15 22:00:26'),
('35','10','login_success','User logged in.','::1','2026-08-15 22:00:37'),
('36','10','logout','User logged out.','::1','2026-08-15 22:08:07'),
('37','12','register','New admin account registered.','::1','2026-08-15 22:10:39'),
('38','12','login_success','User logged in.','::1','2026-08-15 22:10:46'),
('39','12','logout','User logged out.','::1','2026-08-15 22:16:16'),
('40','12','login_success','User logged in.','::1','2026-08-15 22:17:39'),
('41','12','login_success','User logged in.','::1','2026-08-16 09:14:05'),
('42','12','logout','User logged out.','::1','2026-08-16 09:16:43'),
('43','12','login_success','User logged in.','::1','2026-08-16 09:16:48'),
('44','12','logout','User logged out.','::1','2026-08-16 09:17:51'),
('45','12','login_success','User logged in.','::1','2026-08-16 09:18:23'),
('46','12','user_suspend','Performed \'suspend\' on user #12','::1','2026-08-16 09:24:31'),
('47','12','user_activate','Performed \'activate\' on user #12','::1','2026-08-16 09:24:37'),
('48','12','logout','User logged out.','::1','2026-08-16 09:49:15'),
('49',NULL,'password_reset_requested','Password reset requested for email: manuelcedricgoco64@gmail.com',NULL,'2026-08-16 10:13:10'),
('50',NULL,'password_reset_requested','Password reset requested for email: manuelcedricgoco64@gmail.com',NULL,'2026-08-16 10:36:26'),
('51',NULL,'password_reset_requested','Password reset requested for email: manuelcedricgoco64@gmail.com',NULL,'2026-08-16 10:48:09'),
('52',NULL,'password_reset_requested','Password reset requested for email: manuelcedricgoco64@gmail.com',NULL,'2026-08-16 10:54:12'),
('53',NULL,'password_reset_requested','Password reset requested for email: manuelcedricgoco64@gmail.com',NULL,'2026-08-16 10:55:34'),
('54','12','password_reset','Password successfully reset',NULL,'2026-08-16 10:56:00'),
('55','12','login_failed','Failed login attempt for email: manuelcedricgoco64@gmail.com','::1','2026-08-16 10:56:35'),
('56','12','login_success','User logged in.','::1','2026-08-16 10:56:41'),
('57','12','user_suspend','Performed \'suspend\' on user #11','::1','2026-08-16 11:13:26'),
('58','12','user_activate','Performed \'activate\' on user #11','::1','2026-08-16 11:13:29'),
('59','12','user_suspend','Performed \'suspend\' on user #11','::1','2026-08-16 11:33:33'),
('60','12','user_activate','Performed \'activate\' on user #11','::1','2026-08-16 11:33:35'),
('61','12','user_make_volunteer','Performed \'make_volunteer\' on user #11','::1','2026-08-16 11:34:38'),
('62','12','user_suspend','Performed \'suspend\' on user #9','::1','2026-08-16 11:34:51'),
('63','12','user_activate','Performed \'activate\' on user #9','::1','2026-08-16 11:34:55'),
('64','12','user_suspend','Performed \'suspend\' on user #11','::1','2026-08-16 11:35:23'),
('65','12','user_activate','Performed \'activate\' on user #11','::1','2026-08-16 11:35:25'),
('66','12','user_reject','Performed \'reject\' on user #5','::1','2026-08-16 11:35:32'),
('67','12','user_activate','Performed \'activate\' on user #5','::1','2026-08-16 11:35:38'),
('68','12','user_suspend','Performed \'suspend\' on user #5','::1','2026-08-16 11:42:27'),
('69','12','user_make_volunteer','Performed \'make_volunteer\' on user #7','::1','2026-08-16 11:43:06'),
('70','12','site_archive','Archived planting site #4','::1','2026-08-16 11:43:25'),
('71','12','user_suspend','Performed \'suspend\' on user #11','::1','2026-08-16 11:45:45'),
('72','12','user_activate','Performed \'activate\' on user #11','::1','2026-08-16 11:45:47'),
('73','12','login_success','User logged in.','::1','2026-08-16 12:54:25'),
('74','12','user_suspend','Performed \'suspend\' on user #11','::1','2026-08-16 12:58:02'),
('75','12','user_activate','Performed \'activate\' on user #11','::1','2026-08-16 12:58:04'),
('76','12','user_archive','Performed \'archive\' on user #11','::1','2026-08-16 13:20:06'),
('77','12','user_activate','Performed \'activate\' on user #11','::1','2026-08-16 13:20:49'),
('78','12','user_archive','Performed \'archive\' on user #8','::1','2026-08-16 13:21:19'),
('79','12','user_activate','Performed \'activate\' on user #8','::1','2026-08-16 13:21:26'),
('80','12','record_verify','Record #5 marked verified','::1','2026-08-16 13:24:45'),
('81','12','user_archive','Performed \'archive\' on user #11','::1','2026-08-16 13:28:37'),
('82','12','user_activate','Performed \'activate\' on user #11','::1','2026-08-16 13:28:48'),
('83','12','user_suspend','Performed \'suspend\' on user #11','::1','2026-08-16 13:28:52'),
('84','12','logout','User logged out.','::1','2026-08-16 13:28:55'),
('85','12','login_success','User logged in.','::1','2026-08-16 13:29:45'),
('86','12','user_activate','Performed \'activate\' on user #11','::1','2026-08-16 13:30:20'),
('87','12','user_archive','Performed \'archive\' on user #11','::1','2026-08-16 13:30:23'),
('88','12','logout','User logged out.','::1','2026-08-16 13:30:28'),
('89','11','login_success','User logged in.','::1','2026-08-16 13:30:36'),
('90','11','logout','User logged out.','::1','2026-08-16 13:30:49'),
('91','12','login_success','User logged in.','::1','2026-08-16 13:30:57'),
('92','12','logout','User logged out.','::1','2026-08-16 13:52:24'),
('93','12','login_failed','Failed login attempt for email: manuelcedricgoco64@gmail.com','::1','2026-08-16 13:52:31'),
('94','12','login_success','User logged in.','::1','2026-08-16 13:52:38'),
('95','12','logout','User logged out.','::1','2026-08-16 13:52:44'),
('96','12','login_success','User logged in.','::1','2026-08-16 13:53:02'),
('97','12','login_success','User logged in.','::1','2026-08-17 07:11:37'),
('98','12','user_suspend','Performed \'suspend\' on user #1','::1','2026-08-17 07:12:00'),
('99','12','user_activate','Performed \'activate\' on user #1','::1','2026-08-17 07:12:03'),
('100','12','user_activate','Performed \'activate\' on user #11','::1','2026-08-17 07:12:20'),
('101','12','user_archive','Performed \'archive\' on user #4','::1','2026-08-17 07:12:37'),
('102','12','user_activate','Performed \'activate\' on user #4','::1','2026-08-17 07:12:46'),
('103','12','record_verify','Record #4 marked verified','::1','2026-08-17 07:15:25'),
('104','12','user_delete','Performed \'delete\' on user #2','::1','2026-08-17 07:26:58'),
('105','12','logout','User logged out.','::1','2026-08-17 07:48:23'),
('106','11','login_failed','Failed login attempt for email: james@gmail.com','::1','2026-08-17 07:48:33'),
('107','11','login_failed','Failed login attempt for email: james@gmail.com','::1','2026-08-17 07:48:35'),
('108','12','login_success','User logged in.','::1','2026-08-17 07:48:45'),
('109','12','login_success','User logged in.','::1','2026-08-17 08:25:31');

-- ------------------------------------------------------------
-- Table: event_participants
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `event_participants`;
CREATE TABLE `event_participants` (
  `participant_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `event_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `registered_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `attendance_status` enum('registered','attended','absent') NOT NULL DEFAULT 'registered',
  `checked_in_at` datetime DEFAULT NULL,
  `certificate_issued` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`participant_id`),
  UNIQUE KEY `uq_event_user` (`event_id`,`user_id`),
  KEY `fk_participants_user` (`user_id`),
  KEY `idx_participants_status` (`attendance_status`),
  CONSTRAINT `fk_participants_event` FOREIGN KEY (`event_id`) REFERENCES `volunteer_events` (`event_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_participants_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `event_participants` (`participant_id`,`event_id`,`user_id`,`registered_at`,`attendance_status`,`checked_in_at`,`certificate_issued`) VALUES
('2','1','3','2026-08-06 17:18:16','attended','2026-06-15 07:02:00','1'),
('3','1','4','2026-08-06 17:18:16','absent',NULL,'0'),
('4','2','3','2026-08-06 17:18:16','attended','2026-07-20 06:28:00','1'),
('5','2','4','2026-08-06 17:18:16','attended','2026-07-20 06:40:00','1'),
('9','4','3','2026-08-06 17:18:16','registered',NULL,'0');

-- ------------------------------------------------------------
-- Table: login_activity
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `login_activity`;
CREATE TABLE `login_activity` (
  `login_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `email_attempted` varchar(150) NOT NULL,
  `status` enum('success','failed') NOT NULL,
  `failure_reason` varchar(150) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `device_type` enum('Desktop','Mobile','Tablet','Unknown') NOT NULL DEFAULT 'Unknown',
  `browser` varchar(60) DEFAULT NULL,
  `operating_system` varchar(60) DEFAULT NULL,
  `approx_location` varchar(150) DEFAULT NULL,
  `is_suspicious` tinyint(1) NOT NULL DEFAULT 0,
  `suspicious_reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`login_id`),
  KEY `idx_login_activity_user` (`user_id`),
  KEY `idx_login_activity_status` (`status`),
  KEY `idx_login_activity_created` (`created_at`),
  KEY `idx_login_activity_ip` (`ip_address`),
  KEY `idx_login_activity_suspicious` (`is_suspicious`),
  CONSTRAINT `fk_login_activity_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `login_activity` (`login_id`,`user_id`,`email_attempted`,`status`,`failure_reason`,`ip_address`,`user_agent`,`device_type`,`browser`,`operating_system`,`approx_location`,`is_suspicious`,`suspicious_reason`,`created_at`) VALUES
('1','11','james@gmail.com','failed','Invalid email or password','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36','Desktop','Chrome 151.0.0.0','Windows 10/11','Local / Private Network','0',NULL,'2026-08-17 07:48:33'),
('2','11','james@gmail.com','failed','Invalid email or password','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36','Desktop','Chrome 151.0.0.0','Windows 10/11','Local / Private Network','0',NULL,'2026-08-17 07:48:35'),
('3','12','manuelcedricgoco64@gmail.com','success',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36','Desktop','Chrome 151.0.0.0','Windows 10/11','Local / Private Network','0',NULL,'2026-08-17 07:48:45'),
('4','12','manuelcedricgoco64@gmail.com','success',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36','Desktop','Chrome 151.0.0.0','Windows 10/11','Local / Private Network','0',NULL,'2026-08-17 08:25:31');

-- ------------------------------------------------------------
-- Table: notifications
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `notification_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `type` enum('success','warning','info','danger') NOT NULL DEFAULT 'info',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `link` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`notification_id`),
  KEY `idx_notif_user_read` (`user_id`,`is_read`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `notifications` (`notification_id`,`user_id`,`title`,`message`,`type`,`is_read`,`link`,`created_at`) VALUES
('2','3','Certificate Ready','Your certificate for \"San Isidro Riverbank Planting\" is now available.','success','0','/certificates/2','2026-08-06 17:18:16'),
('3','6','Report Update','Your report \"Unauthorized mangrove cutting near estuary\" is now under review.','warning','1','/reports/1','2026-08-06 17:18:16'),
('4','1','New Report Submitted','A new illegal cutting report was submitted by Liza Fernandez.','danger','0','/admin/reports/2','2026-08-06 17:18:16'),
('5','1','New Registration','Ken tendido registered as volunteer.','info','0','','2026-08-07 11:29:16'),
('6','1','New Registration','James Gaupo registered as citizen.','info','0','','2026-08-07 17:18:07'),
('7','1','New Illegal Cutting Report','A citizen reported: \"Illegal Cutting of Trees Near Coastal Area\"','danger','0','','2026-08-07 17:25:58'),
('8','1','New Registration','Manuel Goco registered as admin.','info','0','','2026-08-15 22:10:39'),
('9','12','New Registration','Manuel Goco registered as admin.','info','1','','2026-08-15 22:10:39'),
('10','12','Account Suspended','Your account has been suspended by the administrator.','warning','0','','2026-08-16 09:24:31'),
('11','12','Account Approved','Your account has been approved. You can now log in.','success','0','','2026-08-16 09:24:37'),
('12','11','Account Suspended','Your account has been suspended by the administrator.','warning','0','','2026-08-16 11:13:26'),
('13','11','Account Approved','Your account has been approved. You can now log in.','success','0','','2026-08-16 11:13:29'),
('14','11','Account Suspended','Your account has been suspended by the administrator.','warning','0','','2026-08-16 11:33:33'),
('15','11','Account Approved','Your account has been approved. You can now log in.','success','0','','2026-08-16 11:33:35'),
('16','11','You Are Now a Volunteer!','Your request to become a volunteer has been approved. Log in again to access your new dashboard.','success','0','','2026-08-16 11:34:38'),
('17','9','Account Suspended','Your account has been suspended by the administrator.','warning','0','','2026-08-16 11:34:51'),
('18','9','Account Approved','Your account has been approved. You can now log in.','success','0','','2026-08-16 11:34:55'),
('19','11','Account Suspended','Your account has been suspended by the administrator.','warning','0','','2026-08-16 11:35:23'),
('20','11','Account Approved','Your account has been approved. You can now log in.','success','0','','2026-08-16 11:35:25'),
('21','5','Account Approved','Your account has been approved. You can now log in.','success','0','','2026-08-16 11:35:38'),
('24','5','Account Suspended','Your account has been suspended by the administrator.','warning','0','','2026-08-16 11:42:27'),
('25','7','You Are Now a Volunteer!','Your request to become a volunteer has been approved. Log in again to access your new dashboard.','success','0','','2026-08-16 11:43:06'),
('26','11','Account Suspended','Your account has been suspended by the administrator.','warning','0','','2026-08-16 11:45:45'),
('27','11','Account Approved','Your account has been approved. You can now log in.','success','0','','2026-08-16 11:45:47'),
('28','11','Account Suspended','Your account has been suspended by the administrator.','warning','0','','2026-08-16 12:58:02'),
('29','11','Account Approved','Your account has been approved. You can now log in.','success','0','','2026-08-16 12:58:04'),
('30','11','Account Approved','Your account has been approved. You can now log in.','success','0','','2026-08-16 13:20:49'),
('31','8','Account Approved','Your account has been approved. You can now log in.','success','0','','2026-08-16 13:21:26'),
('33','11','Account Approved','Your account has been approved. You can now log in.','success','0','','2026-08-16 13:28:48'),
('34','11','Account Suspended','Your account has been suspended by the administrator.','warning','0','','2026-08-16 13:28:52'),
('35','11','Account Approved','Your account has been approved. You can now log in.','success','0','','2026-08-16 13:30:20'),
('36','1','Account Suspended','Your account has been suspended by the administrator.','warning','0','','2026-08-17 07:12:00'),
('37','1','Account Approved','Your account has been approved. You can now log in.','success','0','','2026-08-17 07:12:03'),
('38','11','Account Approved','Your account has been approved. You can now log in.','success','0','','2026-08-17 07:12:20'),
('39','4','Account Approved','Your account has been approved. You can now log in.','success','0','','2026-08-17 07:12:46'),
('40','4','Planting Record Verified','Your planting record submitted for 2026-07-20 has been verified.','success','0','','2026-08-17 07:15:25');

-- ------------------------------------------------------------
-- Table: planting_records
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `planting_records`;
CREATE TABLE `planting_records` (
  `record_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `volunteer_id` int(10) unsigned NOT NULL,
  `site_id` int(10) unsigned NOT NULL,
  `event_id` int(10) unsigned DEFAULT NULL,
  `species_id` int(10) unsigned NOT NULL,
  `planting_date` date NOT NULL,
  `quantity` int(10) unsigned NOT NULL DEFAULT 1,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `barangay` varchar(100) NOT NULL,
  `municipality` varchar(100) NOT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `status` enum('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`record_id`),
  KEY `fk_records_volunteer` (`volunteer_id`),
  KEY `fk_records_site` (`site_id`),
  KEY `fk_records_event` (`event_id`),
  KEY `fk_records_species` (`species_id`),
  KEY `idx_records_date` (`planting_date`),
  KEY `idx_records_status` (`status`),
  KEY `idx_records_location` (`barangay`,`municipality`),
  CONSTRAINT `fk_records_event` FOREIGN KEY (`event_id`) REFERENCES `volunteer_events` (`event_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_records_site` FOREIGN KEY (`site_id`) REFERENCES `planting_sites` (`site_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_records_species` FOREIGN KEY (`species_id`) REFERENCES `tree_species` (`species_id`),
  CONSTRAINT `fk_records_volunteer` FOREIGN KEY (`volunteer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `planting_records` (`record_id`,`volunteer_id`,`site_id`,`event_id`,`species_id`,`planting_date`,`quantity`,`latitude`,`longitude`,`barangay`,`municipality`,`photo_path`,`remarks`,`status`,`created_at`,`updated_at`) VALUES
('2','3','1','1','2','2026-06-15','120','14.5994000','120.9841000','Poblacion','Sample Municipality','planting/rec2.jpg','Good soil condition observed.','verified','2026-08-06 17:18:16','2026-08-06 17:18:16'),
('3','3','2','2','3','2026-07-20','90','14.6101000','120.9701000','San Isidro','Sample Municipality','planting/rec3.jpg','Riverbank area, moderate current.','verified','2026-08-06 17:18:16','2026-08-06 17:18:16'),
('4','4','2','2','4','2026-07-20','75','14.6099000','120.9699000','San Isidro','Sample Municipality','planting/rec4.jpg',NULL,'verified','2026-08-06 17:18:16','2026-08-17 07:15:25');

-- ------------------------------------------------------------
-- Table: planting_sites
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `planting_sites`;
CREATE TABLE `planting_sites` (
  `site_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `site_name` varchar(150) NOT NULL,
  `barangay` varchar(100) NOT NULL,
  `municipality` varchar(100) NOT NULL,
  `province` varchar(100) NOT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `area_hectares` decimal(8,2) DEFAULT NULL,
  `site_type` enum('Coastal','Riverine','Upland','Urban') NOT NULL DEFAULT 'Coastal',
  `description` text DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`site_id`),
  KEY `fk_sites_creator` (`created_by`),
  KEY `idx_sites_location` (`barangay`,`municipality`),
  KEY `idx_sites_coords` (`latitude`,`longitude`),
  CONSTRAINT `fk_sites_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `planting_sites` (`site_id`,`site_name`,`barangay`,`municipality`,`province`,`latitude`,`longitude`,`area_hectares`,`site_type`,`description`,`created_by`,`status`,`created_at`,`updated_at`) VALUES
('1','Coastal Rehabilitation Site A','Poblacion','Sample Municipality','Sample Province','14.5995000','120.9842000','2.50','Coastal','Primary mangrove rehabilitation site along the coastline.','1','active','2026-08-06 17:18:16','2026-08-06 17:18:16'),
('2','San Isidro Riverbank Site','San Isidro','Sample Municipality','Sample Province','14.6100000','120.9700000','1.75','Riverine','Riverbank stabilization project using mangrove buffer.','1','active','2026-08-06 17:18:16','2026-08-06 17:18:16'),
('4','Upland Reforestation Zone B','Poblacion','Sample Municipality','Sample Province','14.6200000','120.9600000','4.00','Upland','Upland tree planting for erosion control.','1','inactive','2026-08-06 17:18:16','2026-08-06 17:18:16');

-- ------------------------------------------------------------
-- Table: rate_limit_blocks
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `rate_limit_blocks`;
CREATE TABLE `rate_limit_blocks` (
  `block_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `identifier` varchar(150) NOT NULL,
  `action` varchar(60) NOT NULL,
  `blocked_until` datetime NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`block_id`),
  KEY `idx_rate_blocks_lookup` (`identifier`,`action`,`blocked_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Table: rate_limits
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `rate_limits`;
CREATE TABLE `rate_limits` (
  `limit_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `identifier` varchar(150) NOT NULL,
  `action` varchar(60) NOT NULL,
  `attempted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`limit_id`),
  KEY `idx_rate_limits_lookup` (`identifier`,`action`,`attempted_at`),
  KEY `idx_rate_limits_cleanup` (`attempted_at`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `rate_limits` (`limit_id`,`identifier`,`action`,`attempted_at`) VALUES
('2','::1|12','backup_create','2026-08-17 08:27:44'),
('1','::1|manuelcedricgoco64@gmail.com','login','2026-08-17 08:25:31');

-- ------------------------------------------------------------
-- Table: reports
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `reports`;
CREATE TABLE `reports` (
  `report_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `reported_by` int(10) unsigned NOT NULL,
  `report_type` enum('illegal_cutting','system_report') NOT NULL DEFAULT 'illegal_cutting',
  `title` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `barangay` varchar(100) DEFAULT NULL,
  `municipality` varchar(100) DEFAULT NULL,
  `evidence_path` varchar(255) DEFAULT NULL,
  `status` enum('pending','under_review','resolved','dismissed') NOT NULL DEFAULT 'pending',
  `admin_remarks` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`report_id`),
  KEY `fk_reports_user` (`reported_by`),
  KEY `idx_reports_status` (`status`),
  KEY `idx_reports_type` (`report_type`),
  CONSTRAINT `fk_reports_user` FOREIGN KEY (`reported_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `reports` (`report_id`,`reported_by`,`report_type`,`title`,`description`,`latitude`,`longitude`,`barangay`,`municipality`,`evidence_path`,`status`,`admin_remarks`,`created_at`,`updated_at`) VALUES
('1','6','illegal_cutting','Unauthorized mangrove cutting near estuary','Observed several cut mangrove trees near the Malinis estuary boardwalk.','14.5848000','120.9948000','Malinis','Sample Municipality','gallery/rep1.jpg','under_review',NULL,'2026-08-06 17:18:16','2026-08-06 17:18:16'),
('2','7','illegal_cutting','Suspicious clearing activity at riverbank','Saw workers clearing vegetation without visible permits along the river.','14.6102000','120.9702000','San Isidro','Sample Municipality','gallery/rep2.jpg','pending',NULL,'2026-08-06 17:18:16','2026-08-06 17:18:16'),
('3','9','system_report','App map not loading on mobile','The site map on the citizen portal fails to load on mobile browsers.',NULL,NULL,NULL,NULL,NULL,'resolved','Fixed by updating the map API key configuration.','2026-08-06 17:18:16','2026-08-06 17:18:16'),
('4','11','illegal_cutting','Illegal Cutting of Trees Near Coastal Area','I observed several freshly cut trees near the coastal area. Some tree branches and trunks were left scattered around the site. This may affect the surrounding environment and coastal vegetation. I am submitting this report for verification and appropriate action.','13.4063996','120.4677846','Poblacion','Paluan','reports/75fd6ed6d6df7230cf5836a3ce3a5dda.png','pending',NULL,'2026-08-07 17:25:58','2026-08-07 17:25:58');

-- ------------------------------------------------------------
-- Table: survival_monitoring
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `survival_monitoring`;
CREATE TABLE `survival_monitoring` (
  `monitoring_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `record_id` int(10) unsigned NOT NULL,
  `monitoring_date` date NOT NULL,
  `healthy_count` int(10) unsigned NOT NULL DEFAULT 0,
  `dead_count` int(10) unsigned NOT NULL DEFAULT 0,
  `missing_count` int(10) unsigned NOT NULL DEFAULT 0,
  `growth_stage` enum('Seedling','Sapling','Juvenile','Mature') NOT NULL DEFAULT 'Seedling',
  `survival_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `recorded_by` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`monitoring_id`),
  KEY `fk_survival_record` (`record_id`),
  KEY `fk_survival_recorder` (`recorded_by`),
  KEY `idx_survival_date` (`monitoring_date`),
  KEY `idx_survival_rate` (`survival_rate`),
  CONSTRAINT `fk_survival_record` FOREIGN KEY (`record_id`) REFERENCES `planting_records` (`record_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_survival_recorder` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `survival_monitoring` (`monitoring_id`,`record_id`,`monitoring_date`,`healthy_count`,`dead_count`,`missing_count`,`growth_stage`,`survival_rate`,`notes`,`recorded_by`,`created_at`) VALUES
('3','2','2026-07-15','110','8','2','Sapling','91.67','Strong survival rate observed.','3','2026-08-06 17:18:16'),
('4','3','2026-08-20','80','6','4','Seedling','88.89','Early growth stage monitoring.','3','2026-08-06 17:18:16');

-- ------------------------------------------------------------
-- Table: tree_species
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `tree_species`;
CREATE TABLE `tree_species` (
  `species_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `common_name` varchar(100) NOT NULL,
  `scientific_name` varchar(150) NOT NULL,
  `category` enum('Mangrove','Upland Tree','Fruit Tree','Other') NOT NULL DEFAULT 'Mangrove',
  `description` text DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`species_id`),
  KEY `idx_species_category` (`category`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tree_species` (`species_id`,`common_name`,`scientific_name`,`category`,`description`,`image_path`,`created_at`) VALUES
('1','Bakhaw Lalaki','Rhizophora apiculata','Mangrove','Common red mangrove species, ideal for coastal reforestation.',NULL,'2026-08-06 17:18:16'),
('2','Bakhaw Babae','Rhizophora mucronata','Mangrove','Red mangrove with large propagules, high survival rate.',NULL,'2026-08-06 17:18:16'),
('3','Pagatpat','Sonneratia alba','Mangrove','Grows in seaward zones, tolerant of strong wave action.',NULL,'2026-08-06 17:18:16'),
('4','Api-api','Avicennia marina','Mangrove','Pioneer species, tolerant of high salinity.',NULL,'2026-08-06 17:18:16'),
('5','Narra','Pterocarpus indicus','Upland Tree','Philippine national tree, used in upland reforestation.',NULL,'2026-08-06 17:18:16'),
('6','Molave','Vitex parviflora','Upland Tree','Hardwood species native to the Philippines.',NULL,'2026-08-06 17:18:16'),
('7','Mangga','Mangifera indica','Fruit Tree','Common fruit-bearing tree used in agroforestry programs.',NULL,'2026-08-06 17:18:16');

-- ------------------------------------------------------------
-- Table: users
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `user_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `first_name` varchar(60) NOT NULL,
  `middle_name` varchar(60) DEFAULT NULL,
  `last_name` varchar(60) NOT NULL,
  `birthdate` date NOT NULL,
  `gender` enum('Male','Female','Other') NOT NULL,
  `address` varchar(255) NOT NULL,
  `barangay` varchar(100) NOT NULL,
  `municipality` varchar(100) NOT NULL,
  `province` varchar(100) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `password_reset_token` varchar(64) DEFAULT NULL,
  `password_reset_expires` datetime DEFAULT NULL,
  `role` enum('admin','volunteer','citizen') NOT NULL DEFAULT 'citizen',
  `profile_picture` varchar(255) DEFAULT NULL,
  `status` enum('pending','active','suspended','archived','rejected') NOT NULL DEFAULT 'active',
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_status` (`status`),
  KEY `idx_users_barangay` (`barangay`),
  KEY `idx_users_password_reset_token` (`password_reset_token`),
  KEY `idx_users_password_reset_expires` (`password_reset_expires`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`user_id`,`first_name`,`middle_name`,`last_name`,`birthdate`,`gender`,`address`,`barangay`,`municipality`,`province`,`phone_number`,`email`,`password_hash`,`password_reset_token`,`password_reset_expires`,`role`,`profile_picture`,`status`,`remember_token`,`created_at`,`updated_at`) VALUES
('1','System',NULL,'Administrator','1990-01-01','Other','City Hall','Poblacion','Sample Municipality','Sample Province','09171234567','admin@mangrove.gov.ph','$2y$10$KN5Sp9iNDHNIV3qVZz3oJe4KUN/sMYEBXafuotIPUSg1lurdpE.H2',NULL,NULL,'admin',NULL,'active',NULL,'2026-08-06 17:18:16','2026-08-17 07:12:03'),
('3','Maria','Reyes','Santos','1998-07-22','Female','45 Rizal Ave.','San Isidro','Sample Municipality','Sample Province','09182223333','maria.santos@example.com','$2y$10$92Iy8x6P1J1kK3F0m9m0Gu3S1FZ6z1uS9y7Q4z1e1U1Wf1cV3s5Zu',NULL,NULL,'volunteer',NULL,'active',NULL,'2026-08-06 17:18:16','2026-08-06 17:18:16'),
('4','Pedro','Garcia','Ramos','1992-11-05','Male','78 Bonifacio St.','Malinis','Sample Municipality','Sample Province','09183334444','pedro.ramos@example.com','$2y$10$92Iy8x6P1J1kK3F0m9m0Gu3S1FZ6z1uS9y7Q4z1e1U1Wf1cV3s5Zu',NULL,NULL,'volunteer',NULL,'active',NULL,'2026-08-06 17:18:16','2026-08-17 07:12:46'),
('5','Ana','Lopez','Villanueva','2000-02-18','Female','9 Mangrove Rd.','Poblacion','Sample Municipality','Sample Province','09184445555','ana.villanueva@example.com','$2y$10$92Iy8x6P1J1kK3F0m9m0Gu3S1FZ6z1uS9y7Q4z1e1U1Wf1cV3s5Zu',NULL,NULL,'volunteer',NULL,'suspended',NULL,'2026-08-06 17:18:16','2026-08-16 11:42:27'),
('6','Carlos','Torres','Mendoza','1988-05-30','Male','23 Sampaguita St.','San Isidro','Sample Municipality','Sample Province','09185556666','carlos.mendoza@example.com','$2y$10$92Iy8x6P1J1kK3F0m9m0Gu3S1FZ6z1uS9y7Q4z1e1U1Wf1cV3s5Zu',NULL,NULL,'citizen',NULL,'active',NULL,'2026-08-06 17:18:16','2026-08-06 17:18:16'),
('7','Liza','Bautista','Fernandez','1996-09-09','Female','5 Coastal Ave.','Malinis','Sample Municipality','Sample Province','09186667777','liza.fernandez@example.com','$2y$10$92Iy8x6P1J1kK3F0m9m0Gu3S1FZ6z1uS9y7Q4z1e1U1Wf1cV3s5Zu',NULL,NULL,'volunteer',NULL,'active',NULL,'2026-08-06 17:18:16','2026-08-16 11:43:06'),
('8','Michael','Cruz','Aquino','1993-12-01','Male','31 Del Pilar St.','Poblacion','Sample Municipality','Sample Province','09187778888','michael.aquino@example.com','$2y$10$92Iy8x6P1J1kK3F0m9m0Gu3S1FZ6z1uS9y7Q4z1e1U1Wf1cV3s5Zu',NULL,NULL,'citizen',NULL,'active',NULL,'2026-08-06 17:18:16','2026-08-16 13:21:26'),
('9','Grace','Navarro','Pascual','1999-04-27','Female','17 Seaside St.','San Isidro','Sample Municipality','Sample Province','09188889999','grace.pascual@example.com','$2y$10$92Iy8x6P1J1kK3F0m9m0Gu3S1FZ6z1uS9y7Q4z1e1U1Wf1cV3s5Zu',NULL,NULL,'citizen',NULL,'active',NULL,'2026-08-06 17:18:16','2026-08-16 11:34:55'),
('10','Ken','tinaliga','tendido','2018-08-07','Male','Brgy. 8 Outpost dike','brgy 8','Mamburao','Mindoro Occidental','09654616009','ken@gmail.com','$2y$10$cYJL3KMKCwfRwu35D55RKuLx2SxV5FtDrDwWxw7V7ExAxuPt0V7Gq',NULL,NULL,'volunteer','profiles/26899d6548b3cd9e7c5256ef4f9c464e.jpg','active',NULL,'2026-08-07 11:29:16','2026-08-07 11:29:16'),
('11','James','Viania','Gaupo','2015-07-13','Male','brgy. Tayamaan','brgry 8','Mamburao','Mindoro Occidental','09654616009','james@gmail.com','$2y$10$vgIDM97GQwCrZ3HF14R5GOG2CwRTwrD9tfNVcPu5yuZ4Mi9I91AgK',NULL,NULL,'volunteer','profiles/42d5db90a0be3b0f5f5ee15e0436a174.jpg','active',NULL,'2026-08-07 17:18:07','2026-08-17 07:12:20'),
('12','Manuel','Cedric Paguagan','Goco','2006-05-17','Male','brgy. Tayamaan','Poblacion','Mamburao','Mindoro Occidental','09654616009','manuelcedricgoco64@gmail.com','$argon2id$v=19$m=65536,t=4,p=1$aEJ2aExHcEJTUDFWckFCag$bYynSTusgKp2FP0bxKediWl28dCT6MjfG4Xa45vvAj8',NULL,NULL,'admin','profiles/5cc084a116ce633fc9f996a3286f789e.jpg','active',NULL,'2026-08-15 22:10:39','2026-08-16 10:56:00');

-- ------------------------------------------------------------
-- Table: volunteer_events
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `volunteer_events`;
CREATE TABLE `volunteer_events` (
  `event_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `site_id` int(10) unsigned NOT NULL,
  `event_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time DEFAULT NULL,
  `max_volunteers` int(10) unsigned NOT NULL DEFAULT 50,
  `qr_code_token` varchar(64) NOT NULL,
  `status` enum('upcoming','ongoing','completed','cancelled') NOT NULL DEFAULT 'upcoming',
  `created_by` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`event_id`),
  UNIQUE KEY `uq_qr_token` (`qr_code_token`),
  KEY `fk_events_site` (`site_id`),
  KEY `fk_events_creator` (`created_by`),
  KEY `idx_events_date` (`event_date`),
  KEY `idx_events_status` (`status`),
  CONSTRAINT `fk_events_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_events_site` FOREIGN KEY (`site_id`) REFERENCES `planting_sites` (`site_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `volunteer_events` (`event_id`,`title`,`description`,`site_id`,`event_date`,`start_time`,`end_time`,`max_volunteers`,`qr_code_token`,`status`,`created_by`,`created_at`) VALUES
('1','Coastal Cleanup and Planting Day','Community mangrove planting and shoreline cleanup activity.','1','2026-06-15','07:00:00','11:00:00','60','QR-EVT-0001-A1B2C3D4','completed','1','2026-08-06 17:18:16'),
('2','San Isidro Riverbank Planting','Riverbank stabilization planting with local volunteers.','2','2026-07-20','06:30:00','10:30:00','40','QR-EVT-0002-B2C3D4E5','completed','1','2026-08-06 17:18:16'),
('4','Youth Environmental Day','School partnership planting activity for youth volunteers.','1','2026-09-05','08:00:00','12:00:00','80','QR-EVT-0004-D4E5F6G7','upcoming','1','2026-08-06 17:18:16');

SET FOREIGN_KEY_CHECKS=1;
