-- Issue #47: extra columns for mechanics, for databases that already exist.
-- A new database doesn't need this file: pechverhelping.sql already has the columns.
--
-- Run it once. It only adds columns: no existing data is changed or removed.
-- A second run stops with "Duplicate column name" and changes nothing.

ALTER TABLE technicians
    ADD COLUMN created_by INT NULL AFTER payout_per_call,
    ADD COLUMN availability ENUM('available','busy','offline') NOT NULL DEFAULT 'available' AFTER created_by,
    ADD COLUMN last_lat DECIMAL(9,6) NULL AFTER availability,
    ADD COLUMN last_lng DECIMAL(9,6) NULL AFTER last_lat,
    ADD KEY idx_technicians_created_by (created_by),
    ADD CONSTRAINT fk_technicians_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL;
