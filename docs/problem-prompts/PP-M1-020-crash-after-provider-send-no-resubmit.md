# PP-M1-020 — Provider request_sent_at sonrası process crash

## Amaç
Provider POST gönderilmiş ancak process external response kaydedemeden çökmüş gibi bir MariaDB durumu oluştur ve ikinci ücretli POST'u engelle.

## Gereksinimler
1. Test-only quote/job reserve oluştur.
2. Job state SUBMITTING ve job_attempt.request_sent_at dolu, acceptance_status=sent, external_task_id NULL olacak şekilde crash fixture oluştur.
3. GenerationSubmitHandler tekrar çalıştırıldığında provider submit çağrısı artmamalı.
4. Job REVIEW_REQUIRED, attempt unknown olmalı; reserved credit aynen korunmalı.
5. Duplicate queue delivery ikinci POST/attempt oluşturmamalı.
6. MariaDB 10.5 CI PASS ile kanıtla.
