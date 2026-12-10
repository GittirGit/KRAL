# PP-M1-015 — Güvenli provider submit worker handler

## Amaç
Transactional outbox ile queue_tasks'a düşen generation.submit görevini gerçek provider adaptörüne güvenli biçimde bağla.

## Zorunlu akış
1. Job/offer/provider/quote verisini DB'den oku; job yalnız RESERVED ve offer/provider enabled olmalı.
2. Attempt kaydını ve SUBMITTING state/event'ini provider HTTP'den önce transaction içinde kaydet; request_sent_at ve deterministic idempotency key kalıcı olsun.
3. DB transaction'ını kapat; provider submit çağrısını transaction dışında yap.
4. Accepted: external_task_id kaydet, attempt accepted, job provider_queued.
5. Definitive rejection: job failed, wallet reservation aynı transaction içinde serbest bırak, dengeli immutable ledger release kaydı yaz.
6. Acceptance unknown veya process crash sonrası request_sent_at dolu ama sonuç kaydı yoksa tekrar ücretli POST gönderme; job review_required ve attempt acceptance_unknown olarak kilitle. Rezervi otomatik çözme; reconcile gerekir.
7. Adapter registry allowlist, HTTPS host validation, manifest offer ID, prompt schema ve media allowlist korunmalı.
8. Mock adapter yalnız testMode=true ile; production default false. Gerçek provider credentials/offer yoksa external request 0.
9. Queue handler idempotent; duplicate queue delivery ikinci provider POST üretmemeli.

## Kabul
MariaDB 10.5 testleri: mock accepted, definitive failure release, duplicate delivery, crash-after-send simulation, acceptance unknown no retry, balanced ledger, one attempt, no DB transaction during transport. Gerçek provider API çağrısı yalnız açık bütçe/izinle ayrı pilotta.
