-- Run once on existing databases that lack attendees on attendance_config.
USE uiattend_attendance_system;

ALTER TABLE attendance_config
  ADD COLUMN attendees VARCHAR(255) NOT NULL DEFAULT 'ALL'
  COMMENT 'Expected attendee scope: ALL, program codes/names, or college codes/names'
  AFTER in_out;
