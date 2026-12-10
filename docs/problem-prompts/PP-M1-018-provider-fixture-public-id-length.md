# PP-M1-018 — Provider rejection fixture public_id uzunluğu

## Kanıt
GitHub Actions run #248 MariaDB 10.5.29: `mariadb_migration_smoke.php:209` satırında `Data too long for column public_id`. Yeni provider rejection/unknown test fixture quote public_id değerleri CHAR(26) alanına 28/29 karakter gönderiyor.

## Gereksinimler
1. Quote public_id fixture değerlerini tam 26 ASCII karaktere indir.
2. Her fixture için uzunluk assert'i ekle; schema CHAR(26) ile aynı olmalı.
3. Mevcut test verilerini/benzersizliği koru.
4. MariaDB CI run tekrar çalıştır ve definitive reject/unknown testlerinin PASS olduğunu doğrula.
