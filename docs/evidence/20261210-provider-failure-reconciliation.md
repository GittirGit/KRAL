# Provider failure and ambiguous acceptance reconciliation — 2026-12-10

## Problem prompts
- PP-M1-017: definitive rejection and acceptance-unknown reconciliation.
- PP-M1-018: quote public_id fixture length must match CHAR(26).
- PP-M1-019: compare ambiguous acceptance wallet balances to the already-reserved baseline.
- PP-M1-020: simulate crash after provider request_sent_at and prohibit a second POST.

## Implemented test coverage
- Test-only fake VideoProvider, no external API calls.
- Definitive rejection: job FAILED; only the current job's reservation is returned to available; reserved decreases by exactly that amount; release ledger has two balanced entries; duplicate delivery does not call provider again.
- Acceptance unknown: job REVIEW_REQUIRED; attempt state unknown; the already-reserved balance is unchanged; duplicate delivery does not issue another provider POST.
- Crash-after-send: job SUBMITTING with request_sent_at and acceptance_status=sent; handler moves it to REVIEW_REQUIRED without calling provider submit again; wallet balances remain unchanged; duplicate recovery remains no-resubmit.
- Provider network call occurs outside a DB transaction.

## GitHub Actions acceptance
- Run #255 SUCCESS: PHP 8.3, 107 PHP files linted, 24 smoke tests, MariaDB 10.5.29 integration, Tabler integrity, migration/outbox default opt-in guards.
- Run #257 SUCCESS: includes crash-after-send no-resubmit case; all workflow steps successful.
- No Node.js 20 deprecation warning and no missing Composer lock warning.
- MariaDB is an ephemeral CI service; this is not Hostinger production DB validation.
- No real provider API, payment, or video generation was executed.
