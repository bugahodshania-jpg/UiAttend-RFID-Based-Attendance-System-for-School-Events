-- Run once on existing databases (MySQL 5.7+ / MariaDB).
USE uiattend_attendance_system;

ALTER TABLE attendance_config
  ADD COLUMN updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER updated_by,
  ADD COLUMN grace_period_minutes INT UNSIGNED NOT NULL DEFAULT 0 AFTER updated_at,
  ADD COLUMN auto_mark_absent TINYINT(1) NOT NULL DEFAULT 0 AFTER grace_period_minutes,
  ADD COLUMN manual_override_allowed TINYINT(1) NOT NULL DEFAULT 0 AFTER auto_mark_absent;
