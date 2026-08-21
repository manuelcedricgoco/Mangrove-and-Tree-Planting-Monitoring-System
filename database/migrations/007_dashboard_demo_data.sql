-- ------------------------------------------------------------
-- Migration 007: Demo/dummy data for dashboard charts
-- ------------------------------------------------------------
-- Purpose: the original seed data only covers 3 months of planting
-- records and 3 citizen reports, which makes the "Monthly Planting
-- Activity" and new "Citizen Reports Overview" dashboard charts look
-- empty/flat. This migration spreads additional demo records across
-- the last ~8 months so the charts (and the new date-range filter)
-- have something meaningful to show.
--
-- Requires migrations 001-006 (or a fresh database/schema.sql load,
-- which already includes them) — specifically the reports.assigned_to
-- / assigned_by / assigned_at columns and the report_status_history
-- table added in migration 006.
--
-- Wrapped in a guarded procedure so it is SAFE TO RUN MORE THAN ONCE:
-- if the demo rows are already present it skips instead of duplicating
-- them (running it twice used to double up every chart).
-- ------------------------------------------------------------

DELIMITER $$

DROP PROCEDURE IF EXISTS run_demo_seed_007 $$
CREATE PROCEDURE run_demo_seed_007()
BEGIN
  IF NOT EXISTS (SELECT 1 FROM reports WHERE title = 'Tree cutting reported near upland zone') THEN

    -- ---- Additional monthly planting records (Jan - Aug 2026) ----
    INSERT INTO planting_records (volunteer_id, site_id, event_id, species_id, planting_date, quantity, latitude, longitude, barangay, municipality, photo_path, remarks, status) VALUES
    (2, 1, NULL, 1, '2026-01-12', 95,  14.5990000, 120.9838000, 'Poblacion',  'Sample Municipality', NULL, 'January planting drive.', 'verified'),
    (3, 2, NULL, 3, '2026-01-28', 70,  14.6098000, 120.9698000, 'San Isidro', 'Sample Municipality', NULL, NULL, 'verified'),
    (4, 3, NULL, 4, '2026-02-09', 110, 14.5847000, 120.9947000, 'Malinis',    'Sample Municipality', NULL, 'Estuary buffer expansion.', 'verified'),
    (2, 1, NULL, 2, '2026-02-22', 85,  14.5992000, 120.9840000, 'Poblacion',  'Sample Municipality', NULL, NULL, 'verified'),
    (3, 3, NULL, 4, '2026-03-05', 130, 14.5849000, 120.9949000, 'Malinis',    'Sample Municipality', NULL, 'Community volunteer turnout was high.', 'verified'),
    (4, 2, NULL, 3, '2026-03-19', 60,  14.6103000, 120.9703000, 'San Isidro', 'Sample Municipality', NULL, NULL, 'verified'),
    (2, 1, NULL, 1, '2026-04-08', 100, 14.5991000, 120.9839000, 'Poblacion',  'Sample Municipality', NULL, NULL, 'verified'),
    (3, 3, NULL, 4, '2026-04-24', 75,  14.5852000, 120.9952000, 'Malinis',    'Sample Municipality', NULL, 'Some seedlings affected by high tide.', 'pending'),
    (4, 2, NULL, 2, '2026-05-02', 60,  14.5851000, 120.9951000, 'Malinis',    'Sample Municipality', NULL, 'Independent planting activity, not tied to an event.', 'verified'),
    (2, 1, NULL, 3, '2026-05-17', 140, 14.5993000, 120.9841000, 'Poblacion',  'Sample Municipality', NULL, NULL, 'verified'),
    (3, 2, NULL, 4, '2026-06-02', 55,  14.6099000, 120.9699000, 'San Isidro', 'Sample Municipality', NULL, NULL, 'pending'),
    (4, 3, NULL, 1, '2026-08-05', 90,  14.5848000, 120.9948000, 'Malinis',    'Sample Municipality', NULL, 'Follow-up planting to fill gaps.', 'verified'),
    (2, 1, NULL, 2, '2026-08-14', 105, 14.5990000, 120.9838000, 'Poblacion',  'Sample Municipality', NULL, NULL, 'verified');

    -- ---- Additional citizen reports (illegal cutting), spread across the last 6 months ----
    -- Two are pre-assigned to a volunteer to demo the "Assigned Reports" workflow.
    INSERT INTO reports (reported_by, report_type, title, description, latitude, longitude, barangay, municipality, evidence_path, status, assigned_to, assigned_by, assigned_at, admin_remarks, created_at) VALUES
    (6, 'illegal_cutting', 'Chainsaw noise reported near Poblacion shoreline', 'Residents heard chainsaw activity early morning near the coastal rehabilitation site.', 14.5989000, 120.9837000, 'Poblacion', 'Sample Municipality', NULL, 'under_review', 2, 1, '2026-03-10 08:15:00', NULL, '2026-03-09 19:40:00'),
    (7, 'illegal_cutting', 'Cleared vegetation patch near San Isidro riverbank', 'A patch of shoreline vegetation appears freshly cleared, possibly for construction.', 14.6104000, 120.9704000, 'San Isidro', 'Sample Municipality', NULL, 'resolved', 3, 1, '2026-04-02 09:00:00', 'Investigated on-site — cleared area was authorized barangay drainage maintenance, not illegal cutting.', '2026-04-01 14:22:00'),
    (9, 'illegal_cutting', 'Mangrove trunks found cut and stacked', 'Found several mangrove trunks cut and stacked near the estuary boardwalk, no one present.', 14.5846000, 120.9946000, 'Malinis', 'Sample Municipality', NULL, 'pending', NULL, NULL, NULL, NULL, '2026-05-14 07:05:00'),
    (6, 'illegal_cutting', 'Suspicious overnight clearing activity', 'Neighbors reported truck and cutting sounds overnight near the coastal site.', 14.5988000, 120.9836000, 'Poblacion', 'Sample Municipality', NULL, 'dismissed', NULL, NULL, NULL, 'Followed up with barangay — no cutting found, likely fishing boat noise.', '2026-06-03 21:10:00'),
    (7, 'illegal_cutting', 'Damaged seedlings along riverbank site', 'Several newly planted seedlings appear to have been deliberately uprooted.', 14.6097000, 120.9697000, 'San Isidro', 'Sample Municipality', NULL, 'pending', NULL, NULL, NULL, NULL, '2026-07-19 10:30:00'),
    (9, 'illegal_cutting', 'Tree cutting reported near upland zone', 'Saw two individuals cutting small trees near the upland reforestation area.', 14.6198000, 120.9598000, 'Poblacion', 'Sample Municipality', NULL, 'under_review', 2, 1, '2026-08-18 10:05:00', NULL, '2026-08-17 16:50:00');

    -- ---- Notifications for the volunteer assignments above ----
    INSERT INTO notifications (user_id, title, message, type, is_read, link, created_at) VALUES
    (2, 'Report Assigned to You', 'You have been assigned to investigate: "Chainsaw noise reported near Poblacion shoreline".', 'info', 1, '/volunteer/assigned_reports.php', '2026-03-10 08:15:00'),
    (3, 'Report Assigned to You', 'You have been assigned to investigate: "Cleared vegetation patch near San Isidro riverbank".', 'info', 1, '/volunteer/assigned_reports.php', '2026-04-02 09:00:00'),
    (2, 'Report Assigned to You', 'You have been assigned to investigate: "Tree cutting reported near upland zone".', 'info', 0, '/volunteer/assigned_reports.php', '2026-08-18 10:05:00');

    -- ---- Status history for the demo reports that already moved past "pending" ----
    INSERT INTO report_status_history (report_id, old_status, new_status, changed_by, remarks, created_at)
    SELECT report_id, 'pending', 'under_review', 1, NULL, '2026-03-10 08:15:00' FROM reports WHERE title = 'Chainsaw noise reported near Poblacion shoreline';

    INSERT INTO report_status_history (report_id, old_status, new_status, changed_by, remarks, created_at)
    SELECT report_id, 'pending', 'under_review', 1, NULL, '2026-04-02 09:00:00' FROM reports WHERE title = 'Cleared vegetation patch near San Isidro riverbank';
    INSERT INTO report_status_history (report_id, old_status, new_status, changed_by, remarks, created_at)
    SELECT report_id, 'under_review', 'resolved', 3, 'Investigated on-site — cleared area was authorized barangay drainage maintenance, not illegal cutting.', '2026-04-05 11:30:00' FROM reports WHERE title = 'Cleared vegetation patch near San Isidro riverbank';

    INSERT INTO report_status_history (report_id, old_status, new_status, changed_by, remarks, created_at)
    SELECT report_id, 'pending', 'dismissed', 1, 'Followed up with barangay — no cutting found, likely fishing boat noise.', '2026-06-04 09:00:00' FROM reports WHERE title = 'Suspicious overnight clearing activity';

    INSERT INTO report_status_history (report_id, old_status, new_status, changed_by, remarks, created_at)
    SELECT report_id, 'pending', 'under_review', 1, NULL, '2026-08-18 10:05:00' FROM reports WHERE title = 'Tree cutting reported near upland zone';

  END IF;
END $$

DELIMITER ;

CALL run_demo_seed_007();
DROP PROCEDURE run_demo_seed_007;
