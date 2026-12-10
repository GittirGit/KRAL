# PP-M3-002 — Özel medya MIME test fixture doğruluğu

## Kanıt
GitHub Actions run #82, job 149041311587: PHP lint geçti, 13 smoke test keşfedildi. private_storage_smoke.php ilk yüklemede `Uploaded content MIME type is not allowed or does not match` hatası verdi. Test, PNG imza baytları ve sıfırlarla sahte bir dosya üretmiş; fileinfo bunu gerçek image/png olarak tanımıyor.

## Gereksinimler
1. Üretim MIME doğrulamasını gevşetme; gerçek fileinfo MIME tespiti zorunlu kalsın.
2. Testte bilinen geçerli 1x1 PNG fixture kullan; magic bytes taklidi yapma.
3. Fixture'ın fileinfo MIME değerini testte image/png olarak doğrula.
4. Upload, checksum, read, delete, max size, declared MIME mismatch ve path traversal senaryolarını koru.
5. CI'yi yeniden çalıştır; gerçek PHP 8.3 GitHub Actions PASS olmadan tamamlandı deme.
