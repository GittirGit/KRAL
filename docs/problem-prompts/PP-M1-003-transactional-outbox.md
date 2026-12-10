# PP-M1-003 — Transactional outbox ve queue relay

## Amaç
Job/credit/ledger DB transaction'ında kuyruk mesajını atomik yazıp, process crash sonrasında güvenle queue_tasks tablosuna aktarmak.

## Gereksinimler
1. Migration 004 ile outbox_messages tablosu ekle; unique event key, payload hash, state, available_at, lease token/expiry, attempts, safe error code, delivered_at.
2. Outbox insert, job ve wallet transaction'ıyla aynı PDO transaction içinde kullanılabilecek repository contract olsun; repository kendi transaction'ını başlatmasın.
3. Relay bounded batch ve lease/CAS ile due messages claim etsin; aynı event iki kez queue'ya düşse bile queue dedupe key idempotent olmalı.
4. DB transaction içinde provider HTTP çağrısı yapma.
5. Relay crash before/after enqueue, duplicate relay, expired lease, dead-letter testleri.
6. MariaDB 10.5 locking testleri daha sonra gerçek DB üzerinde; SQLite test fixture olarak etiketlensin.
7. Migration checksum immutability korunmalı; 001-003 değiştirilmesin.
