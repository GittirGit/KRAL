# PP-CI-007 — Provider kaynak dosyası aktarım sınırları

## Kanıt
GitHub Actions run #88/#90 lint failed: AbstractHttpVideoProvider.php line 102, BytePlusVideoProvider.php line 148 and WanVideoProvider.php line 153 report `unexpected token "-"`. GitHub fetch shows these PHP files contain the tail of `docs/model-integration/byteplus-wan.md` appended after PHP class closure. The bulk extraction script failed to stop at the next file boundary for the last file in a batch.

## Gereksinimler
1. Re-read each exact source file independently from MATRIX; do not parse multi-file output with an unverified boundary.
2. Replace each corrupted GitHub file with the exact single-file source content.
3. Ensure PHP source ends at its class closing brace and contains no evidence/doc text.
4. Lint all provider classes and run contract adapter smoke tests.
5. Re-run GitHub Actions and inspect logs.
