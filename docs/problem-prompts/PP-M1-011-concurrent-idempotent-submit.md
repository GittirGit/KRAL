# PP-M1-011 — Eşzamanlı aynı idempotency key ile üretim gönderimi

## Kök neden
İlk idempotency sorgusu quote row lock alınmadan önce çalışır. Aynı user/request key ile eşzamanlı ikinci istek ilk sorguda henüz job bulamaz, quote satırında bekler; ilk istek commit edince quote used olur ve ikinci istek duplicate job sonucunu döndürmek yerine quote-used hatası alabilir.

## Gereksinimler
1. İlk hızlı idempotency sorgusu korunabilir.
2. Quote SELECT ... FOR UPDATE sonrasında used_at/expiry reddinden önce aynı user+client_request_key job kaydını tekrar sorgula.
3. Aynı quote ise mevcut job sonucunu replay=true ile döndür; farklı quote ise idempotency conflict.
4. Unique constraints son savunma olarak kalmalı.
5. MariaDB 10.5 iki bağlantı/parallel transaction testiyle tek job, tek reserve, tek ledger transaction, tek outbox event kanıtla.
