-- Run once on existing databases that lack event activation columns.
USE uiattend_attendance_system;

ALTER TABLE attendance_config
  ADD COLUMN status ENUM('active', 'inactive', 'ended') NOT NULL DEFAULT 'inactive' AFTER attendees,
  ADD COLUMN activated_at DATETIME NULL AFTER status,
  ADD COLUMN ended_at DATETIME NULL AFTER activated_at;
