# PP-M0-003 — Composer lock tekrarlanabilir kurulum

## Kanıt
GitHub Actions run #48/#82 logs: `No composer.lock file present. Updating dependencies to latest instead of installing from lock file.` Repo bağımlılıkları şu an boş olsa da bu uyarı tekrarlanabilir kurulum kabulünü bozar.

## Gereksinimler
1. Yerel KRAL composer.lock dosyasını incele; composer.json içerik hash'i eşleşmeli.
2. Kilitli paket yoksa packages ve packages-dev boş kalmalı; sahte dependency ekleme.
3. Composer 2.11.x metadata/plugin API uyumunu koru.
4. `composer validate --strict --no-check-publish` CI'de geçmeli ve lock dosyası değiştirilmemeli.
5. `composer install` update uyarısı olmadan tamamlanmalı.
