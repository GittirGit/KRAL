# PP-M1-004 — PDO native placeholder ve sürücü uyumluluğu

## Amaç
PDO::ATTR_EMULATE_PREPARES=false ile MariaDB native prepared statements kullanırken aynı named placeholder'ı bir SQL içinde birden fazla kez kullanma ve SQL'de olmayan bind parametresi gönderme hatalarını önle.

## Kapsam
PdoQueueTaskRepository, PdoOutboxRepository ve diğer PDO repositories.

## Gereksinimler
1. Her SQL placeholder tekil olsun; aynı değeri gereken her yere ayrı isimle bağla.
2. Sürücüye göre SQL değişiyorsa yalnız SQL'de kullanılan parametreleri bind et.
3. SQLite ve MariaDB 10.5 davranışlarını ayrı test et; SQLite fixture MariaDB kanıtı değildir.
4. Queue/outbox enqueue, claim, complete, fail, retry, lease recovery testleri korunmalı.
5. MariaDB native prepare testleri gerçek KRAL DB oluşana kadar BLOCKED olarak raporlanmalı.
