# KRAL KALX-4 queue worker evidence — 2026-12-10

Implemented: PDO queue repository, idempotent enqueue, due-time filtering, lease token ownership, bounded exponential retry, dead-letter state, expired-lease recovery, generic QueueWorker handler dispatch. Mock generation fixture deliberately produces no video URL; missing deliverable media ends in REVIEW_REQUIRED and test credits are released.

Local evidence previously recorded on MATRIX: PHP lint 90 files PASS; Composer strict validation and optimized autoload PASS; 21 test scripts PASS; SQLite queue fixture covers dedupe, future scheduling, lease ownership, retry/backoff, dead-letter and recovery; Playwright/Edge desktop 1440x1000 and mobile 390x844 routes PASS; migration default guard exits 2. SQLite is not MariaDB. No live provider call, payment, video output or MariaDB DDL. Production worker loop and transactional outbox integration remain incomplete.
