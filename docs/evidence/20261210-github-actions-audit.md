# GitHub Actions günlükleri — sorun analizi ve düzeltme kaydı
Tarih: 2026-12-10
Depo: GittirGit/KRAL
İncelenen workflow: KRAL PHP CI, run #1–#48.

## Güncel kabul
- Run #46 (48512979064), commit 888c96cc04ff6e776f5abd2d8405e8a07f930add: SUCCESS.
- Run #48 (48513383687), commit 2e432e56b2b1a0f6cbd90f4a5a27e34dc707358c: SUCCESS.
- Run #48 adımları: checkout v5, PHP 8.3 kurulumu, Composer validate/install, PHP lint, tüm keşfedilen smoke testler ve migration default opt-in guard PASS.
- Run #48 logunda Node.js 20 deprecated uyarısı yok.
- Run #48 test keşfi 5 Unit smoke test buldu; bu, Integration/Contract/Security testlerinin repoda henüz bulunmadığı anlamına gelir. CI'nin yeşil olması tüm yol haritasının tamamlandığı anlamına gelmez.

## Kök nedenler ve PP'ler
1. PP-CI-001: JobState::isTerminal() eksik; enum'a terminal durum metodu eklendi, test bütün durumları kapsıyor.
2. PP-CI-002: LedgerTransaction int list beklerken test associative entry gönderiyordu; domain sözleşmesi account_code/user_id/delta_units şeklinde doğrulandı.
3. PP-CI-003: CI yalnız Unit testlerini çalıştırıyordu ve glob/klasör sorunları vardı; find ile Unit/Contract/Security/Integration taraması, fail-fast ve test bulunmama kontrolü eklendi.
4. PP-CI-004: MATRIX/GitHub dosya paritesi için envanter ve yayın kabul kriterleri yazıldı; tam parity henüz sağlanmadı.
5. PP-CI-005: Seedance ve Wan aday manifestleri GitHub kataloğunda eksikti; gerçek MATRIX kaynaklarından aktarıldı ve enabled=false kaldı.
6. PP-CI-006: actions/checkout@v4 Node20 deprecated uyarısı; v5'e yükseltildi ve Run #48 logunda uyarı yok.

## Eski workflow hataları
Run #1–#47 arasındaki başarısızlıklar, o anki ara commitlerin o anki kod/test ağacıyla çalıştırılmış tarihsel sonuçlarıdır. Daha sonra yapılan düzeltmeler eski workflow kayıtlarının sonucunu geriye dönük değiştirmez. Güncel main için kabul, son commitin başarılı workflow run'ıdır; #48 SUCCESS.

## Depo kapsamı ve açık farklar
- GitHub main ağacında 71 dosya var.
- Issue listesi boş; Pull Request listesi boş.
- Yerel MATRIX çalışma ağacının tam 144 dosyası henüz GitHub'a aktarılmış değil.
- Tabler dağıtım dosyaları, tüm integration/security/contract testleri, yol_harikasi.md ve tam evidence aktarımı eksik.
- Composer.lock repoda yok; CI Composer install sırasında boş paket çözümlemesi yapıp lock dosyası üretiyor. Lock dosyası repoya eklenip validate --strict ile kilit uyumu doğrulanmalı.
- Gerçek MariaDB/Hostinger, SMTP, canlı API, ödeme ve medya depolama testleri bu workflow'un kapsamı dışında ve yapılmış sayılmaz.

## Sonuç
Güncel GitHub Actions PHP CI hataları Run #48 itibarıyla giderildi. Tarihsel başarısız run kayıtları açık kalır. KRAL projesinin genel yol haritası ve yerel/GitHub kaynak senkronizasyonu hâlâ tamamlanmadı.
