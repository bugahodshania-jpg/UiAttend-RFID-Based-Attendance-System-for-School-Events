-- Run after the UiAttend database is available again.
-- Keep successful sign-ins and all logout records.
START TRANSACTION;

DELETE FROM login_logs
WHERE login_status IN ('Failed', 'Locked', 'Blocked', 'Rejected');

DELETE FROM activity_logs
WHERE activity_type = 'Login'
  AND activity_status = 'Failed';

COMMIT;

SELECT COUNT(*) AS remaining_unsuccessful_logins
FROM login_logs
WHERE login_status IN ('Failed', 'Locked', 'Blocked', 'Rejected');

SELECT COUNT(*) AS remaining_failed_login_activities
FROM activity_logs
WHERE activity_type = 'Login'
  AND activity_status = 'Failed';
