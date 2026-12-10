# PP-M0-004 — Sabitlenmiş Tabler runtime asset kurulumu

## Amaç
GitHub deposunda 764 KB CSS ve 209 KB JS dosyasını elle/metin API'siyle taşımadan, temiz kurulumda resmî @tabler/core 1.8.2 varlıklarını güvenli ve tekrarlanabilir biçimde hazırlamak.

## Gereksinimler
1. Yalnız sabitlenmiş npm package URL, sürüm ve SHA-256/SHA-512 bütünlük değeri kullan.
2. HTTPS, TLS doğrulama, redirect kapalı, maksimum indirme boyutu.
3. Arşivden yalnız `dist/css/tabler.min.css` ve `dist/js/tabler.min.js` dosyalarını çıkar; path traversal ve zip-slip engelle.
4. Çıkarılan CSS/JS byte count ve SHA-256 kaynak doğrulama belgesiyle eşleşsin.
5. MIT lisans dosyasını üçüncü taraf bildiriminden kopyala.
6. Var olan asset aynı hash ile eşleşiyorsa no-op; farklıysa yalnız doğrulanmış dosyayla atomik değiştir.
7. Composer install ve CI'de installer çalışsın; browser smoke gerçek dosyaları doğrulasın.
