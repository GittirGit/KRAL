# PP-M1-006 — Outbox expired lease ve max-attempt dead-letter

## Amaç
Outbox worker son deneme sırasında çökerse, lease süresi dolan ve attempts=max_attempts olan mesajın sonsuza kadar leased kalmasını önle.

## Gereksinimler
1. Claim öncesi süresi dolmuş ve attempts>=max_attempts mesajları dead durumuna taşı.
2. Lease token/expiry temizle; safe error code yaz; payload ve exception sızdırma.
3. Dead mesaj tekrar claim edilmesin.
4. SQLite integration test: max_attempts=1 claim, worker crash simülasyonu, lease expiry, next claim dead-letter, no further claim.
5. MariaDB locking testi gerçek KRAL DB hazır olana kadar BLOCKED.
