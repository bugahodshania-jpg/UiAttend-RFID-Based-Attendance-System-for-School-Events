# Organization management operating guide

The application retains SuperAdmin, Admin and User as stored roles. It displays Super Admin, Organization Admin and Student. Existing administrator accounts and student identities are preserved; organization authority requires an explicit active assignment.

## Initial setup

Sign in as Super Admin and open Organization Management. Complete setup in this order:

1. In Settings, create academic years with actual start/end dates and configure approved institutional email domains. Administrator applications remain closed while the domain list is empty.
2. Review the 38 seeded organizations and seven categories. Verify accreditation, activate the intended organizations and enable each for the appropriate academic year. Supporting documents are optional unless configured for the organization.
3. Complete the CSUCC school catalog and explicitly map existing college/program values. Verify student enrollment through forms or CSV imports. The migration report identifies unresolved legacy values.
4. In Organization Admins, explicitly assign the three existing administrators to their organizations and years. Select Primary or Additional; replacing a Primary retains assignment history. Event authorship does not confer permission.
5. Map legacy events to an organization and academic year without changing existing schedule IDs or punches. Historical sessions remain locked when attendance exists. New events require Super Admin approval.
6. In Settings, bind the existing RFID reader to an approved event/session. Its current device credential is preserved. Create distinct credentials for additional readers; unbound or ambiguous scans are rejected.
7. Configure verified memberships, scholarships and NSTP enrollment using the restricted Super Admin forms or CSV templates. Religious memberships require recorded consent. These records are excluded from general directories and attendance exports.
8. Open administrator applications only after the institutional domains, organization availability and academic-year dates are configured.

## Daily operation

Organization Admins can manage only organizations with current assignments. Their portal shows scoped events, schedules, recent scans, concerns, reports and downloads. Revocation takes effect on the next request. Student officers can still access their own attendance and memberships through the same account.

Invitations use the existing mail transport, single-use activation tokens, email OTP verification and administrator-selected passwords. Applications use six steps and remain without management access until email verification, Super Admin review and assignment confirmation.

Audience rules are AND within a group and OR between groups. Preview eligibility before submitting. Approval freezes eligible students. Required registration closes at its deadline (event start by default) and the expected roster contains confirmed eligible registrants. Guests are separate and excluded from expected-attendance percentages. Changes to participation rules or schedules require reapproval; attendance and completed sessions are preserved.

Reports include every expected student, including those without a punch. They show Pending while a session is open and Absent after its attendance window closes. CSV exports are scoped and spreadsheet-formula safe. Print views omit navigation.

## Migration and validation

The new migration is CLI-only and never runs during normal page requests. Read [the migration guide](../database/migrations/README.md) before running it. Production apply requires a backup and temporarily blocks web requests to that database while the upgrade runs. Backups and mapping reports are under database/backups, which is denied to HTTP clients.

Validation performed on isolated databases: migration first apply/rerun and preservation fingerprints; 67 integration assertions; 19 HTTP assertions; desktop/mobile portal layouts; PHP syntax checks. Test scripts under tests are CLI-only and denied to HTTP clients. They never use the production database for destructive fixtures. The temporary test server uses UIATTEND_DB_NAME=uiattend_org_test_20261008.

The public header retains its restored styling. All new operations use Asia/Manila. Existing mail transport is reused; actual mail delivery depends on the installation's SMTP configuration.
