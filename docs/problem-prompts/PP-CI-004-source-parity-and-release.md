# PP-CI-004 — MATRIX ve GitHub kaynak bütünlüğü

## Amaç
KRAL yerel MATRIX çalışma ağacıyla GitHub main dalı arasındaki eksik kaynakları belirle ve güvenli biçimde eşitle.

## Gereksinimler
1. git ls-files ile izlenen yerel dosyaları al; tools, vendor, secrets, .env, private/tmp/logs ve lisans koşulları belirsiz assetleri otomatik yayınlama.
2. GitHub recursive tree ile karşılaştır; eksik, fazla ve farklı içerikleri SHA-256 ile belirle.
3. public/index.php, migrations, auth, provider contracts/adapters, model manifests, Tabler lisans/asset, tests, yol_harikasi.md ve evidence kontrol et.
4. Mümkünse tek bütünleşik Git tree/commit kullan; destek yoksa kontrollü gruplar kullan.
5. Her aktarım sonrasında remote tree ve blob içeriklerini doğrula.
6. Composer lock, lisans ve gizli dosya denetimi tamamlanmadan tam senkronizasyon iddiasında bulunma.
7. CI PASS ve local/remote parity olmadan release kabul etme.
