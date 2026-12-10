# PP-M1-016 — Queue worker microsecond scheduling uyumu

## Kanıt
MariaDB 10.5 testinde OutboxRelay queue_tasks.run_after değerini DATETIME(6) ile microsecond hassasiyetinde yazıyor. QueueWorker claim için saniye hassasiyetinde now gönderdiğinde aynı saniyede `run_after <= now` koşulu false oluyor; relay başarılı görünse de worker task claim edemiyor.

## Gereksinimler
1. QueueWorker now, lease ve recoverExpired zamanlarını UTC microsecond precision ile üret.
2. DATETIME(6) compare değerleri aynı formatta olmalı.
3. SQLite queue fixture ve MariaDB 10.5 outbox->queue->worker entegrasyon testi PASS.
4. Provider POST yalnız queue worker içinde; DB transaction/row lock network sırasında açık olmamalı.
