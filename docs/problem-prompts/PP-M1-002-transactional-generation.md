# PP-M1-002 — Job, wallet, outbox ve worker gerçek entegrasyonu
Amaç: Quote onayı ile job oluşturma, kredi rezervasyonu ve queue outbox'u tek DB transaction'a bağlamak.
Kapsam: idempotent client request key; quote expiry/one-time use; row lock/CAS wallet; balanced immutable ledger; jobs/job_attempts/job_events; outbox; queue_tasks; worker CLI bounded batch; lease renew/recover; retry/backoff/dead-letter; provider acceptance unknown; provider usage reconciliation; safe refund/release.
Kural: Network çağrısı sırasında DB transaction/row lock açık tutma. Belirsiz submit sonucunu otomatik tekrar etme. Müşteri başarı durumunu doğrulanmış medya tesliminden önce verme.
Kabul: eşzamanlı 2+ worker, double-click, duplicate webhook, crash after reserve, crash after provider accepted, provider timeout, retry exhausted, refund idempotency, reconciliation.
