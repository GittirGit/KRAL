# PP-M2-001 — Seedance, Wan ve aggregator sağlayıcı adaptörleri
Amaç: Kanonik yol haritasındaki sağlayıcıları güncel resmî API ve ticari hak kanıtıyla entegre etmek.
Kapsam: BytePlus ModelArk Seedance, Alibaba Model Studio Wan, en az bir aggregator (fal.ai veya MuAPI aday). Endpoint, model/version, region, request/response, async polling, cancellation, pricing unit, rate limit, output host, data retention, resale rights, content policy.
Kural: Her model/offer default disabled. Güncel doküman/fiyat/lisans olmadan aktivasyon yok. API key sadece secret store/env. İlk test fake transport; canlı sandbox yalnız açık kullanıcı izni ve bütçe sınırı.
Kabul: contract tests, invalid payload, timeout, 429, 5xx, ambiguous acceptance, poll, malformed JSON, SSRF, output host allowlist, cost quote; dokümantasyon linkleri ve fiyat snapshot.
