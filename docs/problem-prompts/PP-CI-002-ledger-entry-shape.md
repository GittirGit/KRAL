# PP-CI-002 — Çift taraflı ledger entry veri sözleşmesi

## Amaç
Wallet/ledger smoke testinin beklediği entry nesnesi ile LedgerTransaction uygulamasının tür sözleşmesi arasındaki uyumsuzluğu düzelt.

## Kanıt
Yerel tests/Unit/wallet_ledger_smoke.php şu biçimi kullanıyor: account_code, user_id (int|null), delta_units.
Mevcut LedgerTransaction list<int> kabul ediyor ve array_sum(entries) çağırıyor. Bu iki sözleşme uyumsuzdur.

## Gereksinimler
1. Ledger entry alanlarını doğrula: account_code, user_id (int|null), delta_units (int).
2. Her transaction en az iki entry içermeli.
3. Tüm delta_units toplamı sıfır olmalı.
4. Boş operation key, bozuk hesap kodu, yanlış tip, tek satır ve dengesiz kayıt reddedilmeli.
5. Public readonly property ve mevcut çağrı biçimi korunmalı.
6. Pozitif/negatif dengeli ve bozuk kayıt testleri ekle.
7. PHP 8.3 ve GitHub Actions testleriyle doğrula.
