# PP-M1-001 — MariaDB 10.5 gerçek migration ve entegrasyon
Amaç: SQLite fixture'larını gerçek MariaDB 10.5 kabul testleriyle tamamlamak.
Kapsam: Ayrılmış DB_NAME=kral, DB_USER=kral_app, boş şema, backup/restore, migration 001-003, schema/FK/index/unique/check constraints, transactions, row locks, advisory lock, rate-limit concurrency, queue lease concurrency, charset/timezone/strict mode.
Güvenlik: KRAL .env ve dedicated DB doğrulanmadan DDL yok. Başka proje DB'si yok. Migration öncesi backup; destructive change yok; production credential logs yok.
Kabul: temiz DB migrate, ikinci çalıştırma idempotent, checksum drift reddi, applying/failed fail-closed, concurrent claim tek sahip, wallet/ledger atomicity, backup restore. Hostinger gerçek DB erişimi yoksa açık BLOCKED.
