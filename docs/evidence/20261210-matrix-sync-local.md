# MATRIX ↔ GitHub source synchronization — 2026-12-10

## Scope
The GitHub main tree contained 180 text/source files at the synchronization check. The MATRIX KRAL worktree had 144 tracked base files. 52 GitHub-only files were identified by path and copied to MATRIX because they did not exist locally; existing local files were not overwritten as part of that 52-file import.

## Synced to MATRIX
- GitHub Actions workflow and pinned Tabler installer.
- GenerationSubmission/SubmitGeneration, OutboxRelay, private media domain/storage, outbox repositories and migration 004.
- Config and CLI entrypoints for private storage and outbox relay.
- PP-CI and PP-M0–M5/M6 catalogue documents.
- MariaDB, outbox and private storage integration tests.
- Evidence reports for CI, Tabler, MariaDB, storage and generation submission.
- Updated canonical yol_harikasi.md from GitHub main.
- Authenticated POST /api/v1/jobs controller, route, CSRF/session security contract test and Composer script synchronized to MATRIX.

## Local verification
- php bin/lint.php: 106 PHP files, PASS.
- php tools/composer.phar validate --strict --no-check-publish: valid, exit 0.
- Local non-MariaDB smoke tests: 23 PASS, including generation HTTP route/security contract smoke. MariaDB test excluded locally because no dedicated KRAL DB credentials were configured.
- php bin/migrate.php default guard: exit 2, blocked before DB connection.
- php bin/relay-outbox.php default guard: exit 2, blocked before DB connection.
- GitHub Actions run #210: SUCCESS; 23 smoke tests including real disposable MariaDB 10.5.29 integration.
- GitHub Actions run #213: SUCCESS after generation-submission evidence/roadmap sync.
- GitHub Actions run #225: SUCCESS after authenticated generation endpoint evidence/roadmap sync.

## Local Git state
- Existing 144-file base index and the pre-existing staged/uncommitted work were preserved.
- Newly synchronized files remain untracked in the local Git index; no commit, reset, clean, stash or push was performed from MATRIX.
- Local Git author identity remains unset. No staged content was discarded.

## Scope limitations
- GitHub Actions MariaDB is disposable CI only; MATRIX/Hostinger production DB was not touched.
- Hostinger hPanel, SMTP, production cron, real provider APIs, payment sandbox, customer-facing generation route and live video delivery remain unverified.
- Binary Tabler archive and local screenshot evidence remain local-only where the GitHub contents API cannot upload binary data.

## Additional MATRIX live checks
- Local PHP server remained running at 127.0.0.1:8002; it was not restarted or stopped.
- GET /, /models, /roadmap and local Tabler CSS returned HTTP 200.
- Unknown route returned HTTP 404.
- Process inspection found local mariadbd.exe uses C:\\codes\\kingoseo-mariadb\\data\\my.ini. This is the KING/KingoSEO MariaDB service, not KRAL. It was deliberately not connected to or modified.
- No KRAL .env/dedicated DB credentials were available; local MariaDB integration was therefore not attempted.
- Latest GitHub Actions run #226: SUCCESS after local synchronization evidence update.
