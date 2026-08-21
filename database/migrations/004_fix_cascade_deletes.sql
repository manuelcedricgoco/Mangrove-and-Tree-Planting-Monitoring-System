-- ============================================================
-- Migration 004: Protect historical records from cascade deletes
--
-- Several foreign keys used ON DELETE CASCADE, which meant deleting a
-- user or planting site would silently wipe out related environmental
-- history (planting records, monitoring entries, event participation,
-- reports). The application layer now avoids hard-deleting rows that
-- have this kind of footprint (see admin/actions/user_actions.php and
-- site_actions.php), and this migration enforces the same rule at the
-- database level as defense in depth: these deletes will now fail
-- loudly (foreign key constraint violation) instead of silently
-- cascading, if application logic is ever bypassed or has a bug.
--
-- NOTE: each FK is dropped, its now-orphaned supporting index is dropped
-- separately, and then the constraint is re-added — combining
-- "DROP FOREIGN KEY" + "ADD CONSTRAINT" of the same name in one ALTER
-- (or skipping the index drop) fails on MySQL/MariaDB with
-- "ERROR 1005 ... errno: 121 Duplicate key on write or update", because
-- DROP FOREIGN KEY does not remove the plain index MySQL auto-created
-- alongside it, and the new constraint then collides with it.
-- ============================================================

-- planting_sites.created_by
ALTER TABLE planting_sites DROP FOREIGN KEY fk_sites_creator;
ALTER TABLE planting_sites DROP KEY fk_sites_creator;
ALTER TABLE planting_sites ADD CONSTRAINT fk_sites_creator FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE RESTRICT;

-- volunteer_events.site_id
ALTER TABLE volunteer_events DROP FOREIGN KEY fk_events_site;
ALTER TABLE volunteer_events DROP KEY fk_events_site;
ALTER TABLE volunteer_events ADD CONSTRAINT fk_events_site FOREIGN KEY (site_id) REFERENCES planting_sites(site_id) ON DELETE RESTRICT;

-- volunteer_events.created_by
ALTER TABLE volunteer_events DROP FOREIGN KEY fk_events_creator;
ALTER TABLE volunteer_events DROP KEY fk_events_creator;
ALTER TABLE volunteer_events ADD CONSTRAINT fk_events_creator FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE RESTRICT;

-- event_participants.user_id
ALTER TABLE event_participants DROP FOREIGN KEY fk_participants_user;
ALTER TABLE event_participants DROP KEY fk_participants_user;
ALTER TABLE event_participants ADD CONSTRAINT fk_participants_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE RESTRICT;

-- planting_records.volunteer_id
ALTER TABLE planting_records DROP FOREIGN KEY fk_records_volunteer;
ALTER TABLE planting_records DROP KEY fk_records_volunteer;
ALTER TABLE planting_records ADD CONSTRAINT fk_records_volunteer FOREIGN KEY (volunteer_id) REFERENCES users(user_id) ON DELETE RESTRICT;

-- planting_records.site_id
ALTER TABLE planting_records DROP FOREIGN KEY fk_records_site;
ALTER TABLE planting_records DROP KEY fk_records_site;
ALTER TABLE planting_records ADD CONSTRAINT fk_records_site FOREIGN KEY (site_id) REFERENCES planting_sites(site_id) ON DELETE RESTRICT;

-- survival_monitoring.recorded_by
ALTER TABLE survival_monitoring DROP FOREIGN KEY fk_survival_recorder;
ALTER TABLE survival_monitoring DROP KEY fk_survival_recorder;
ALTER TABLE survival_monitoring ADD CONSTRAINT fk_survival_recorder FOREIGN KEY (recorded_by) REFERENCES users(user_id) ON DELETE RESTRICT;

-- reports.reported_by
ALTER TABLE reports DROP FOREIGN KEY fk_reports_user;
ALTER TABLE reports DROP KEY fk_reports_user;
ALTER TABLE reports ADD CONSTRAINT fk_reports_user FOREIGN KEY (reported_by) REFERENCES users(user_id) ON DELETE RESTRICT;

-- Note: fk_records_event (SET NULL) and fk_records_species (RESTRICT) and
-- fk_survival_record (CASCADE, child-of-record — intentional) are left as-is.
-- Note: fk_participants_event (event_id -> volunteer_events, CASCADE) is left
-- as-is — events currently cannot be hard-deleted from the app, so this is
-- inert in practice, and cleaning up an event's own participant rows if that
-- ever changes is reasonable (unlike deleting a *user's* attendance history).
