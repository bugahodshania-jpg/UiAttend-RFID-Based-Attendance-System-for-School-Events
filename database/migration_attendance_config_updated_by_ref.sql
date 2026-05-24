USE uiattend_attendance_system;

ALTER TABLE attendance_config
  ADD COLUMN updated_by_ref VARCHAR(32) DEFAULT NULL COMMENT 'School ID or staff ref who saved'
  AFTER manual_override_allowed;
