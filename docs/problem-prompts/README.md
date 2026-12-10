# KRAL — CI sorun çözüm PP kataloğu

Bu dizindeki PP'ler GitHub Actions hatalarının kaynak koddan ve kanıttan hareketle çözülmesi için yazılmıştır.

- PP-CI-001: JobState terminal API eksikliği.
- PP-CI-002: Ledger entry shape uyumsuzluğu.
- PP-CI-003: GitHub Actions test kapsamı ve migration guard.
- PP-CI-004: MATRIX/GitHub kaynak paritesi ve yayın kapısı.

Uygulama sırası: 001 → 002 → 003 → 004. Her PP'nin kabul kriteri bağımsız doğrulanır.

## Yol haritası uygulama PP'leri
- PP-M0-001: Hostinger gerçek kapasite ve docroot ön kontrolü.
- PP-M0-002: Tabler tam UI ve erişilebilirlik kabulü.
- PP-M1-001: MariaDB 10.5 gerçek migration/entegrasyon.
- PP-M1-002: Job + wallet + outbox + worker atomik akışı.
- PP-M2-001: BytePlus, Alibaba ve aggregator adaptörleri.
- PP-M3-001: Özel medya yükleme ve güvenli teslim.
- PP-M4-001: iyzico/PayTR sandbox, ledger, iade ve mutabakat.
- PP-M5-M6-001: İleri video yetenekleri ve kontrollü yayın.

Uygulama kuralı: Bu PP'ler ilgili kod ve kanıtla tamamlanmadan yol haritası kapısı PASS sayılmaz. Ücretli servis, gerçek ödeme, canlı yayın ve üçüncü taraf veri aktarımı için ayrı açık kullanıcı yetkisi gerekir.

- PP-CI-007: Çoklu dosya aktarımında provider kaynaklarının belge metniyle kirlenmesi.
- PP-M3-002: Private storage MIME testinde sahte PNG fixture.
- PP-M3-003: Dosya kopyalama sonrası SHA-256/byte-count doğrulaması.
- PP-M0-003: Composer lock ile tekrarlanabilir kurulum.

- PP-M1-003: Transactional outbox ve idempotent queue relay.
- PP-M1-004: PDO native prepared statement placeholder uyumluluğu.
- PP-M1-005: Güvenli, opt-in outbox relay CLI.
- PP-M3-003: Medya kopyalama sonrası byte-count ve SHA-256 bütünlüğü.

- PP-M0-004: Sabitlenmiş Tabler 1.8.2 runtime asset kurulumu ve bütünlük doğrulaması.

- PP-M1-006: Outbox expired lease ve maksimum deneme sonrası dead-letter.

- PP-M1-006: Outbox lease süresi dolduğunda max-attempt dead-letter.
- PP-M1-007: Outbox dead-letter test fixture izolasyonu.

- PP-M1-008: İzole MariaDB 10.5 CI migration ve native PDO entegrasyonu.
- PP-M1-009: DATETIME(6) microsecond precision ile outbox scheduling/claim uyumu.

- PP-M1-010: Tek transaction içinde quote, wallet reservation, job, çift kayıt ledger ve outbox.
- PP-M1-011: Quote row lock sonrasında eşzamanlı idempotency re-check.
- PP-M1-012: MariaDB CHAR(26) public_id fixture uzunluğu.
- PP-M1-013: PDO fetchColumn ile SQL NULL ve satır bulunmama ayrımının doğru test edilmesi.
- PP-M1-014: Kimlik doğrulamalı POST /api/v1/jobs generation endpoint.
- PP-M1-015: Güvenli provider submit worker; acceptance-unknown durumunda tekrar ücretli POST engeli.
- PP-M1-016: Outbox relay ve queue worker arasında UTC microsecond scheduling uyumu.
- PP-M1-015: Güvenli provider submit worker ve acceptance-unknown tekrar engeli.
- PP-M1-016: Queue worker UTC microsecond claim zamanları.

- PP-M1-017: MariaDB provider definitive rejection, credit release, balanced ledger ve acceptance-unknown no-resubmit reconciliation senaryoları.

- PP-M1-018: MariaDB provider test fixture public_id CHAR(26) uzunluğu.
- PP-M1-019: Acceptance-unknown durumunda önceden rezerve edilmiş kredinin değişmeden kalması.
- PP-M1-020: Provider POST sonrası process crash senaryosunda ikinci POST'u engelleme.
