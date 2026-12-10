# PP-M1-008 — İzole MariaDB 10.5 CI entegrasyonu

## Amaç
SQLite fixture'larının doğrulayamadığı gerçek MariaDB 10.5 migration, PDO native prepare, unique/index/FK, transaction ve queue/outbox davranışını GitHub Actions üzerinde izole test et.

## Güvenlik
1. Yalnız ephemeral GitHub Actions service container `mariadb:10.5`; production/Hostinger/MATRIX DB yok.
2. Test DB adı `kral`, kullanıcı `kral_app`; CI-only parola yalnız workflow service env, kaynak/artefakt/log içine yazılmaz.
3. Migration yalnız test adımında `KRAL_ALLOW_MIGRATIONS=true`; normal guard step `false` kalır.
4. Test sonrasında servis container yok edilir.

## Kabul
1. MariaDB server version 10.5.x doğrula.
2. Migration 001-004 clean schema'da uygulanır; ikinci çalıştırma idempotent.
3. Table/FK/index inventory ve checksum mismatch rejection.
4. PDO::ATTR_EMULATE_PREPARES=false ile queue/outbox append/claim/complete/fail native prepares.
5. İki ayrı PDO connection ile lease claim tek worker'a verilir.
6. Transaction rollback ve outbox/job event idempotency.
7. GitHub Actions service healthcheck ve gerçek MariaDB test step PASS.
