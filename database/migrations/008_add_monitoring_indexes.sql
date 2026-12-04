-- ============================================================
-- Migration 008: indexes for monitoring statistics
--
-- Dashboards, maps and reports now read each planting record's LATEST
-- survival_monitoring row and sum verified quantities per site/volunteer.
-- These composite indexes keep those lookups index-only as data grows.
-- Safe to run on an existing database; no data is changed.
-- ============================================================

CREATE INDEX idx_survival_record_latest ON survival_monitoring (record_id, monitoring_date, monitoring_id);
CREATE INDEX idx_records_site_status ON planting_records (site_id, status);
CREATE INDEX idx_records_volunteer_status ON planting_records (volunteer_id, status);
CREATE INDEX idx_reports_assigned ON reports (assigned_to, status);
