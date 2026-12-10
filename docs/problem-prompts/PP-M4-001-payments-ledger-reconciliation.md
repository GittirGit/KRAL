# PP-M4-001 — Türkiye ödeme, paket, tahsilat ve iade
Amaç: iyzico veya PayTR sandbox ile ödeme ve kredi grant/refund.
Kapsam: resmi merchant API, 3DS/sandbox, callback signature, idempotent event, payment state machine, package version, ledger double-entry, chargeback/refund, invoice/tax metadata, reconciliation, admin finance role.
Kural: Gerçek ödeme veya ücretli merchant aktivasyonu yok; sandbox ve test credentials only. Callback imzası doğrulanmadan kredi verme. Tek ödeme için tek grant/refund idempotency key.
Kabul: success/fail/pending/duplicate callback/replay/invalid signature/partial refund/chargeback/reconcile mismatch; finance RBAC audit.
