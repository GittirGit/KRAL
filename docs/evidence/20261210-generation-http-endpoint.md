# KRAL authenticated generation HTTP endpoint — 2026-12-10

## Implemented
- Added POST /api/v1/jobs route in public/index.php.
- Added GenerationController with persistent session authentication, CSRF header validation, cross-site fetch rejection, JSON Content-Type enforcement, 16 KiB request limit and strict quote/request/confirmation validation.
- User identity is taken from SessionAuthenticator, never from the request body.
- The controller invokes SubmitGeneration, which locks quote and wallet and writes job, wallet reservation, balanced ledger, job event and outbox in one MariaDB transaction.
- The request does not call provider APIs. No client-supplied credit amount or provider model ID is accepted.
- Responses use 202 for accepted submissions, 401 for unauthenticated sessions, 419 for CSRF failure, 409 for business conflicts and generic 503 for infrastructure errors. Response cache is disabled.

## Verification
- Added tests/Contract/generation_http_contract_smoke.php to assert route registration and security wiring.
- GitHub Actions run #222 SUCCESS: PHP 8.3, Tabler asset integrity, PHP lint, 24 smoke tests, MariaDB 10.5 integration, migration/outbox CLI guards.
- MariaDB atomic submission acceptance is independently covered by run #210.
- Local MATRIX source synchronized for controller, route, test, Composer script and PP.

## Limitations
- This is not yet a browser-driven authenticated HTTP end-to-end test. The contract smoke test checks route wiring/security declarations; MariaDB test covers the underlying use case.
- Studio UI does not yet obtain/confirm quotes and call this endpoint.
- Provider submit/poll worker handler and real output delivery remain unimplemented.
- Hostinger production DB, cron and SMTP remain unverified.
