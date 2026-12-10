# KALX-4 continuation — migration hardening — 2026-12-10

## Changes
- Added PSR-4 SqlScriptParser that splits SQL statements while preserving semicolons inside single/double-quoted strings, backtick identifiers and removing SQL line/block comments.
- Migration runner now obtains a MariaDB advisory lock, verifies dedicated DB name/account through Connection, refuses non-empty schema without KRAL ledger before any DDL, validates ledger schema, orders migrations deterministically, records applying/applied/failed, checks immutable SHA-256 checksums, and refuses automatic retry of failed/incomplete migrations.
- Default opt-in remains blocked; running bin/migrate.php without KRAL_ALLOW_MIGRATIONS=true exits 2 before connecting.
- Added unit parser fixture and parser scan over all 3 migration files.

## Verification on MATRIX
- Composer strict validate: PASS.
- Composer optimized autoload: 46 classes.
- PHP lint: 83 PHP files PASS (local PHP 8.5.10).
- SQL parser unit: PASS (comments, quoted semicolons, doubled quote, escaped backslash, malformed literal rejection).
- Migration parser: 001_core.sql 17 statements; 002_rbac_fx_payments_media.sql 17 statements; 003_auth_rate_limits.sql 1 statement; all parsed.
- Migration schema/FK target inventory: PASS.
- DB identity and dedicated account guard: PASS (no DB connection).
- Production APP_KEY guard: PASS.
- SQLite auth token/session and RBAC fixtures: PASS.
- Default migration opt-in guard: exit 2 as expected.
- No MariaDB connection, DDL, or real DB test was performed.

## Multi-agent status
- Four task-specific agent prompts and file ownership matrix are saved in docs/agents/.
- No independent subagent launch is claimed for this session.
