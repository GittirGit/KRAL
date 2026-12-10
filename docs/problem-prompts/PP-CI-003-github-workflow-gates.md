# PP-CI-003 — GitHub Actions test kapsamı ve migration güvenlik kapısı

## Amaç
CI'nin yalnız Unit testlerini çalıştırıp Integration, Contract ve Security testlerini atlamasını engelle; migration guard'ı gerçekten kontrol et.

## Gereksinimler
1. Unit, Contract, Security, Integration klasörlerindeki mevcut *_smoke.php dosyalarını bul.
2. Her klasör boş olabilir; bash glob nullglob veya find ile güvenli liste oluştur.
3. Test başına ayrı log ve fail-fast davranışı sağla.
4. Composer validate, install/autoload ve PHP lint sırasını koru.
5. Migration komutu default durumda exit code 2 vermeli.
6. Migration guard KRAL_ALLOW_MIGRATIONS=false iken çalışmalı; hiçbir DB bağlantısı veya DDL oluşturmamalı.
7. Test sayısını raporla; hiç test bulunmaması CI'yi başarısız kılmalı.
8. GitHub Actions üzerinde doğrula.
