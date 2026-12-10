# PP-CI-001 — JobState terminal API sözleşmesi

## Amaç
GitHub Actions PHP 8.3 testinde tests/Unit/job_state_machine_smoke.php dosyasının JobState::isTerminal() çağrısında fatal hata vermesini kök nedenden çöz.

## Kanıt
GitHub Actions run #34, job 149031232263:
- Composer metadata doğrulaması başarılı.
- Composer install/autoload başarılı.
- PHP syntax kontrolü 41 dosyada başarılı.
- İlk test tests/Unit/job_state_machine_smoke.php satır 5'te Call to undefined method Kral\\Domain\\Generation\\JobState::isTerminal() hatasıyla duruyor.

## Gereksinimler
1. Mevcut enum değerlerini ve JobStateMachine geçiş matrisini bozma.
2. Terminal durumları tek sözleşmede tanımla: succeeded, failed, cancelled terminal; review_required terminal değildir, çünkü inceleme sonrası teslim/başarısız/iptal geçişleri mevcut.
3. JobState::isTerminal(): bool ekle.
4. Birim testlerinde tüm enum değerlerini kontrol et; review_required false, üç nihai durum true doğrula.
5. PHP 8.3 lint ve gerçek GitHub Actions testi çalıştır.
6. Test geçmeden CI başarılı deme.
