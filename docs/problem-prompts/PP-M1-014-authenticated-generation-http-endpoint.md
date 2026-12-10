# PP-M1-014 — Kimlik doğrulamalı üretim API endpoint'i

## Amaç
Atomik SubmitGeneration use case'ini müşteri HTTP akışına güvenli biçimde bağla.

## Route
POST /api/v1/jobs — JSON body: quote_id, client_request_id, confirm=true. Fiyat/kredi tutarı istemciden alınmaz.

## Güvenlik
1. Yalnız aktif, doğrulanmış oturum; user_id session repository'den alınır, body'den alınmaz.
2. Browser session için CSRF header zorunlu; origin/CORS same-origin.
3. JSON Content-Type ve body boyutu sınırı; alan tipi/uzunluğu strict validation.
4. SubmitGeneration stored quote snapshot ile çalışır; client fiyatı kabul edilmez.
5. 202 Accepted + public job ID; internal DB/provider errors sızdırılmaz.
6. 401/403/409/422/419/503 güvenli API hata sözleşmesi, correlation id ve cache-control no-store.
7. Route unit/contract testleri; MariaDB gerçek use case testi korunur. Provider HTTP bu request içinde çağrılmaz.
