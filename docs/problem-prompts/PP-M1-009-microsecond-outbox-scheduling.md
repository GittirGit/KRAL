# PP-M1-009 — MariaDB DATETIME(6) outbox schedule hassasiyeti

## Kanıt
Run #189 gerçek MariaDB 10.5 migration, queue native prepare ve queue two-connection claim adımlarını geçti; PdoOutboxRepository::claim yeni eklenen mesajı bulamadı.

Kök neden: outbox append MySQL dalı `UTC_TIMESTAMP(6)` ile microsecond precision `available_at` yazıyor; relay/test `gmdate('Y-m-d H:i:s')` ile saniye precision `now` gönderiyor. Aynı saniye içinde `available_at` birkaç yüz ms ileri olduğu için mesaj henüz due görünmüyor.

## Gereksinimler
1. Outbox scheduling/claim timestamps use UTC microseconds consistently (Y-m-d H:i:s.u).
2. OutboxRelay uses microsecond now/lease values; PDO DATETIME(6) preserves precision.
3. MariaDB 10.5 test claims a just-appended message deterministically without sleep/race.
4. SQLite fixture still passes.
5. Re-run all 23 smoke tests and CI; don't claim MariaDB integration until green.
