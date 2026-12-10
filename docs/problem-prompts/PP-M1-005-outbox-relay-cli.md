# PP-M1-005 — Outbox relay CLI ve cron güvenlik kapısı

## Amaç
Transactional outbox mesajlarını queue_tasks tablosuna taşıyan, Hostinger cron ile çağrılabilir bounded CLI giriş noktası oluştur.

## Gereksinimler
1. Yalnız CLI; HTTP üzerinden 404.
2. Varsayılan kapalı: `KRAL_RUN_OUTBOX_RELAY=true` olmadan DB bağlantısı kurulmasın, exit 2.
3. Yalnız KRAL DB guard ve dedicated kral_app account; başka DB yok.
4. Batch 1-100 ve lease 15-3600 saniye ile sınırla.
5. PdoOutboxRepository + PdoQueueTaskRepository + OutboxRelay kullan; provider API çağrısı yapma.
6. Güvenli JSON/line output; payload, secrets, user prompt ve exception details loglama.
7. CLI default guard, batch validation, SQLite relay tests, GitHub CI PASS.
8. Gerçek Hostinger cron testi ayrı hosting preflight ve yetki gerektirir; yapılmış sayma.
