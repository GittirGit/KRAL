# PP-M0-001 — Hostinger ve üretim ortamı ön kontrolü
Amaç: Gerçek Hostinger hesabı kapasitesini varsaymadan ölçmek.
Kapsam: PHP 8.3 CLI/web eşleşmesi, PDO MySQL, cURL, OpenSSL, mbstring, fileinfo, JSON, sodium, intl, upload/post limitleri, memory_limit, max_execution_time, disk/inode, cron sıklığı/çalışma süresi, outbound HTTPS/TLS, DB bağlantı sınırı, SMTP, ayrı site/docroot, ayrı DB/user, backup/restore, webhook erişimi.
Güvenlik: KRAL'a ait olmayan sitelere/DB'lere dokunma. Hiçbir sır veya tam config dump etme. Sadece read-only hPanel/env testleri; kaynakta credential yok.
Kabul: docs/evidence/hosting-preflight.md gerçek ölçümlerle tamamlanır; PHP web ve CLI ayrı ayrı doğrulanır; public docroot dışında config/storage/vendor korunur; yedek ve restore testi planlanır. Erişim yoksa her alan BLOCKED, tahmin yok.
