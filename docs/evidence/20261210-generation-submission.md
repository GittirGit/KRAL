# KRAL — Atomic generation submission acceptance
Date: 2026-12-10
Repository: GittirGit/KRAL

## Implementation
- Added PP-M1-010: atomic quote -> wallet reserve -> job -> balanced ledger -> job event -> transactional outbox.
- Added SubmitGeneration application use case and a separate PSR-4 GenerationSubmission result DTO.
- The service requires explicit confirmation, validates quote ownership and expiry, locks the quote and wallet rows, checks model offer/provider enabled state, reserves integer credits, writes one double-entry ledger transaction, marks quote used, records the job event and inserts the outbox event in the same MariaDB transaction.
- Provider HTTP is not called inside this transaction. Outbox relay later publishes the durable task.
- Added a second idempotency check after acquiring the quote row lock to handle a concurrent request waiting behind the first submission.

## Verified by GitHub Actions run #210
- MariaDB 10.5.29 disposable CI service; no MATRIX or Hostinger production database touched.
- Clean migrations 001-004 and second-run idempotency pass.
- PDO native prepares, queue/outbox lease ownership, migration checksum drift pass.
- Atomic generation test: first submit reserves 100 credits; wallet changes 500 available -> 400 available + 100 reserved; ledger entries sum to zero; one job and one outbox event.
- Same request key + same quote returns the existing job; no duplicate job, ledger transaction or outbox event.
- Insufficient credit rejected and quote remains unused.
- Expired quote rejected.
- PHP syntax: 104 files PASS.
- 23 smoke tests discovered and all PASS.
- Tabler 1.8.2 pinned asset installer PASS.
- Migration CLI and outbox relay CLI default opt-in guards PASS.
- Overall Run #210 SUCCESS.

## Known limitations
- This test uses CI-only ephemeral MariaDB 10.5 credentials and disposable schema.
- The submission use case is not yet wired to a customer-facing POST /api/v1/jobs route or complete quote-generation UI.
- Worker does not yet submit to a provider; real provider calls remain disabled and require separate authorization.
- Concurrent same-key behavior has the post-lock recheck implemented; a simultaneous multi-process submission stress test is still pending.
- Hostinger production DB, SMTP, cron, payment sandbox, private media ownership/download endpoint and real video output delivery remain open.
