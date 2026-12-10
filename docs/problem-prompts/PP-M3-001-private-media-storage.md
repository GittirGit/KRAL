# PP-M3-001 — Özel medya yükleme ve güvenli teslim
Amaç: Yol haritasındaki özel medya depolama, yükleme, tarama, saklama ve indirme.
Kapsam: private local/object storage adapter, staging/quarantine, mime sniffing, file size/duration/resolution limits, extension mismatch, malware scanning integration point, sha256, ownership, signed short-lived downloads, Range/stream, retention cleanup, deletion, orphan recovery.
Güvenlik: public webroot dışında; path traversal yok; SVG/HTML/script upload yok; signed URL kısa ömür; başka kullanıcının media ID'si IDOR ile erişilemez.
Kabul: T2V/I2V input fixtures, oversized/malformed/polyglot, traversal, IDOR, expired link, checksum, cleanup and restore tests.
