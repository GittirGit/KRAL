# PP-M0-002 — Tabler UI ve erişilebilirlik tam kabulü
Amaç: Kanonik yol haritasındaki ekranları resmî Tabler Core 1.8.2 ile tamamlamak.
Kapsam: Lisans ve SHA-256 kanıtı, tek layout/partials, landing/pricing/models/auth/studio/history/library/billing/settings/support/admin/errors. Responsive 360/390/768/1024/1440/1920, keyboard, focus, contrast, reduced-motion, 200% zoom, screen reader, CSP ve broken assets.
Kural: ApexCharts ve diğer dist/libs lisansları ayrıca doğrulanmadan dağıtma. Sahte metrik/demo sayı yok. Gerçek API/DB olmadığı durumda empty-state açıkça göster.
Kabul: Playwright tüm route'larda desktop+mobile; axe veya eşdeğer a11y test; screenshot evidence; tüm navigation/form/CSRF doğrulama; lisans envanteri.
