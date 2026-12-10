# Provider submit worker — 2026-12-10

## Implemented
- Added GenerationSubmitHandler for generation.submit queue tasks.
- Worker locks job/offer/provider/quote metadata, validates active offer and input, records QUEUED -> SUBMITTING state and a durable job_attempt before provider network I/O.
- Database transaction is committed before calling the provider adapter.
- Accepted submit records external_task_id and advances job to provider_queued.
- Definitive rejection marks job failed, releases reserved credits and writes a balanced immutable ledger release transaction.
- Ambiguous acceptance or a process restart after request_sent_at never triggers another provider POST; the job is moved to review_required and the credit reservation is preserved for reconciliation.
- Duplicate queue delivery after accepted/review-required/terminal state does not submit again.
- QueueWorker now uses UTC microsecond timestamps matching DATETIME(6) run_after values written by OutboxRelay.

## Verification
- GitHub Actions run #241 SUCCESS.
- MariaDB 10.5.29 integration test creates a generation job, relays its outbox event to queue_tasks, runs GenerationSubmitHandler with test-only MockVideoProvider, verifies provider_queued and exactly one job_attempt, then delivers a duplicate task and verifies no second attempt.
- The test does not contact BytePlus, Alibaba or any external provider API.
- CI: PHP lint, 24 smoke tests, MariaDB migration/ledger/outbox/queue tests, Tabler integrity, migration and relay CLI opt-in guards PASS.

## Remaining
- Definitive provider rejection/refund and ambiguous acceptance crash/reconciliation branches need dedicated MariaDB fixtures.
- Provider poll worker, media transfer and delivery, real browser E2E and production hosting remain open.
- All live offers remain disabled unless separately approved.
