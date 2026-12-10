# PP-M1-010 — Tek transaction içinde analiz/video işi kabulü

## Amaç
Onaylanmış fiyat teklifini güvenli biçimde tek bir KRAL MariaDB transaction'ında işe dönüştürmek; çift tıklama, quote replay, kredi eksi bakiye ve outbox kaybını engellemek.

## İşlem sözleşmesi
1. Authenticated user ID, public quote ID, client request id ve explicit confirmation al.
2. Aynı user+client request key daha önce işlendi ise aynı job sonucunu döndür; farklı quote ile key reuse 409.
3. Quote'u user ownership, unused, expiry ve offer/model/provider enabled durumlarıyla SELECT ... FOR UPDATE doğrula.
4. Wallet satırını FOR UPDATE kilitle; yetersiz bakiye/eksik wallet işlem yaratmadan reddedilsin.
5. Job RESERVED oluştur; quote'u used_at ile tek kullanımlık işaretle.
6. Wallet available->reserved hareketini atomik güncelle; version artır.
7. Ledger transaction + dengeli iki entry (customer_available -units, customer_reserved +units) yaz; operation_key unique.
8. job_events ve outbox event'i aynı PDO transaction içinde ekle. Outbox relay queue'ya aktarır; provider HTTP çağrısı bu transaction'da kesinlikle yapılmaz.
9. Her hata tüm değişiklikleri rollback etsin; idempotent retry tek job/tek reserve/tek ledger transaction üretmeli.
10. DB timestamp UTC; para/kredi integer; client fiyatı kabul edilmez; stored quote snapshot kullanılır.

## Kabul testleri
- MariaDB 10.5 gerçek CI: success, insufficient wallet, expired quote, wrong owner, disabled offer, duplicate request, same key/different quote, simultaneous submit on same key, forced failure rollback.
- DB transaction/row locks and unique constraints prove exactly one job, one reservation, one ledger operation and one outbox event.
- No provider API calls; all offers remain disabled unless explicitly approved.
