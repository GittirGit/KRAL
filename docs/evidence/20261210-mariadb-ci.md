# KRAL MariaDB 10.5 CI integration — 2026-12-10

## Implemented
- GitHub Actions PHP CI now starts an isolated ephemeral MariaDB 10.5 service container.
- Test-only database: kral; dedicated test user: kral_app. Credentials are ephemeral CI environment values only.
- The container is removed at the end of the job. No MATRIX, Hostinger or production database is used.
- Added tests/Integration/mariadb_migration_smoke.php.

## Verified by GitHub Actions run #193
- Actual server: MariaDB 10.5.29-MariaDB-ubu2004.
- Four ordered migrations 001-004 applied successfully to a clean KRAL schema.
- Second migration run is idempotent; all migrations report already applied.
- Table and FK inventory validated.
- PDO::ATTR_EMULATE_PREPARES=false native prepares validated for queue and outbox repositories.
- Two independent PDO connections: a second worker cannot claim an already leased queue task.
- Outbox append inside caller transaction, duplicate event rejection, native claim and delivered state.
- Migration checksum drift is rejected; checksum restored in ephemeral test DB.
- All 23 smoke tests PASS.
- PHP syntax lint: 102 PHP files PASS.
- Tabler pinned installer: PASS (archive and CSS/JS SHA-256).
- Migration CLI default guard and outbox relay CLI default guard PASS.
- Overall run #193 SUCCESS.

## Root-cause fix included
MariaDB DATETIME(6) stores microseconds. Outbox rows used UTC_TIMESTAMP(6), but relay used second-precision gmdate(), so a new event could appear not due for part of a second. PP-M1-009 changed relay scheduling/claim timestamps to UTC microsecond precision. MariaDB outbox claim test now passes without sleeps.

## Scope limitations
- This is a disposable GitHub Actions MariaDB service, not a migration of MATRIX or Hostinger data.
- Hostinger production DB, backups/restore, cron and SMTP remain unverified.
- Provider API, payment, real video generation and production deployment were not performed.
