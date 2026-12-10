# PP-CI-005 — Model manifest fixture parity

## Kanıt
GitHub Actions run #43 PHP lint başarılı. Unit testler auth, cost ve JobState adımlarını geçti. tests/Unit/manifest_smoke.php üç aday model bekliyor; GitHub main ağacında yalnız mock-video-v1.json vardı. Bu nedenle katalog içeriği testi başarısız oldu.

## Gereksinimler
1. MATRIX'teki catalog/models dizinini GitHub main ile karşılaştır.
2. Seedance ve Wan aday JSON dosyalarını gerçek yerel kaynaklardan aktar.
3. İki model de enabled=false kalmalı; doğrulanmamış model/offer aktifleştirilmemeli.
4. JSON parse ve manifest yapısını doğrula.
5. Unit test ve CI'yi yeniden çalıştır.
