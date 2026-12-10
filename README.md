# KRAL — AI Video Platform

KRAL is a standalone PHP application. It is not part of KING, KingoSEO or KingoLink.

## Current status
- Tabler Core 1.8.2 assets are vendored locally.
- Current UI is a development shell; no provider calls, payments, user accounts or database writes are enabled.
- Video generation is intentionally disabled until provider terms, model versions, prices and contracts are verified.
- Read `AGENTS.md` and `yol_harikasi.md` before every task.

## Requirements
PHP 8.3+, PDO, cURL, OpenSSL, JSON, mbstring. MariaDB 10.5+ is the intended database. Composer 2 is required for dependency management; no third-party PHP runtime dependency is currently installed.

## Local preview
Run from the project root:
`php -S 127.0.0.1:8002 -t public public/index.php`

The development server is not production-ready. Never expose it to a public network.

## Safety
Copy `.env.example` to `.env`, generate a unique APP_KEY and configure a separate KRAL database before enabling any stateful feature. Never put credentials in source control.
