# Organization management migration

The production runner automatically blocks web requests to its database while applying the upgrade and clears the lock on exit. Ensure no external writers use the database during migration. The migration uses the existing MariaDB server on port 3308. Override connection settings through UIATTEND_DB_HOST, UIATTEND_DB_PORT, UIATTEND_DB_USER and UIATTEND_DB_PASSWORD.

Preflight: C:/xampp/php/php.exe database/migrations/migrate.php

Apply: C:/xampp/php/php.exe database/migrations/migrate.php --apply --backup

The runner creates a protected SQL backup and mapping report under database/backups. DDL is not transactional in MariaDB; if schema creation fails, fix the cause and rerun, or restore the full SQL backup while the application remains unavailable. Data backfill is transactional and the version marker is committed last. Reruns preserve user-edited master data.

After migration, sign in as Super Admin and open views/organization_portal.php. Configure email domains and academic-year dates, map legacy events and school values, verify student enrollments, enable organizations for the relevant year, assign administrators and bind readers. Existing admins have no inferred assignments. Legacy attendance remains readable by Super Admin and its student owner; legacy events with punches remain historical and locked. Configure and approve a new event for future attendance; map legacy events to make their preserved history available to assigned administrators.

Fresh installations: import either existing initialization SQL file, then run this migration to seed categories, organizations and default audiences. Both initialization scripts include the same additive schema.

The migration verifies fingerprints of original account fields, schedule IDs/names/windows and attendance punches, including created/updated timestamps. Reruns skip seed/backfill once the version is committed.

## Unsuccessful sign-in history cleanup

After the database has been repaired or restored and is running, apply `002_remove_unsuccessful_login_history.sql` manually to `uiattend_event_db`. It removes unsuccessful sign-ins from `login_logs` and failed Login entries from `activity_logs`; successful sign-ins and logouts remain. The final queries should both return zero. The organization migration runner does not apply this cleanup file.
