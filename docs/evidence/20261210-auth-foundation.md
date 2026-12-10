# KRAL authentication UI and persistence foundation — 2026-12-10

## Implemented
- Tabler registration, login, email verification confirmation, verification success, account and access-denied views.
- GET /register, GET /login, GET /verify; POST /register, POST /login, POST /verify, POST /logout; protected GET /account and role-protected GET /admin.
- CSRF token validation for every state-changing form.
- Registration normalizes email, applies password length policy and stores password_hash; new accounts remain pending until email token verification.
- Verification tokens are random, SHA-256 hashed at rest, expire after 24 hours, old pending tokens are invalidated, and one-time verification atomically consumes token + activates user in the repository transaction. GET only displays confirmation; POST consumes token to avoid link-preview bots.
- Session IDs rotate on login, only active accounts can log in, session IDs are stored hashed in user_sessions, expiry is 12 hours, logout revokes persistent session record.
- PDO authorization checks active user + user_roles + role_permissions + permissions before admin route.
- Login rate limiter uses DB-backed fingerprint, 5 failures in 15 minutes, 15-minute block, reset after successful authentication.
- Local mode never attempts external email delivery; it exposes a verification link only in the local confirmation page. Production mode uses PHP mail() with MAIL_FROM; actual Hostinger SMTP/mail delivery is not configured or verified.
- Migrations 002 and 003 define RBAC, session, FX/payment/media/audit and auth_rate_limits schemas.

## Tests
- PHP lint: 80 PHP files PASS on local PHP 8.5.10.
- Auth service unit test PASS.
- CSRF issue/validate/reject/rotate PASS.
- Session fixation/login/logout PASS.
- PDO user repository with SQLite fixture PASS (prepared statements, pending account, atomic customer-role assignment).
- PDO verification/session repositories with SQLite fixture PASS (token expiry, replay rejection, account activation, persistent session revoke).
- DB auth rate limiter with SQLite fixture PASS (threshold, block, clear).
- PDO authorization with SQLite fixture PASS (allow/deny and pending-account block).
- Production APP_KEY bootstrap guard PASS.
- Migration schema inventory/FK checks PASS for all three migration files.
- Provider contract tests retained PASS.
- Playwright/Edge desktop 1440x1000 and mobile 390x844: home, studio, models, roadmap, register, login, verification form; all HTTP 200, no horizontal overflow, no page JavaScript errors, Tabler CSS loaded, auth forms contain CSRF fields. Unknown route 404.
- Mobile register screenshot visually reviewed.

## Explicitly not verified
- KRAL .env does not exist; DB_NAME/DB_USER/DB_PASSWORD and MAIL_FROM are not configured.
- MariaDB Windows service is running, but no KRAL DB credentials exist. No connection was attempted because the service may host unrelated projects and KRAL must not touch their databases.
- No MariaDB 10.5 migration execution; no DB backup/restore.
- No real email sent; PHP mail() and Hostinger SMTP delivery not verified.
- No live registration/login/verification/account/admin POST flow against MariaDB.
- No rate-limit concurrency test against MariaDB.
- No password reset, MFA, email resend workflow, account deletion, or session management UI.
- Hostinger hPanel/CLI/cron/storage quota/docroot/webhook checks remain blocked.
- No independent subagent creation tool is available in this environment; four specialist review tracks are not claimed as independent agents.

## Browser evidence
- docs/evidence/kral-register-desktop.png
- docs/evidence/kral-register-mobile.png
- docs/evidence/kral-login-desktop.png
- docs/evidence/kral-login-mobile.png
- docs/evidence/kral-verify-desktop.png
- docs/evidence/kral-verify-mobile.png
- Existing home/studio/models/roadmap screenshots were refreshed by the same regression run.
