# PP-M1-019 — Ambiguous acceptance kredi rezervasyonu assertion

## Kanıt
Run #253: provider submit fake returns acceptanceUnknown=true, handler correctly transitions job to REVIEW_REQUIRED and preserves reserved credits. Test failed because assertion expected reserved balance to increase by another 40 even though baseline was captured after SubmitGeneration had already reserved those 40 credits.

## Gereksinimler
1. Baseline wallet balances captured after job reservation.
2. Ambiguous acceptance must leave available and reserved balances exactly unchanged from that baseline.
3. Definitive rejection must add reserved units to available and subtract same amount from reserved.
4. Keep provider call count/no-resubmit and no transaction during HTTP checks.
5. Re-run MariaDB 10.5 GitHub Actions integration test.
