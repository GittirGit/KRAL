# KALX-4 — KRAL görev koordinasyonu

Dört bağımsız uzmanlık görevi ve dosya sahipliği:
1. `01-database-migrations.md` — migration ve MariaDB güvenliği.
2. `02-auth-security.md` — kayıt, giriş, oturum ve RBAC.
3. `03-billing-generation.md` — kredi, state machine ve provider orkestrasyonu.
4. `04-ui-quality-release.md` — Tabler, E2E ve yayın kalitesi.

## Gerçek ajan çalıştırma kaydı
Bu çalışma oturumunda kullanılabilir araç listesinde spawn/list/wait subagent eylemi görünmedi. Dört ajan promptu hazırlandı; gerçek alt ajan çalıştırıldığı iddia edilmez. Bu, Pro aboneliğinde özelliğin bulunmadığı anlamına gelmez.

## Dosya sahipliği
- Agent 01: `bin/migrate.php`, `database/migrations/**`, migration testleri.
- Agent 02: Auth domain/application/security/repository/controller/views ve auth testleri.
- Agent 03: Billing, generation, queue, provider adapters, model catalog ve ilgili testler.
- Agent 04: Views, public assets, browser smoke ve evidence.
- Ortak giriş noktası, composer, bootstrap ve routing ana koordinatörün tek yazma alanıdır.
