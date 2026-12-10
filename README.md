# KRAL — AI Video Platform

KRAL is an independent PHP application. It is not part of KING, KingoSEO or KingoLink.

## Current implementation status
- Tabler Core 1.8.2 local UI assets are used.
- PHP application shell, model manifest catalogue, provider contracts and disabled BytePlus/Wan adapter candidates exist.
- Registration, login, email verification, persistent session and RBAC code exists, but requires a dedicated KRAL MariaDB database and SMTP configuration before it can operate end-to-end.
- Queue repository and worker batch abstractions exist; a production worker process and transactional job/wallet/provider outbox integration are not complete.
- Mock provider is test-only and does not fabricate a deliverable video URL.
- No live provider calls, payments or production video generation are enabled.
- Read `AGENTS.md` and `yol_harikasi.md` before every task.

## Requirements
PHP 8.3+, PDO MySQL, cURL, OpenSSL, JSON, mbstring. MariaDB 10.5+ is intended. Composer 2 is used for scripts and autoload.

## Local preview
Run from the project root:
`php -S 127.0.0.1:8002 -t public public/index.php`

The development server is not production-ready. Never expose it to a public network.

## Setup safety
Copy `.env.example` to `.env`, generate a unique APP_KEY and configure a dedicated empty KRAL database and `kral_app` user before enabling stateful features. Never commit credentials. Migrations require explicit opt-in and a verified backup.

## Verification
`php tools/composer.phar validate --strict --no-check-publish`
`php bin/lint.php`
