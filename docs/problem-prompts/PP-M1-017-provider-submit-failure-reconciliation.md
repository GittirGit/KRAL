# PP-M1-017 — Provider submit rejection ve belirsiz kabul mutabakatı

## Amaç
GenerationSubmitHandler'ın yalnız accepted yolunu değil, definitive rejection ve acceptance-unknown/crash yollarını gerçek MariaDB 10.5 üzerinde kanıtla.

## Gereksinimler
1. Fake VideoProvider fixture ekle; gerçek dış API çağrısı yapmasın ve çağrı sayısını saysın.
2. Definitive rejection: job FAILED, attempt rejected, reserved credits available'a iade, reserved=0, ledger release iki kayıt ve toplam sıfır; duplicate delivery yeni POST/ledger üretmesin.
3. Acceptance unknown: job REVIEW_REQUIRED, attempt unknown, rezerv kredi korunur; duplicate delivery sonrası submit count aynı kalır.
4. Crash-after-send simülasyonu: request_sent_at dolu, attempt acceptance_status sent, job SUBMITTING; worker ikinci provider POST yapmadan review_required'a geçirir.
5. DB transaction provider submit çağrısı sırasında açık olmamalı.
6. Her senaryo ayrı user/job/quote ile izole; deterministic test data.
7. GitHub Actions MariaDB 10.5.29 run PASS ve evidence.
