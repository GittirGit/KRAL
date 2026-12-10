# KRAL — 2026-12-10 devam turu: CI ve medya altyapısı

## Gerçek GitHub Actions kanıtı
- Run #48: SUCCESS; PHP 8.3, Composer, lint, 5 test, migration guard.
- Run #108: SUCCESS; 15 smoke test keşfedildi, tümü PASS; PHP lint 71 dosya PASS; Composer lock warning yok; migration guard exit 2 PASS; Node 20 deprecated uyarısı yok.
- Run #82 başarısızlığı: private storage testinde sahte PNG magic-byte fixture fileinfo tarafından image/png tanınmadı. Üretim MIME kontrolü gevşetilmedi; test fixture gerçek 1x1 PNG olarak değiştirildi. Run #85 SUCCESS.
- Run #88-#104 aktarım hataları: çoklu dosya response parser'ı bazı son dosyalara sonraki Markdown belgesini eklemişti. Kaynaklar tek dosya read ile tekrar alındı ve dosya sınırları düzeltildi. Eski failed run'lar tarihsel kayıttır; güncel #108 PASS.
- Checkout v5 ve Composer lock eklendi; run #108 logunda Node 20 ve composer.lock uyarısı yok.

## Bu turda yazılan PP'ler
- PP-M0-001 Hostinger preflight
- PP-M0-002 Tabler UI ve erişilebilirlik
- PP-M0-003 Composer lock
- PP-M1-001 MariaDB gerçek entegrasyon
- PP-M1-002 transactional job/wallet/outbox/worker
- PP-M2-001 provider adaptörleri
- PP-M3-001 private media storage
- PP-M3-002 gerçek MIME fixture
- PP-M3-003 kopyalama sonrası checksum
- PP-M4-001 payments/ledger/reconciliation
- PP-M5-M6-001 ileri video ve kontrollü yayın
- PP-CI-007 provider source boundary

## Bu turda kodlanan/aktarımı yapılanlar
- Queue PDO repository/worker source, mock generation E2E, SQL migration parser tests ve security migration tests GitHub'a aktarıldı.
- BytePlus/Wan provider adapters, HTTP transport, provider contract tests ve docs aktarımı yapıldı; kaynak dosya sınırları doğrulandı.
- Private media domain contract, LocalPrivateStorage, config/storage.php ve integration test eklendi.
- LocalPrivateStorage: private root, random storage keys, MIME sniffing allowlist, size limit, SHA-256, bounded temp copy, atomic rename, read/delete, traversal rejection. Kopyalama sonrası SHA-256 ve byte count yeniden kontrol edilir.
- Tüm provider offers ve candidate models disabled; canlı API/ödeme/video çağrısı yok.

## Açık kapılar
- Run #110, storage copy checksum hardening sonrası tetiklendi; sonucu henüz bekleniyor.
- MariaDB 10.5 gerçek test: ayrı KRAL DB/user/.env yok; DDL çalıştırılmadı.
- Hostinger gerçek hPanel preflight ve SMTP yok.
- Worker henüz transactional outbox/job/wallet/provider akışına bağlanmış üretim CLI daemon değildir.
- Media DB ownership/IDOR, upload HTTP endpoint, signed download, retention cleanup ve malware scanning henüz yok.
- Tabler assets ve tüm 144 local tracked file parity henüz tamamlanmadı.
- Ödeme provider sandbox, aggregator, model price/license/quality live verification yapılmadı.
- Dört gerçek subagent execution bu oturumda doğrulanabilir şekilde başlatılamadı; dört ayrı agent prompt ve file ownership planı var.

Run #108: https://github.com/GittirGit/KRAL/actions/runs/48515442279


## Transactional outbox continuation
- PP-M1-003 transactional outbox; PP-M1-004 PDO native placeholder safety; PP-M1-005 bounded CLI relay.
- Migration 004 adds outbox_messages with unique event/dedupe keys, payload hash, state, lease, attempts, backoff metadata and delivered timestamp.
- OutboxRepository/PdoOutboxRepository append is compatible with an outer DB transaction; OutboxRelay publishes idempotently to queue_tasks and marks delivery only after enqueue.
- bin/relay-outbox.php is CLI-only and disabled by default; requires KRAL_RUN_OUTBOX_RELAY=true before DB connect; bounded batch and lease; no provider HTTP call.
- Queue/outbox SQL statements use unique named placeholders for PDO native prepares. SQLite-specific insert binds only the placeholder used by SQLite SQL.
- GitHub Actions run #128: SUCCESS; 16 smoke tests PASS, PHP lint 77 files, Composer lock no update warning, migration and outbox CLI default guards PASS; Node 20 warning absent.
- Canonical yol_harikasi.md was synced from MATRIX (416 lines at latest sync) and contains this continuation record.
- MariaDB native prepare/locking tests remain BLOCKED until isolated KRAL DB credentials and backup are provisioned. SQLite is fixture-only.
