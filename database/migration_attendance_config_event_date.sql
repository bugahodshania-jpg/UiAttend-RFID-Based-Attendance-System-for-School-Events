-- Run once on existing databases that lack event_date on attendance_config.
USE uiattend_attendance_system;

ALTER TABLE attendance_config
  ADD COLUMN event_date DATE NOT NULL DEFAULT (CURRENT_DATE) COMMENT 'Calendar day this schedule applies to'
  AFTER updated_by_ref;
