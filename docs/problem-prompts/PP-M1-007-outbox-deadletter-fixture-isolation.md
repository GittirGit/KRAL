# PP-M1-007 — Outbox dead-letter fixture izolasyonu

## Kanıt
GitHub Actions run #179: 22 test keşfedildi; outbox integration test son senaryoda `Expired exhausted outbox message was re-claimed` dedi. Uygulama, önceki testten kalan job.created:2 retry mesajını claim etti; test başka due event'i expired job.created:3 mesajı sandı.

## Gereksinimler
1. Her outbox test senaryosu bağımsız state veya izole dedupe/event key kullanmalı.
2. Dead-letter kontrolünde diğer pending mesajları ileri tarihe al veya ayrı DB fixture kullan.
3. Claim edilen mesajın event_key ve id'sini doğrula; yalnız null dönmesini kontrol etme.
4. Uygulama davranışını gereksiz değiştirme; fixture/test sırasını düzelt.
5. CI 22 smoke test PASS.
