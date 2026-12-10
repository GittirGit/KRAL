# KRAL — AI Video Üretim Platformu | Kanonik Yol Haritası
**Sürüm:** 1.0 — 09.12.2026 | **Durum:** geliştirme şartnamesi; uygulama ve ücretli canlı test yapılmadı.
**Proje sahibi:** Salih. **Proje kökü:** C:\Users\salih\Desktop\projeler\KRAL
**Amaç:** Türkiye'de kendi markasıyla satılabilecek, düşük üretim maliyetli, çok sağlayıcılı, genişletilebilir yapay zekâ video SaaS'ı.
**Kabul ilkesi:** Bu belge eksiksiz uygulanacak, bütün kabul kapıları kanıtlanacak. Sıfır hata garantisi teknik olarak verilemez; bilinen kritik/yüksek hatalar sıfır, doğrulanmamış fonksiyonlar kapalı, tüm kabul testleri başarılı olmadan yayın YASAK. Belgeyi değiştiren kararlar ADR olarak kaydedilir; tamamlanmış gibi işaretleme yasak.

## 0. Değiştirilemez sınırlar
- KRAL, KING/KingoSEO/KingoLink değildir. KING dizinine, veritabanına, Git deposuna, oturumlarına, API anahtarlarına, portuna, protokollerine, kullanıcılarına veya dosyalarına dokunma; kod kopyalama ve ortak çalışma zamanı bağımlılığı kurma. KING üzerinde hiçbir komut çalıştırma.
- KRAL kendi Git deposu, ayrı DB kullanıcısı ve şeması, ayrı .env, APP_KEY, oturum çerezi (KRAL_SESSION), log, depolama prefix/bucket, webhook yolları, cron ve test ortamı kullanır. Yerel aday adres http://127.0.0.1:8002; port boşluğu teyit edilmeden kullanma. Üretim domaini henüz belirlenmedi. Aynı Hostinger hesabı kullanılacaksa ayrı site/docroot, ayrı yetkiler ve kapasite sınırları gerekir; paylaşımlı hesabın mutlak izolasyon sağlamadığı kabul edilir.
- TABLER zorunlu. Bootstrap 5 tabanlı resmî Tabler bileşenleri ve yerel, sürümü sabitlenmiş CSS/JS kullanılır. React/Next/Vue çalışma zamanı, Docker, sürekli Python/Node servisleri veya yerel GPU zorunlu olmayacak. Node varsa yalnız geliştirme/build aşamasında.
- Ağır AI üretimi, upscale, transcode, ses/görüntü birleştirme harici servislerde yapılır. Hostinger üzerinde FFmpeg/GPU/uzun süre açık HTTP isteği yok. PHP yalnız kimlik, doğrulama, fiyatlandırma, kuyruk, REST, ödeme, metadata ve erişim yönetir.
- Ücretli API çağrısı, abonelik, kredi yükleme, gerçek ödeme, üretim yayını ve üçüncü kişiye veri aktarımı açık yetkilendirme olmadan yapılmaz. İlk çalışma mock/sandbox. API anahtarları hiçbir zaman repoya, istemciye veya loga girmez.
- Her dosyanın sahipliği, lisansı, kaynağı; her bağımlılığın sürümü ve bütünlük izi kayıtlı. İşletme bütçeleri ve fiyatlar yönetilebilir, fakat hiçbir üretim modeli doğrulanmadan aktif olmaz.

## 1. Ürün kapsamı ve öncelik
| Sürüm | Kapsam | Kabul |
|---|---|---|
| M0 | Bağımsız proje, Tabler, temel altyapı, güvenli kurulum | temiz ortamda kurulum + smoke |
| M1 | Üyelik, panel, dinamik katalog, mock model, kredi rezervasyonu, geçmiş | uçtan uca ücretsiz mock test |
| M2 | Seedance/BytePlus, Wan/Alibaba, en az bir çoklu model API adaptörü (aday fal.ai/MuAPI) | gerçek doküman + sandbox/izinli pilot |
| M3 | Görselden/metinden video, özel dosya yükleme, güvenli çıktı teslimi, sağlayıcı karşılaştırma | fiyat ve aynı model/sürüm doğrulaması |
| M4 | Türkiye ödeme sağlayıcısı (iyzico veya PayTR), paketler, yönetim, faturalama, müşteri destek | imzalı sandbox ödeme ve mutabakat |
| M5 | Avatar, lip-sync, image animation, video-to-video, karakter/reaksiyon, ses/altyazı | her yetenek için lisans + kalite + maliyet kabulü |
| M6 | Kontrollü satış ve ölçeklendirme | tüm yayın kapıları, geri dönüş, izleme |
MVP yalnız text-to-video (T2V), image-to-video (I2V), geçmiş ve indirme; diğerleri işlevsel olana dek pasif. İlk üretim sağlayıcıları adaydır; erişim ve gerçek fiyat güncel dokümanla doğrulanır. Kapsam dışı: GPU satın almak, 3D editör, KING entegrasyonu, sahte sınırsız paket, canlı video yayıncılığı.
Kullanıcı akışı: kayıt/doğrulama -> model/şablon seç -> girdi ve çıktı özellikleri -> sunucudan fiyat teklifi -> açık onay -> kredi rezervasyonu -> görev kabulü -> harici işlem -> doğrulanmış ilerleme -> çıktı teslimi -> tahsilat/iadeler -> geçmiş/indirme. Bir sayfaya bakmak ücretli işlem başlatmaz.

## 2. Teknik seçimler ve kurulum ön koşulları
- PHP 8.3, Composer 2, PSR-4, strict_types, PDO veya ince veritabanı katmanı; MariaDB 10.5 uyumluluğu hedef. İlk tasarım: framework zorunlu olmayan modüler PHP, sunucu tarafında HTML/PHP view; ihtiyaç olursa ADR ile framework seçilir. PSR-3 logger, PHP HTTP istemcisi (cURL veya Guzzle), PHPUnit, PHPStan, Playwright (yalnız yerel test). Tam bağımlılık sürümlerini composer.lock ile kilitle, composer audit.
- MariaDB InnoDB, utf8mb4, UTC zaman, STRICT SQL mode; parasal değer FLOAT/DOUBLE değil tam sayı (TRY kuruş, USD mikrocent yerine USD mikro-dolar 1 USD=1.000.000 birim); kredi ayrı tam sayı birim. FX, vergi ve yuvarlama versiyonlu. TRY kuruş ve USD mikro-dolar toplama karıştırılmaz. 64 bit taşma/sınır testleri. Tarih UI'da Europe/Istanbul.
- Hosting ön incelemesi: PHP sürümü, PDO MySQL/cURL/openssl/mbstring/fileinfo/json/sodium/intl, memory_limit, max_execution_time, upload_max_filesize/post_max_size, disk/inode, CPU/RAM, dış HTTPS, TLS sertifika, cron minimum aralık, CLI PHP yolu, cron çalışma süresi, DB bağlantı sayısı, backup/restore, public docroot, webhook dış erişimi, SMTP, ayrı kullanıcı/DB ve güvenlik. hPanel gerçek limitlerini ölç ve docs/evidence/hosting-preflight.md içine kaydet; webdeki genel tarifleri gerçek hesabın limiti sayma.
- Yerel PHP sunucusu yalnız geliştirme; production LiteSpeed/Apache web kökü public/. Hostinger public_html zorunluysa public içeriğini oraya dağıtıp app/config/vendor/storage'ı dışarıda tut. .env, log, git, backup, SQL, kaynak ve cron dosyalarının dış erişimini 403/404 ile doğrula; sağlanamıyorsa yayın yok.
- Bağımsız .env.example (boş sırlar), .gitignore, composer.json/lock, README.md, AGENTS.md (yalnız KRAL), docs/ADR, migrations ve kurulum kontrolü. Üretimde display_errors=Off; test/üretim konfigürasyonları ayrı. Üretim anahtarı CSPRNG ile, env üzerinden okunur.
- Tabler sürümü: 09.12.2026 tarihli resmî GitHub/npm kaynağında v1.8.2; indirme sırasında gerçek tag/commit ve SHA-256 kaydet. Resmî upstream MIT. Ancak dist/libs içindeki ApexCharts dahil eklentiler ayrı lisanslıdır; uygunluğu kanıtlanmamış hiçbir eklenti dağıtılmayacak. Grafik için ilk sürümde Tabler CSS barları veya izinli MIT kütüphane. Tabler Core CSS/JS ve gereken font/görsel dosyalarını lisans denetiminden sonra yerel public/assets/vendor/tabler/ içine kopyala. CDN latest kullanma. Node runtime üretimde gerekmez.
- Harici servis adresleri yalnız sunucu konfigürasyonundaki izinli HTTPS host/path şablonlarından oluşturulur; admin panelinde serbest URL ile SSRF açığı oluşturma.

## 3. Dizin planı (geliştirilecek; mevcut kabul edilmez)
```text
KRAL/
  yol_harikasi.md
  README.md / AGENTS.md / .gitignore / .env.example
  composer.json / composer.lock
  third_party/tabler/            # salt upstream kaynak, tag/commit sabit
  third_party/tabler-core/       # derlenmiş paket varsa, dağıtım öncesi lisans ayıkla
  public/
    index.php                    # tek giriş, route dispatcher
    assets/vendor/tabler/        # denetlenen sabit sürüm
    assets/css/kral.css
    assets/js/kral.js
  app/
    Bootstrap.php
    Http/{Router,Middleware,Controllers,Requests,Responses}/
    Domain/{Auth,Models,Generation,Billing,Media,Payments,Audit}/
    Application/{Catalog,Quote,Submit,Reconcile,Deliver,Refund}/
    Infrastructure/{Database,Http,Storage,Mail,Queue,Security}/
    Providers/{Contracts,Registry,Mock,BytePlus,Alibaba,Fal,MuApi}/
    Views/{layouts,partials,auth,studio,history,billing,admin,errors}/
  config/{app,db,security,providers,storage,limits}.php
  catalog/{schema.json,models/,providers/,pricing/}
  database/{migrations,seeds}/
  bin/{migrate,check-env,worker,reconcile,cleanup,backup,restore-check}.php
  storage/{logs,private,tmp,evidence}/ # web kökü dışında
  tests/{Unit,Integration,Contract,Security,E2E,Fixtures}/
  docs/{adr,api,licenses,evidence,runbooks,model-integration}/
```
Tek yön bağımlılık: Controller -> Application -> Domain contract <- Infrastructure. View içinde SQL, cURL, fiyat ve tahsilat yok. Domain katmanı HTTP/HTML bilmez. Provider katmanı kullanıcı bakiyesi veya ödeme bilmez. Model başına ayrı müşteri sayfası/kopyala-yapıştır controller yok.
Git: bağımsız root repo, third_party kaynak checkout'ının nested repo olarak kazara eklenmemesi için manifest + .gitignore veya açık submodule; root repoya yalnız gerekli lisanslı dağıtım dosyaları, kaynak ve lock kayıtları. API sırları, müşteri dosyaları, tmp, test kişisel verisi ve vendor çıktılarını push etme. Kullanıcı istemedikçe GitHub üzerinde repo oluşturma/push yok.

## 4. Tabler tasarım sistemi ve ekranlar
- Tabler header/sidebar, cards, forms, badges, alerts, modals, dropdowns, tables, empty states, toasts, pagination, offcanvas, skeleton, progress, button-loading; Tabler sınıflarını resmî dokümana göre kullan. Tek layout, partial, form/error, status badge, credit badge, model card, media card, empty/error state ve modal bileşeni. Tema renkleri CSS custom properties; açık/koyu/sistem, Türkçe, erişilebilir kontrast, focus-visible, reduced motion.
- Mobil 360/390, tablet 768, masaüstü 1024/1440/1920 px. Sidebar mobile offcanvas, üretim paneli masaüstünde iki kolon; mobilde dikey, önizleme ve ana buton erişilebilir. 9:16, 16:9, 1:1, 4:5 video oranları. Video poster, native controls, autoplay yok; alt metin/etiket, klavye, ARIA live yalnız anlamlı durumlarda. 200% zoom ve ekran okuyucu.
- Marka: KRAL yazı logosu, sade premium tasarım, koyu lacivert/antrasit ve kontrollü altın vurgusu aday; renkler kullanıcı onayı/ADR ile kesinleşecek. KING logosu/renkleri/dosyaları yok. Sahte istatistik, boş demo verisi veya gerçeğe aykırı % ilerleme yok.
- Ekran envanteri:
  - GET /, /pricing, /models, /terms, /privacy, /contact: ürün, doğrulanmış yetenek, fiyat, kullanım koşulları.
  - /login, /register, /verify, /forgot-password, /reset-password, /account/security: doğrulama, şifre, oturumlar.
  - /studio: model/işlev seçimi, dinamik form, örnekler, referans medya, oran, çözünürlük, süre, seed/ses (varsa), kredi teklifi, onay.
  - /studio/templates: lisanslı şablonlar; reaction, ürün reklamı, shorts, avatar; parametre presetleri dinamik model şemasına uyumlu.
  - /jobs, /jobs/{id}: gerçek durum, süre, hata açıklaması, toplam maliyet, önizleme, erişim kontrollü indirme, yeniden üretim için YENİ onay.
  - /library: kişisel yüklemeler/çıktılar, filtre, boyut, son kullanma, silme.
  - /billing, /billing/packages, /billing/transactions, /billing/invoices: bakiye, rezerv, kredi hareketleri, paket ve belge.
  - /settings, /support: hesap, dil, gizlilik, destek, silme talebi.
  - /admin: gerçek üretim ve maliyet, kuyruk, API sağlık, hata/latency; /admin/models, /admin/providers, /admin/pricing, /admin/jobs, /admin/users, /admin/ledger, /admin/payments, /admin/reconciliation, /admin/audit, /admin/settings, /admin/license-review.
- Mobilde maliyet ve onay butonu görünür. Geçersiz girdi -> ücret hesaplama/başlatma yok. Fiyat değiştiyse yeni fiyatı göster ve tekrar açık onay al. Kredi yetersizse işlem yaratma. Çift tıklama, geri/yenileme, bağlantı kopması güvenli.
- Admin görünümleri rol bazlı: read-only support; finance ayrı yetki; provider secret yalnız masked metadata; kritik değişikliklerde yeniden doğrulama ve audit. Destek görevlisi müşterinin prompt/medyasına varsayılan olarak erişmez.

## 5. Veri modeli ve migration sözleşmesi
Her tablo InnoDB; kullanıcıya ait tüm satırlar owner_user_id veya tenant_id ile sınırlandırılır. Public ID rastgele UUID/ULID, iç PK BIGINT. Foreign key, indeks, unique constraint ve delete politikaları migration testinde doğrulanır. Kimlik/kredi kayıtları hard delete edilmez; KVKK saklama politikasına göre anonimleştirme.
- users(id,public_id,email_normalized UNIQUE,password_hash,role,status,verified_at,created_at); roles, permissions, role_permissions, user_roles (RBAC); sessions/revocation, email_verification_tokens ve password_reset_tokens hash + expiry + used_at.
- wallets(user_id PK,available_units,reserved_units,version,updated_at); CHECK/uygulama ile negatif yasak; ledger_transactions(id,operation_key UNIQUE,type,job_id,payment_id,created_at,actor_id,reason); ledger_entries(id,transaction_id,account_code,user_id,delta_units); sistem ve müşteri hesaplarına çift kayıt, her transaction toplamı 0. Wallet snapshot ve ledger aynı DB transaction içinde; denetim immutable. Başlangıç bakiyesi sıfır.
- providers(id,slug UNIQUE,name,adapter_key,enabled,health_state,region,terms_url,terms_checked_at,secret_ref,limits_json,created_at); provider_secrets referansları env/vault üzerinden, DB'ye düz sır yok.
- model_families(id,slug UNIQUE,label); models(id,public_id,family_id,model_version,task_kind,status,schema_version,capabilities_json,license_status,license_url,quality_review_id); unique aile+sürüm+tür.
- model_offers(id,model_id,provider_id,external_model_id,route_version,region,enabled,capabilities_json,contract_hash,terms_checked_at); unique sağlayıcı+external_model_id+route_version. Endpoint sürümü değişirse yeni offer.
- tariffs(id,offer_id,version,currency,unit_kind,unit_price_micro,minimum_units,rounding_rule,price_formula_json,effective_from,effective_to,source_url,verified_at,approval_status); geçmiş tarife immutable; efektif zaman çakışması yasak; bilinmeyen fiyatla aktif üretim yok.
- quotes(id,public_id,user_id,offer_id,tariff_id,normalized_input_hash,params_json,cost_max_usd_micro,fx_snapshot_id,sale_credit_units,expires_at,used_at); tek kullanım; onaydan sonra fiyat/tarife snapshot değişmez. Girdi dosya ID+SHA-256 dahil kanonik hash, float yok.
- jobs(id,public_id,user_id,quote_id UNIQUE,client_request_key,model_id,offer_id,tariff_id,state,state_version,request_hash,reserved_units,charged_units,provider_cost_usd_micro,created_at,updated_at,terminal_at,error_code); UNIQUE(user_id,client_request_key), INDEX(state,updated_at), INDEX(user_id,created_at).
- job_attempts(id,job_id,attempt_no,provider_id,offer_id,external_task_id nullable,provider_idempotency_key,request_sent_at,acceptance_status,attempt_state,request_hash,provider_cost,deadline_at,next_poll_at,lease_until,lease_token,created_at); UNIQUE(job_id,attempt_no), UNIQUE(provider_id,external_task_id), UNIQUE(provider_id,provider_idempotency_key); INDEX(next_poll_at,attempt_state); hassas raw body saklama sınırlı.
- job_events(id,job_id,attempt_id,old_state,new_state,event_key UNIQUE,origin,redacted_payload,created_at); provider_events(id,provider_id,external_event_id,payload_hash,verified_at,processing_state,received_at) UNIQUE(provider_id,external_event_id) veya güvenilir canonical hash; hiçbir imzasız callback ile tahsilat yok.
- queue_tasks(id,kind,entity_id,dedupe_key UNIQUE,state,run_after,lease_until,lease_token,attempts,max_attempts,last_error); INDEX(state,run_after,lease_until). DB outbox aynı transaction'da. Network çağrısı sırasında DB row lock tutulmaz.
- media_assets(id,public_id,user_id,job_id nullable,kind,storage_key UNIQUE,mime,size_bytes,sha256,width,height,duration_ms,state,retention_until,created_at); staging/private object; signed URL kısa ömür; silme idempotent.
- packages(id,version,credit_units,price_try_minor,tax_policy,status); payment_orders(id,public_id,user_id,package_id,amount_try_minor,currency,credit_units,state,provider_ref,created_at); payment_events UNIQUE(provider,event_id); refunds/chargebacks ayrı hareket; UNIQUE(provider,provider_ref) ve ödeme başına tek grant key.
- provider_usage(id,attempt_id,external_usage_id,currency,amount_minor,usage_qty,reconciled_at); daily_budgets ve budget_reservations (scope+date unique); fx_snapshots, audit_logs, config_versions, quality_reviews, model_test_cases, support_tickets, legal_consents, deletion_requests.
- Tüm finans hareketleri audit + transaction; manuel bakiye değişikliği yalnız denetlenebilir adjustment. SQL prepared statements; migration rollback veya ileri telafi stratejisi, ayrı yedek; üretimde otomatik destructive migration yok.
- Test fixture verileri açıkça test işaretli; production seed yalnız rol ve kapalı örnek katalog.

## 6. Yeni model ekleme — çekirdek koda dokunmadan
Amaç: Var olan bir provider adaptörü ile yeni model eklemek için yalnız katalog manifesti + teklif/fiyat + test fixture ve yönetici onayı yeterli. Gerçekten yeni protokol sağlayıcısı için yalnız yeni adaptör + kayıt + contract test gerekir.
- Providers/Contracts/VideoProvider.php: capabilities(offer): CapabilitySet; validate(request,offer): ValidationResult; estimate(request,tariff): CostEstimate; submit(request,attemptKey): SubmitResult; poll(externalId): ProviderStatus; cancel(externalId): CancelResult; normalizeCallback(raw,headers): EventResult; health(): HealthResult. Her method typed DTO, güvenli hata sınıfı; cancel/callback/estimate desteği yoksa UNSUPPORTED, sahte yetenek yok.
- AdapterRegistry sabit allowlist: adapter_key -> sınıf. Model manifesti PHP çalıştırmaz, dosya yüklemez, URL serbest tanımlamaz. Katalog JSON Schema ile doğrulanır; admin formu aynı şemayı kullanır. Manifest içinde version, family, task_kind, title_tr, description_tr, feature_flags, input_schema, allowed durations/ratios/resolutions, audio modes, max media size/type, required references, provider offers, exact external IDs, docs, license, price refs, timeout, retention, quality status.
- Örnek (gerçek model değil; yalnız fixture, enabled=false):
```json
{"schema_version":1,"slug":"mock-video-v1","family":"mock","version":"1","task_kind":"text_to_video","title_tr":"Test Video","enabled":false,"inputs":{"prompt":{"type":"string","required":true,"maxLength":1000},"duration":{"type":"integer","enum":[5,10]},"resolution":{"type":"string","enum":["480p","720p"]},"aspect_ratio":{"type":"string","enum":["16:9","9:16"]}},"offers":[{"provider":"mock","external_model_id":"mock-v1","route_version":1,"tariff_ref":"mock-v1-test","enabled":false}]}
```
- Dinamik form renderer whitelisted türler: string, textarea, integer, enum, boolean, media reference, array; bağımlı seçimler schema rules; unsupported alan gizlenir. Sunucu aynı kurallarla doğrular, istemci kontrolüne güvenmez. Girdi normalizasyonu: whitespace policy, canonical ordering, Unicode UTF-8, medya hash; güvenli uzunluk/enum. Sağlayıcı prompt limitini, çözünürlük, süre, ses ve oran kombinasyonlarını ayrı kontrol et.
- Provider mapping: public model slug hiçbir zaman doğrudan provider model ID değildir. Her offer'a özel request/response eşlemesi ve hata kodu tablosu. Auth, region, endpoint sürümü ve output URL politikası adaptör içinde.
- Ekleme işlemi: (1) resmî endpoint ve model tam versiyonunu doğrula (2) ticari yeniden satış, çıktı hakları, Türkiye/region, veri transferi, lisans ve içerik şartlarını kaydet (3) güncel fiyat, vergi, başarısız üretim kuralları ve limitleri versionla (4) schema + manifest ekle (5) kontrat fixture, invalid input, quote ve poll testleri (6) mock smoke (7) yetkili küçük pilot ve kalite ölçümü (8) admin preview (9) aktivasyon için çift kontrol ve audit (10) eski görevleri etkilemeden disable/rollback.
- Katalog değişiklikleri yeni jobs için; quote ve yürüyen iş sürüm snapshot'ına bağlı. Silmek yerine retired. Devre dışı provider yeni işi alamaz, mevcut işler mutabakata devam eder.
- Sağlayıcı adayları: BytePlus ModelArk Seedance, Alibaba Model Studio Wan, fal.ai, MuAPI, Replicate, Kling, PixVerse, Vidu, LTX, Runway, Google Veo, Hailuo, open-source GPU API. Liste garanti değil. Her biri ayrı adapter veya doğrulanmış aggregator offer; lisans/fiyat/live test yoksa kapalı.
- BytePlus async task create + retrieve; callback doğrulanabilir değilse yalnız poll tetikleyicisi. Alibaba bölgesel workspace host ve async task ID; dokümandaki protokol/sürüm ayrımını koru. Gerçek endpoint/model ID'yi güncel dokümandan al; tahmin etme.
- Arıza izolasyonu: provider circuit breaker (closed/open/half-open), rate cap, timeout, sağlık gözlemi, admin kill switch; bir provider arızası diğer modelleri veya bakiye sistemini durdurmaz.

## 7. Fiyat motoru ve en ekonomik sağlayıcı seçimi
- Teklif yalnız aynı model sürümü, aynı çıktı parametreleri ve yetenek, kalite kabulü, ticari hak, bölgesel erişim, aktif sağlık, kapasite ve fiyat kanıtı olan teklifler arasında karşılaştırılır. Çözünürlük eşitliği kalite eşitliği değildir. Farklı model/kaliteye geçiş açık müşteri onayı ister.
- Maliyet türleri: saniye, klip, frame/piksel, token, GPU süresi, sabit abonelik, egress, ses, upscale; her tarife için deterministik unit evaluator (izinli formüller, eval yok). Bileşik fiyat ve min/max üretim süresi. Belirsiz üst limit varsa quote üretme. Kur snapshot + zaman ve kaynak, ücret/iade politikası versionlu. Gerçek veri yoksa tahmin işaretli ve satış kapalı.
- expected_usable_cost = (ücretli denemelerin toplamı - sağlayıcı iadeleri + ilgili transfer/işlem maliyeti) / kabul edilen kullanılabilir çıktı sayısı. Pilot veri yoksa ham maliyet ve kalite bilinmiyor göster; başarı oranı uydurma. Ayrı operasyonel başarı ve kalite kabul oranı.
- Seçim: önce zorunlu filtreler; sonra beklenen maliyet, kalite, P95 latency, hata, kapasite ağırlıkları; veri yetersizse yalnız doğrulanmış ham fiyat + açık risk. Aynı model için mümkünse iki sağlayıcı. Üretim başına sabit üst sınır ve günlük/aylık platform/tenant/provider bütçe. Varsayılan birincil tercih en düşük kabul edilmiş maliyet; müşteri isterse doğrulanmış hızlı/premium.
- Müşteri fiyatı: TRY maliyet tahmini + egress + retry risk allowance + işlem masrafı + hedef brüt marj. Brüt marj g için satış = maliyet/(1-g), g<1. Vergi ve yuvarlama bağımsız; finans kararı ve kredi kur oranı KRAL'a ait, KING oranını kullanma. Kredi birimi ve paket değeri onaylanana kadar test fixture; hiçbir gerçek fiyat sabit kodlanmaz.
- quote TTL aday 5 dakika; kullanımı tek seferlik. Ücret ekranında süre, kalite, model, kredi, tahmini bekleme ve maliyet koşulları. Müşteriye onayladığı maksimumdan fazlası tahsil edilmez; maliyet aşımı platform riski/manuel inceleme; geri ödeme politikası net.
- Sağlayıcı değişikliği: ancak önceki denemenin KESİN kabul edilmediği ve ücretlenmediği veya kesin terminal/iadeli olduğu kanıtlanınca, bütçe ve müşteri onayı dahilinde. Belirsiz timeout sonrası başka sağlayıcıya otomatik çift gönderme yasak.

## 8. Asenkron görev makinesi, idempotency ve dayanıklılık
- KRAL durumları: CREATED/RESERVED/QUEUED/SUBMITTING/ACCEPTANCE_UNKNOWN/PROVIDER_QUEUED/RUNNING/RESULT_PENDING/DELIVERING/SUCCEEDED/FAILED/CANCEL_PENDING/CANCELLED/EXPIRED/REVIEW_REQUIRED. Durum geçiş tablosu tek yerde; terminal geriye dönmez, finans düzeltmesi ayrı event. Başarılı provider sonucu henüz indirme hazır değilse RESULT_PENDING.
- Başlatma tek DB transaction: authenticated user, rate/quota, quote lock + expiry/hash, wallet row lock, duplicate key kontrolü, kredi ve sağlayıcı bütçe rezervasyonu, job + ledger + outbox, quote.used_at; COMMIT. Yetersiz bakiye -> hiçbir yan etki. Aynı request key ve aynı payload -> mevcut job; farklı payload -> 409.
- Worker CLI cron: kısa bounded batch, örnek 10 iş/30 saniye (hosting preflight'a göre ayarla). Queue lease claim atomik, lease token fencing ve süre sonu recovery; overlap ve eski worker'ın yazması önlenir. DB transaction yalnız state/claim; dış HTTP ayrı. Her submit'ten önce kalıcı attempt ve idempotency key. Provider gerçek idempotency destekliyorsa aynı key ile güvenli retry; yoksa POST sonrası bağlantı belirsizse ACCEPTANCE_UNKNOWN, otomatik yeniden gönderme yok. Provider list/lookup ve mutabakat ile çöz; gerekirse insan incelemesi. Çökme pencereleri test edilir.
- cURL connect timeout örnek 5s, toplam 20s (ölçümle); TLS doğrulaması zorunlu, redirect izinli değil/allowlist. GET poll 429 Retry-After ve exponential backoff + jitter (örnek 15/30/60/120s), limit ve deadline. 401/403 yapılandırma hatası, 400 invalid no retry, 429/5xx geçici ama POST belirsiz kuralı değişmez.
- Cron mevcut hesabın izinli minimum aralığında. Worker süresi cron aralığından kısa, kilit ve lease; heartbeat alarm. Webhook gelmese dahi poll eventual consistency; browser kapanınca görev devam eder. Cron düşük sıklıkta ise UI bunu gerçekçi gösterir. Sürekli daemon yok.
- Webhook: provider-specific route, raw body size limit, resmi HMAC/signature/timestamp/replay kontrolü, secret rotation, dedupe, hızlı 2xx after durable insert. İmza yoksa callback verisi güvenilmez; yalnız authenticated provider poll için hint, mali hareket yok. Callback ile poll yarışında row version/CAS, idempotent state and ledger.
- Provider sonucu doğrulama: external ID, beklenen job/offer ve status; media transfer/verification sonrası SUCCEEDED. Kullanılabilir çıktı yoksa teslim edilmedi. Ücret politikasına göre rezerv çözümü, gerekiyorsa finans inceleme. Cancel ücretlenmediyse release; ücretlenmişse sağlayıcı kuralı ve müşteri şartı; sahte iade yok.
- UI: gerçek queued/running/completed, sağlayıcı gerçek yüzde verirse normalize et, vermezse indeterminate progress. Browser poll 5-15s, hidden tab pause, 429 backoff, terminal stop. Bir job'ın verisini başka kullanıcı göremez.
- Kuyruk bakım: stale lease, dead-letter, failed retry eligibility, outbox replay, reserved wallet/job drift, provider invoice reconcile, alert; manuel işlem RBAC + reason + audit.

## 9. Kredi, tahsilat, ödeme ve mutabakat
- İşlem rezervasyonu: available -> reserved; başarılı teslim + politika: reserved -> platform gelir/kullanım, fark -> available; doğrulanmış başarısızlıkta release (müşteri politikası), gerekiyorsa refund ayrı ledger. Ücretli sağlayıcı başarısızlığını otomatik olarak müşteriye aktarma; önceden açık şart.
- Her finans hareketi deterministic operation_key (reserve:job_id, settle:job_id, release:job_id, refund:job_id:reason/event) ve unique DB; tekrar webhook ve worker aynı hareketi ikinci kez yapamaz. Settlement ve release toplamı rezervi aşmaz, terminal finans state tutarlı. Transaction sırasında wallet/user/job lock sırası sabit; deadlock sınırlı retry, dış HTTP yok. Ledger delta toplamı 0, wallet=ledger reconciliation; mevcut hold'lar toplamı reserved.
- Harici gerçek maliyet attempt seviyesinde ayrı kaydedilir; müşteri kredisi maliyetle aynı değildir. Provider invoice ile günlük karşılaştırma, uyuşmazlık alert, bilinmeyen maliyet açık iş.
- Ödeme sağlayıcısı seçimi henüz yapılmadı; iyzico/PayTR resmi entegrasyon ve ticari sözleşme. Hosted checkout tercih; kart numarası/CVV KRAL'a gelmez. Order TRY kuruş, paket version snapshot, kullanıcı id; redirect başarı kanıtı değildir. İmzalı callback ve gerekiyorsa server-to-server doğrulama; amount/currency/order/provider ref birebir. Sandbox testleri: replay, yanlış tutar, geç callback, başarısız ödeme, timeout, iade/chargeback. Tek grant; chargeback politikası ve harcanmış kredi durumunda kilit/finans inceleme, negatif cüzdan yasak.
- Kredi paketlerinde geçerlilik ve vergi/fatura koşulları yayın öncesi hukuk/mali müşavir kontrolü. E-fatura/e-arşiv entegrasyonu gerekirse ayrı servis; tahminle mevzuat uygulama. Paket yönetimi, manuel adjustment iki yetkili onayı, audit, export.
- Günlük rapor: satış, tahsilat, refund, chargeback, kredi dağıtımı/kullanımı/rezerv, provider ham maliyet, brüt katkı, FX farkı, sapma. Test verisi ve production ayrımı.

## 10. Medya ve video teslimi
- Müşteri yüklemesi: private object storage (S3-compatible aday; sağlayıcı ve region sonradan seçilir), presigned upload veya küçük sınırlı multipart; doğrulama sonrasında DB ready. Upload session owner + expiry + max size; content-type yalnız başlıkla değil fileinfo/magic bytes, codec/ölçü güvenli harici inspection; allowlist JPEG/PNG/WebP/MP4 vb model destekliyorsa. SVG/HTML/executable/script/polyglot ve zip kabul edilmez. Dosya adı kullanıcıdan storage key olarak alınmaz. Zararlı dosya taraması gereken durumlarda harici tarama; temizlenene kadar karantina.
- Sağlayıcıya yalnız gerekli, kısa ömürlü imzalı erişim; PII ve gereksiz metadata gönderme. Uzak URL import varsayılan kapalı; gerekirse SSRF allowlist, DNS/IP private/link-local/loopback/metadata blok, redirects kontrol, max bytes/time, MIME validation. Provider URL'leri de aynı kontrollere tabi; API key başka hosta iletilmez.
- Çıktılar kısa ömürlü olabilir; başarılı task görüldüğünde kontrollü doğrudan object-to-object transfer veya bounded streaming (PHP bellek içine tüm video alınmaz). Büyük transfer/encode için harici medya servisi; host diskine kalıcı video yığma yok. Checksum/byte count ve video metadata doğrulandıktan sonra ready. Kısmi upload silinir/abort; retry yalnız medya aşamasında, tekrar AI üretimi yok.
- Download: authorization her istekte, kısa TTL signed URL veya yetkili proxy; kullanıcı URL'si public bucket değil. Range/video playback, CORS izinli origin, Content-Disposition güvenli. Poster ve thumbnail harici servis, dev mock etiketli. Saklama süreleri yönetimden; expiry öncesi bildir, erişim silme ve object cleanup idempotent. KVKK silme, yedek saklama ve finans yasal kayıtları ayrılır.
- Şablon/reaksiyon video akışı: lisanslı karakter/medya, prompt preset + segment planı, aynı karakter ve referanslar; segment başına quote + toplam üst limit; child tasks, final assemble harici, her segmentin maliyeti ve lisansı. Başarısız segmenti yalnız onay/rezerv politikasıyla yeniden üret. Gerçek kişinin görüntüsü/sesi için yetki ve sağlayıcı politika kontrolü.

## 11. Uygulama API sözleşmesi
Tüm /api/v1/* JSON, UTF-8, versionlu; status, error.code, safe message, correlation_id. HTML form için PRG ve CSRF. HTTP 400/422 validation, 401, 403/404 ownership, 409 conflict/quote expired, 429 retry-after, 503 provider unavailable. Asenkron start 202, idempotent tekrar mevcut job ID. Pagination cursor/limit max 100; filtre/sort allowlist.
- GET /api/v1/models?kind=...; GET /api/v1/models/{slug}/schema; yalnız aktif doğrulanmış katalog.
- POST /api/v1/quotes {model_id,params,media_ids}; returns quote_id, credit_units, expires_at, selected offer summary; client fiyat gönderse bile kullanılmaz.
- POST /api/v1/jobs {quote_id,client_request_id,confirm:true}; server stored params/hash, owner, kredi reserve; 202 job_id,state,status_url.
- GET /api/v1/jobs/{id}; GET /api/v1/jobs?cursor; POST /api/v1/jobs/{id}/cancel; POST /api/v1/jobs/{id}/retry-quote (yeni teklif, otomatik debit yok).
- POST /api/v1/media/uploads; POST /api/v1/media/{id}/complete; GET /api/v1/media/{id}/download; DELETE /api/v1/media/{id}; owner kontrol.
- GET /api/v1/wallet; GET /api/v1/ledger; POST /api/v1/payment-orders; GET /api/v1/payment-orders/{id}.
- POST /webhooks/video/{provider}; POST /webhooks/payment/{provider}: CSRF muaf YALNIZ bu rotalar, imza ve replay koruması. GET health public minimum; admin health ayrıntılı kimlikli; cron CLI only.
- Admin endpointleri RBAC + CSRF + audit + input validation; model publish önce contract+license+price+quality gate. OpenAPI veya markdown contract, JSON örnekleri, hata kodları ve test fixtures. İç DB, secret, provider raw hataları istemciye dönmez.

## 12. Güvenlik, gizlilik, ticari haklar
- Argon2id destekliyse password_hash; değilse bcrypt uygun work factor; password_verify/rehash. E-posta doğrulama, brute-force ve enumeration önleme, token hash + expire + once, session regeneration ve logout revoke. Cookie Secure/HttpOnly/SameSite=Lax, HTTPS üretim, ayrı cookie adı/path/domain. Admin MFA (TOTP/recovery hash), ayrı yetkiler.
- CSRF state-changing tüm browser requests, XSS htmlspecialchar ve güvenli JS JSON encode, kullanıcı HTML çalıştırma yok, CSP self + dar izinli medya origin, HSTS production HTTPS doğrulandıktan sonra, nosniff, frame-ancestors, referrer policy. SQL injection prepared statements; IDOR owner check her asset/job/payment; CORS varsayılan same origin. Rate limiting kullanıcı/IP/route; proxy header yalnız trusted proxy. Dosya ve webhook abuse limit.
- Secrets env/vault veya web root dışı 0600 eşdeğeri ACL; encryption-at-rest varsa key ayrı; rotasyon/versiyon, logs redaction. Debug dump, URL query token, prompt veya kişisel medya loglama yok. Audit actor/target/action/change diff redacted + UTC + correlation.
- Tedarik zinciri: composer audit, upstream license files, package lock/hash, SBOM/third-party notice. MIT telif bildirimi korunur; model ağırlıkları ve hosted API kullanım koşulları ayrıca. API sağlayıcı yeniden satış, çıktının ticari hakkı, watermark, veri saklama, çocuk/kişilik hakkı, içerik moderasyonu, ülke erişimi ve sözleşme kontrolü. Kanıt yoksa kapalı.
- KVKK ve gerektiğinde GDPR değerlendirmesi; açık aydınlatma, veri işleme amacı, aktarım/region, saklama, veri sahibi talebi, delete/retention, yetkili inceleme. Ödeme/fatura/tüketici cayma kuralları hukuk ve mali uzman onayıyla. Kullanım şartlarına uymayan deepfake, rızasız kimlik/mahremiyet ihlali, çocuk güvenliği ihlali ve dolandırıcılık için moderasyon/şikâyet/engelleme. Kullanıcı yetki beyanı tek başına gerekli hukuki incelemenin yerine geçmez.
- Admin operasyonda çift kontrol: fiyat, provider aktivasyon, refund, secret rotation, yüksek bütçe. Kill switch yeni üretimi durdurur, mevcut işleri reconcile eder. Acil durumda checkout kapatılabilir; müşteri geçmiş ve iade erişimi korunur.

## 13. Test stratejisi ve kabul matrisi
Tüm testler KRAL ortamında, fixture/sandbox. Ücretli pilot ayrı onay ve bütçe. Test çıktıları docs/evidence/YYYYMMDD-run-id/ altında commit, ortam, test sonuçları, screenshot/video, redacted log, maliyet, bilinen eksik. Testte gerçek sır/kişisel veri yok.
| ID | Zorunlu test | Başarı koşulu |
|---|---|---|
| T01 | clean install, migration, seed, rollback/restore | dokümandan sıfırdan kurulabilir; KING etkilenmez |
| T02 | login/logout/reset/verify/admin MFA | token replay yok, role enforcement |
| T03 | model schema/dynamic form | mevcut adapter ile yeni model yalnız manifest/offer/tarife/test ile eklenir |
| T04 | input fuzz + unsupported combo | 422; ücretli API çağrısı 0 |
| T05 | quote expiry/tariff change/FX rounding | doğru snapshot, eski teklif yanlış tahsil edilmez |
| T06 | parallel start 20x same request key | 1 job, 1 reserve, 1 logical attempt |
| T07 | paralel farklı istek, yetersiz bakiye | negatif bakiye/overcommit 0 |
| T08 | mock success + media teslim | doğru durum, 1 settle, doğru indirme |
| T09 | mock fail/free retry/cancel/expired | sözleşmeye göre release/charge; ledger tutarlı |
| T10 | submit timeout after provider accepted | acceptance unknown, ikinci ücretli submit 0 |
| T11 | worker crash before/after send, lease expiry | outbox recovery, belirsizlik güvenli, tekrar tahsilat 0 |
| T12 | duplicate/out-of-order poll/webhook | terminal ve ledger değişmez, replay reddi |
| T13 | 429/5xx/401 + circuit breaker | kontrollü backoff, güvenli hata, diğer modeller çalışır |
| T14 | malicious callback/SSRF/upload | yetkisiz ağ/medya/finans hareketi 0 |
| T15 | IDOR/CSRF/XSS/SQLi/session | başka kullanıcı verisi veya admin işlemi erişilemez |
| T16 | payment sandbox wrong amount/replay | doğru ödemeye tek kredi grant; yanlış ödeme 0 |
| T17 | chargeback/refund/reconcile | ledger dengeli; kayıt izlenebilir |
| T18 | private object expiry/transfer fail/delete | yetkisiz erişim 0, yeniden AI submit 0 |
| T19 | mobile/desktop, light/dark, 200% zoom | Tabler tutarlı; yatay taşma yok, klavye erişimi |
| T20 | gerçek provider contract + izinli pilot | exact model/version/price, çıktının test kanıtı |
| T21 | peak load mock, cron overlap, DB recovery | kararlaştırılan SLO, CPU/RAM/DB güvenli sınırlar |
| T22 | backup restore + deploy rollback | veri ve finans mutabakatı doğru |
| T23 | license/SBOM/dependency audit | onaysız lisans/critical-high güvenlik açığı yok |
| T24 | production preflight + smoke | secrets/public path, HTTPS, cron, webhook, health doğrulandı |
- Unit: pure pricing integer math, FX, validation, transition, routing, ledger invariants, adapter mapping. Integration: gerçek test MariaDB, migration, transaction, locking, queue concurrency. Contract: gerçek dokümana göre fixture ve mock HTTP server, provider error/happy path; canlı yetkilendirilene kadar "mock passed" dışında iddia yok.
- E2E: Playwright bağımsız KRAL browser context; ekranlar, mobile, dark mode, ödeme sandbox, refresh/back, tab close, slow network, çift tıklama, erişim yetkisi. Tabler class regression ve accessibility. PHP lint tüm dosyalar, PHPStan baseline olmadan hedef seviye 8 (mevcut kod yok), PHPUnit, composer audit. İlk aşama domain/finans/durum makinesi branch coverage hedef >=90%, tüm kritik senaryolar zorunlu.
- Kalite pilotu: aynı prompt, aynı input, süre/oran/çözünürlük, tam model sürümü; 5-10 örnek/model ilk eleme, finalistlerde daha fazla; fizik, yüz/el, hareket, prompt uyumu, karakter, ses, kabul oranı, latency, toplam USD, yeniden üretim. Sonuçlar gerçek kanıta bağlı, küçük örneklem sınırlaması yazılır. Onaylı harcama üst sınırı yoksa sadece plan. En ucuz kabul edilen alternatif için fiyat/kalite veri seti.
- Performans hedefleri aday: panel P95 < 800 ms server response (harici AI hariç), async submit P95 < 1 s yerel kabul, gerçek job durum poll P95 < 500 ms, kritik sayfalarda LCP <2.5 s kontrollü test, %0 çift tahsilat; 10/25/50 eşzamanlı mock kullanıcıyla basamaklı test. Hostinger ölçülen gerçek quota'nın altında (ör. peak %70 hedef, gerçek sınırı doğrula). Test prod müşterilere yük bindirmez. Kapasiteyi ölçmeden garanti etme.

## 14. Operasyon, performans, izleme
- Pagination/index, sınırlı SELECT, eager fetch, immutable model katalog cache (version invalidation), statik sıkıştırılmış Tabler assets, lazy video posters, local JS/CSS, cache-control fingerprint, private sayfalara no-store. PHP session lock erken kapatılır; dış API request boyunca session lock yok. JSON body size max ve request timeout. Harici medya redirect signed; depolama/egress bütçe alarmı.
- Structured logs redacted: request/job/attempt/provider/tariff/state/latency/cost/error; günlük rotation ve boyut/retention. Metrikler: job state counts, queue age, stuck jobs, cron heartbeat, provider success/fail/429/p95, unknown acceptance, cost vs estimate, ledger mismatch, media failures, webhook signatures, payment mismatch, disk/db/CPU/RAM. Gerçek yüzde ve veri, demo yok.
- Alarm seviyeleri: P0 ledger drift/double charge, secret leak, cross-tenant access, bütçe aşımı -> yeni üretim/ödeme gerektiği kadar durdur, preserve evidence, reconcile; P1 queue stale, provider outage, media delivery fail -> provider isolation, durum bildir; P2 UI issue -> normal fix. Runbook owner/steps/verification/rollback. E-posta alarmı yalnız configured + tested; hassas bilgi mail yok.
- Günlük DB backup + object metadata/manifest, ayrı şifreli erişim kontrollü yedek; restore denemesi ayrı KRAL test DB. RPO 24h/RTO 4h aday hedef; finans ve üretim için daha sık backup gereksinimi risk değerlendirmesi. Hosting backup'a tek başına güvenme. Backup üretim docroot dışında; retention ve test log.
- Deployment: local -> staging -> production; bağımsız host/domain, secrets, migrate --dry-run veya test, maintenance window, backup, deploy versioned artifacts, OPcache reset güvenli yöntem, smoke, rollback previous release; DB geriye uyumlu migrations. Cron version/paths, webhook external HTTPS; rollback'te finans ledger silme/geri alma yok.
- Ölçek büyüdükçe yalnız ölçümle: DB queue kapasitesi yetersizse managed queue/worker, object storage/CDN, ayrı servis; PHP app kontratları sabit. GPU yalnız ekonomik eşik ve iş hacmi kanıtlanırsa remote serverless. Hiçbir ağır hesaplama Hostinger'a taşınmaz.

## 15. Geliştirme sıralaması ve %5 kabul kapıları
Her kapı 5 puan; önceki kapı kanıtı yoksa ilerleme kazanılmış sayılmaz. Aşamalar bağımsız test edilebilir. M0 ön hazırlık, indirme tek başına tamamlanmış kapı sayılmaz.
| Kapı | İş | Kanıt |
|---|---|---|
| 01 %5 | KRAL izolasyonu, roadmap, upstream Tabler, manifest, Git/port preflight | path, hash, license, no KING writes |
| 02 %10 | PHP/Composer/Hostinger preflight, config, docroot, routing | check-env, deny probes |
| 03 %15 | Tabler layout, theme, bileşenler, error/empty states | desktop/mobile screenshots |
| 04 %20 | DB migrations, auth, RBAC, session, CSRF | T01/T02/T15 |
| 05 %25 | Model manifest/schema, catalog/admin preview | T03/T04 |
| 06 %30 | Provider contracts + MockAdapter + registry | contract tests |
| 07 %35 | Tarife/FX/quote/routing ve bütçe | T05 + unit |
| 08 %40 | Wallet/ledger/reserve/settle/release | T06/T07/T09 |
| 09 %45 | Queue, outbox, state machine, leases | T10/T11 |
| 10 %50 | Poll, webhook, reconciliation | T12/T13 |
| 11 %55 | Private upload/media delivery/retention | T14/T18 |
| 12 %60 | Studio + history + library + error states | T08/T19 E2E |
| 13 %65 | BytePlus adapter/contract ve model manifest | fixtures + resmi kaynak |
| 14 %70 | Alibaba + bir aggregator adapter, routing | contract + exact offers |
| 15 %75 | Admin fiyat/provider/kill switch/audit | RBAC + immutable price |
| 16 %80 | Paket/ödeme sandbox/fatura altyapısı | T16/T17 |
| 17 %85 | İlave video yetenekleri/şablonlar (onaylı olanlar) | schema + category tests |
| 18 %90 | Yetkili pilot kalite/maliyet, yük testi | T20/T21 |
| 19 %95 | Güvenlik/lisans/backup/restore/staging | T22/T23/T24 |
| 20 %100 | Son acceptance, kullanıcı onayı, prod smoke/rollback hazır | imzalı kabul raporu, açık kritik/yüksek 0 |
- Her kapıda git diff, lint, relevant tests, evidence, docs update, rollback yolu. Başarı yüzdesi yalnız kanıtlı kapılardan. Sürüm kontrolü: mevcut değişiklikleri koru, küçük commit, secret scan; public push yok.
- Yayın engelleri: herhangi bir bilinen kritik/yüksek güvenlik veya finans hatası, çift submit/tahsilat, yanlış yetki, eksik lisans, doğrulanmamış ücretli model, gerçek host limitleri belirsiz, yedek restore başarısız, cron çalışmıyor, imzalı ödeme doğrulanmadı, storage private değil. Hiçbir "sonra düzeltiriz" ile atlanamaz.
- Son kabul raporu: PASS/FAIL/BLOCKED/NOT RUN; test ID, komut, ortam, zaman, commit, kanıt dosyası, hata, maliyet. Eksik özellik disabled. Kodun varlığı başarı değildir.

## 16. İlk kaynaklar ve açık kararlar
Kaynak kontrol tarihi: 09.12.2026. Sürüm/fiyat/endpoint değişebilir; entegrasyon tarihinde tekrar doğrula.
- Tabler GitHub: https://github.com/tabler/tabler
- Tabler releases: https://github.com/tabler/tabler/releases
- Tabler docs: https://docs.tabler.io/ | demo: https://preview.tabler.io/
- Core paket/lisans/eklenti uyarıları: https://www.npmjs.com/package/@tabler/core
- BytePlus video task: https://docs.byteplus.com/en/docs/modelark/create-video-generation-task-api
- BytePlus list/tasks/çıktı geçerliliği: https://docs.byteplus.com/en/docs/modelark/list-video-generation-tasks-api
- Alibaba video-to-video async: https://www.alibabacloud.com/help/en/model-studio/wan-video-to-video-api-reference
- Hostinger: gerçek hPanel kota ve CLI/cron preflight; resmi help center https://www.hostinger.com/support/
- PHP: https://www.php.net/docs.php | Composer: https://getcomposer.org/doc/
- OWASP ASVS: https://owasp.org/www-project-application-security-verification-standard/
- Karar bekleyenler: domain, marka renkleri, kredi birimi ve paket, fiyat marjı, ödeme şirketi, object storage ve region, provider hesapları/anahtarları, canlı test bütçesi, retention, gizlilik ve vergi politikası. Bunlar için güvenli varsayılan (kapalı/mock) ile geliştirme yapılabilir; canlı satışa geçmeden teyit zorunlu.
- Bu belge mevcut kod veya canlı kurulum kanıtı değildir. İlk işlem yalnız yol haritası ve Tabler kaynaklarının temini. Ardından 01 kapısının tüm kontrolü tamamlanır. KRAL dışındaki hiçbir projeye müdahale edilmez.


---

## 17. GERÇEKLEŞEN UYGULAMA KAYDI — 10.12.2026

Bu bölüm kanonik yol haritasını değiştirmez; gerçek uygulama ve doğrulama kayıtlarını ekler.

### Tamamlananlar
- KRAL kökü bağımsız Git deposu olarak başlatıldı (main). KRAL için ayrı MinGit 2.56.1.2 aracı indirildi; SHA-256 doğrulandı. Global Git kimliği bulunmadığından commit yapılmadı; ilk dosya seti yerel index'e stage edildi. Remote/push yok.
- Tabler Core 1.8.2 yerel CSS/JS uygulama yoluna kopyalandı. Kullanılmayan görsel paketi runtime'dan çıkarıldı. MIT lisansı ve kaynak commit kaydı korunuyor. Ham Tabler kaynak checkout'ı yerel üçüncü taraf klasöründe kalır ancak root Git deposunda ignore edilir; uygulama deposuna yalnız gerekli runtime varlıkları ve lisans kanıtı alınır.
- Composer 2.11.4 yerel PHAR; resmi installer SHA-384 doğrulandı. composer.json/lock, optimize PSR-4 autoload. Runtime composer paket bağımlılığı henüz yok.
- PHP front controller, router, güvenlik başlıkları, Tabler layout, ana sayfa, stüdyo placeholder, JSON manifest kataloğu, roadmap ve 404.
- ModelCatalog manifestleri dinamik yükler. mock-video-v1 fixture kapalıdır.
- Provider contract interface ve ayrı PSR-4 DTO sınıfları; allowlist AdapterRegistry; yalnız test modunda çalışan MockVideoProvider. Mock provider üretimde kapalı, fiyatı bilinmiyor, gerçek çıktı URL'si üretmez.
- Tam sayı tabanlı maliyet motoru: USD micro -> TRY kuruş, brüt marj formülü, input/overflow koruması.
- MariaDB core migration 001, DB bağlantı koruması (DB_NAME=kral ve DB_USER=kral_app), boş DB kontrolü, migration checksum ve varsayılan kapalı explicit opt-in. Migration SQL henüz çalıştırılmadı.
- Masaüstü ve gerçek 390x844 mobil viewport Playwright/Edge ekran görüntüsü alındı; docs/evidence içine kaydedildi.

### Test kanıtları
- Composer strict validate: PASS.
- PHP lint: 30 dosya, yerel PHP 8.5.10: PASS.
- Manifest smoke: PASS.
- Integer cost calculator test: PASS.
- Provider contract / test-only mock / idempotency: PASS.
- DB identity ve kral_app guard: PASS (gerçek DB bağlantısı yapılmadan).
- Migration CLI opt-in yokken exit code 2: PASS.
- Playwright Edge: 1440x1000 desktop ve 390x844 mobile HTTP 200; innerWidth viewport ile aynı; document/body scrollWidth viewport ile aynı; yatay taşma yok; Tabler CSS yüklenmiş; pageerror yok.
- HTTP smoke: /, /studio, /models, /roadmap ve yerel CSS/JS 200; bilinmeyen route, .env, composer.json, vendor/autoload.php ve yol dışına erişim 404; CSP, X-Frame-Options, nosniff, Referrer-Policy mevcut.
- Ayrıntı: docs/evidence/20261210-m1-foundation.md ve aynı dizindeki ekran görüntüleri.

### Engeller / yayın öncesi zorunlu işler
1. Hostinger gerçek hesabı preflight edilmedi. PHP CLI/cron, kota, docroot, DB yetkileri, webhook erişimi bilinmiyor.
2. Yerel PHP 8.5.10; hedef PHP 8.3 üzerinde gerçek test yapılmadı.
3. Yerel MariaDB servisine bağlanılmadı; KRAL'a ait ayrı DB ve kral_app kimlik bilgileri yok. KING/başka projelerin DB'sine dokunulmadı.
4. Git root başlatıldı ve dosyalar stage edildi; kullanıcı Git author identity tanımlamadığı için commit yok.
5. Gerçek BytePlus/Alibaba/aggregator adaptörleri, canlı model fiyat/kalite doğrulaması, ödeme, job kuyruğu, kredi ledger'ı, medya depolama ve müşteri auth henüz tamamlanmadı.
6. Yalnız landing page görsel testi var; diğer ekranlar, erişilebilirlik, güvenlik ve yük testleri eksik.

### Resmî ilerleme hesabı
- Gate 01 (%5): PASS.
- Gate 02 (%10): BLOCKED — yerel PHP/Composer kontrolü yapıldı; gerçek Hostinger/hosting ön kontrolü yok.
- Gate 03 (%15): UI temeli ve masaüstü/mobil landing page görüntüleri mevcut; tam bileşen ve bütün sayfaların görsel/erişilebilirlik kabulü tamamlanmadığından PASS sayılmaz.
- Sıralı kabul kuralına göre resmî tamamlanmış ilerleme şu an %5'tir. Sonraki kapılar kanıtla kapanmadan yüzde artırılmaz.


### Uygulama güncellemesi — 10.12.2026 (provider ve domain temeli)
- Model manifest kataloğu üç pasif kayıtla test edildi: mock, Seedance 2.5 aday, Wan 3.0 aday. Hiçbiri etkin değil.
- VideoProvider sözleşmesi, ayrı PSR-4 DTO'lar, allowlist AdapterRegistry ve environment factory.
- BytePlus ModelArk Seedance ve Alibaba Model Studio Wan için HTTP adaptörleri yazıldı. Bearer auth, sabit HTTPS host allowlist, zaman aşımı, redirect kapalı, TLS doğrulaması, response boyut sınırı, task submit/poll normalizasyonu.
- BytePlus ve Wan submit/poll testleri yalnız fake transport kullanır; gerçek API isteği yapılmadı. Belirsiz POST sonucu ACCEPTANCE_UNKNOWN olarak korunur, otomatik yeniden gönderim yapılmaz.
- Provider callback imzası doğrulanmadığı için callback'ler güvenilmez kabul edilir. Cancel desteği kapalıdır.
- Provider video çıktı URL'si offer bazlı allowed_result_hosts ile doğrulanmadan kullanılmaz. Media input URL'si allowed_media_hosts ile doğrulanır. Gerçek medya kopyalama/teslim servisi henüz yazılmadı.
- Fiyat hesaplayıcı, wallet domain modeli, çift kayıt defteri invariantı ve job state machine birim testleri eklendi.
- Composer test seti: syntax, manifest, cost, wallet, job-state, provider, provider-adapters, db-guard — tamamı PASS (yerel PHP 8.5.10).
- Browser smoke: home/studio/models/roadmap desktop; home/studio/models 390x844 mobile; bilinmeyen route 404. Yatay taşma ve pageerror yok. Ekran görüntüleri docs/evidence içinde.
- Resmî provider API dokümanları: BytePlus ModelArk create/retrieve task ve Alibaba Wan 3.0 API referansları docs/model-integration/byteplus-wan.md içinde kayıtlı.
- Gerçek API credential, model fiyatı, ticari lisans, kalite, region, rate-limit ve video output host allowlist doğrulanmadan provider offers pasif kalacaktır.


### Uygulama güncellemesi — 10.12.2026 (güvenlik, migration ve üyelik çekirdeği)
- Güvenlik denetiminde production session cookie Secure varsayılanı eksik bulundu ve düzeltildi. APP_ENV=local dışında Secure zorunlu; SESSION_SECURE=false üretimde bunu gevşetemez. Strict session mode, yalnız cookie, trans-SID kapalı, HttpOnly ve SameSite=Lax.
- Production APP_KEY en az 32 karakter olmadan bootstrap başlamaz; production display_errors kapalı, log_errors açık.
- İzole production-mode HTTP deneyi 127.0.0.1:8003: Set-Cookie Secure; HttpOnly; SameSite=Lax doğrulandı. Geçici sunucu kapatıldı.
- 002_rbac_fx_payments_media.sql: RBAC, user_roles, user_sessions, fx_snapshots, packages, payment_orders, payment_events, provider_events, media_assets ve audit_logs tabloları; quote FX ve ledger-payment FK.
- Migration runner artık sıralı SQL migration dosyalarını checksum ile keşfeder; her migration öncesi boş/önceden kayıtlı KRAL şeması şartını denetler. Varsayılan kapalı migration opt-in korunur.
- Üyelik domain temeli: normalize email, password hash/policy, duplicate guard, pending kullanıcı girişi engeli, PDO repository ve müşteri rolünü atomik atama.
- SessionAuthenticator: aktif kullanıcıda session ID rotation, CSRF rotation, logout. CSRF token issue/validate/rotate.
- Auth, CSRF, session fixation, PDO repository (SQLite fixture), migration schema/FK ve production APP_KEY testleri eklendi.
- SQLite testi MariaDB testi değildir. Gerçek KRAL DB bağlantısı ve MariaDB 10.5 migration çalıştırması yapılmadı. Email verification maili, kayıt/login HTTP ekranları, kalıcı session revocation, gerçek ödeme ve production kullanıcı akışı henüz yok.
- Resmî ilerleme yüzdesi sıralı kabul kapılarına bağlıdır: Gate 02 Hostinger preflight BLOCKED, Gate 03 tüm UI/accessibility kabulü eksik; resmî tamamlanmış oran %5 olarak kalır.


### Uygulama güncellemesi — 10.12.2026 (üyelik ve regresyon testleri)
- AuthService: e-posta normalize etme, duplicate kontrol, parola uzunluk politikası, password_hash/verify, pending kullanıcıyı login'den engelleme, active kullanıcı doğrulama.
- PdoUserRepository: prepared statement; kullanıcı oluşturma + customer RBAC rolü atamasını aynı transaction içinde yapma; parola hash yenileme.
- SessionAuthenticator: sadece active hesap login, session_regenerate_id(true), CSRF rotation, logout.
- CsrfToken: token üretme, hash_equals doğrulama, yanlış token reddi, rotate.
- Bu katmanlar henüz HTTP kayıt/giriş sayfalarına bağlanmadı. Email verification token/mail teslimi, kalıcı user_sessions revocation ve route authorization middleware henüz yok.
- PDO repository SQLite in-memory fixture testi PASS; gerçek MariaDB değildir.
- Tam test seti PASS: syntax (57 PHP), manifest, cost, wallet, job-state, auth, CSRF, session, PDO users, provider contract, provider adapters, DB guard, APP_KEY guard, migration schema/FK inventory.
- Desktop/mobile Playwright regresyonu önceki sayfa setinde PASS; production cookie testi Secure/HttpOnly/SameSite=Lax doğruladı.
- Dört bağımsız denetim hattı (security, schema, providers, finance/state) ana koordinatör tarafından yürütüldü. Bağımsız alt ajan oluşturma aracı mevcut olmadığından gerçek alt ajan çalıştırıldığı iddia edilmez.


### Uygulama güncellemesi — 10.12.2026 (kayıt/giriş/doğrulama ve RBAC arayüzü)
- Tabler kayıt, giriş, e-posta doğrulama, doğrulama başarılı, hesap, 403 ve yönetim placeholder ekranları.
- GET /register, /login, /verify; POST /register, /login, /verify, /logout; korumalı GET /account ve role göre korumalı GET /admin.
- Kayıt: normalize e-posta, parola hash, uzunluk politikası; yeni kullanıcı pending.
- E-posta doğrulama: 256-bit random token, DB'de yalnız SHA-256 hash, 24 saat geçerlilik, önceki tokenları iptal etme, tek kullanımlık tüketim ve kullanıcıyı aynı DB transaction içinde active yapma. GET token tüketmez; link önizleme botlarının hesabı yanlışlıkla etkinleştirmesi engellendi.
- Oturum: login'de session ID rotation, yalnız active kullanıcı, DB'de hashlenmiş user_sessions kaydı, 12 saat süre, logout'ta kalıcı revoke.
- RBAC: user_roles + role_permissions + permissions üzerinden aktif kullanıcı kontrolü. /admin providers.manage izni ister.
- Giriş deneme limiti: auth_rate_limits tablosunda 15 dakikada 5 hatalı denemeden sonra 15 dakika blok; başarılı girişte temizleme.
- Migration 003 auth_rate_limits tablosu.
- Yerel ortamda dış e-posta gönderimi yapılmaz; doğrulama URL'si yalnız local başarı sayfasında gösterilir. Production PHP mail() kullanımı MAIL_FROM gerektirir; gerçek SMTP/Hostinger teslimatı henüz doğrulanmadı.
- Testler: PHP lint 80 dosya; AuthService; CSRF; session fixation/logout; PDO user repo SQLite; doğrulama tokenı ve session repository SQLite; rate limit SQLite; RBAC SQLite; APP_KEY; migration schema/FK; BytePlus/Wan adapter. Tamamı PASS.
- Playwright/Edge: 1440x1000 desktop ve 390x844 mobile üzerinde ana sayfa, stüdyo, model kataloğu, yol haritası, kayıt, giriş ve token onay ekranı. HTTP 200, yatay taşma yok, JS pageerror yok, Tabler CSS ve CSRF alanları doğrulandı; bilinmeyen route 404. Ekran görüntüleri docs/evidence altında.
- Kritik engel: KRAL .env yok; DB_NAME/DB_USER/DB_PASSWORD ve MAIL_FROM yok. Windows MariaDB servisi çalışıyor, ancak hangi projeye ait olduğu/erişim yetkisi doğrulanmadı. Başka projelerin veritabanına dokunmamak için bağlantı denenmedi ve migration çalıştırılmadı. Gerçek MariaDB 10.5 migration/restore ve canlı üyelik akışı henüz yok.
- Hostinger preflight, SMTP, password reset, MFA, resend verification, hesap silme, oturum yönetim ekranı ve eşzamanlı MariaDB rate-limit testi açık.
- Bağımsız alt ajan aracı bulunmadığından dört gerçek ajan oluşturulduğu iddia edilmez; uzmanlık denetim hatları ana koordinatörce yürütülmüştür.
- Resmî ilerleme %5 olarak kalır; Gate 02 gerçek Hostinger/DB preflight olmadan kapanmaz.


### KALX-4 devam kaydı — 10.12.2026 (migration güvenliği ve ajan erişimi)
- Dört ayrı ajan Perfect Prompt ve dosya sahipliği matrisi hazırlandı: docs/agents/01-database-migrations.md, 02-auth-security.md, 03-billing-generation.md, 04-ui-quality-release.md. Ana koordinasyon dosyası: docs/agents/KALX-4-ORCHESTRATION.md.
- OpenAI'nin 16.10.2026 ChatGPT release notes kaydı GPT-6 Pro chat sekmesinde farklı işleri paralel yürüten çoklu ajanların bulunduğunu doğruluyor. Bu nedenle Pro aboneliğinde böyle bir özellik olmadığı iddiası yanlıştır.
- Buna rağmen mevcut oturuma sunulan araç listesinde spawn_agent/list_agents/wait_agent veya eşdeğer ajan başlatma eylemi bulunamadı. Bu turda gerçek ajan çalıştırıldığı iddia edilmiyor. Bu, Pro özelliğinin hesaptaki yokluğu değil; bu oturumun yürütme arayüzünde ajan kontrolünün görünmemesidir.
- SQL migration parser eklendi. Tek/çift tırnak, backtick, SQL yorumları, quoted semicolon ve escape karakterlerini hesaba katar.
- Migration runner MariaDB advisory lock, applying/applied/failed durumu, immutable checksum, failed/incomplete migration auto-retry yasağı, ledger şema kontrolü ve boş olmayan ledger'sız DB'de no-DDL preflight ile güçlendirildi.
- Testler: 83 PHP lint PASS; Composer strict validate PASS; optimized autoload 46 classes; SQL parser unit PASS; migration parser 001=17, 002=17, 003=1 SQL statement PASS; migration schema/FK inventory PASS; DB identity guard PASS; APP_KEY guard PASS; SQLite verification/session PASS; SQLite RBAC PASS; migration default opt-in exit 2 PASS.
- Bu turda MariaDB bağlantısı ve DDL çalıştırılmadı. KRAL .env ve ayrılmış DB kullanıcı bilgileri yok. Hostinger preflight hâlâ bekliyor.


### KALX-4 devam kaydı — regresyon kapanışı
- Tam Composer test paketi: 18 script PASS; 83 PHP dosyası lint PASS; optimized autoload 46 sınıf.
- Playwright/Edge regresyonu: desktop 1440x1000 home/studio/models/roadmap/register/login/verify; mobile 390x844 home/studio/models/register/login/verify. Beklenen tüm sayfalar 200, bilinmeyen route 404, yatay taşma yok, JS pageerror yok, Tabler CSS ve form CSRF alanları mevcut.
- Git index 136 dosya; hassas/ignore taraması ve diff --check PASS. Commit/push yapılmadı.
- Composer audit: kilitli paket bulunmadığı için tarama atlandı.
- Gerçek MariaDB bağlantısı ve migration çalıştırması yapılmadı.
- Kanıt: docs/evidence/20261210-kalx4-migration-hardening.md ve docs/evidence/kral-*-desktop/mobile.png.


### KALX-4 devam kaydı — 10.12.2026 (kuyruk ve mock üretim akışı)
- QueueTask/QueueTaskRepository sözleşmeleri eklendi.
- PdoQueueTaskRepository: idempotent enqueue, zamanı gelmemiş işi claim etmeme, lease token ile koşullu claim, yalnız lease sahibi complete/fail, bounded exponential backoff, max attempt sonrası dead-letter, expired lease recovery.
- QueueWorker: kayıtlı handler dispatch, bounded batch ve lease süresi, hata mesajı sızdırmadan safe error code.
- Mock generation E2E fixture: test-mode provider, job state machine, test kredi rezervasyon/serbest bırakma. Mock provider gerçek video URL'si üretmediği için provider başarı yanıtı tek başına müşteri işi başarısı sayılmadı; teslim edilebilir medya yoksa REVIEW_REQUIRED. Mock production modunda kapalı.
- Agent 01 promptuna SQL parser, Agent 03 promptuna queue/worker dosya sahipliği eklendi.
- Test: PHP lint 90 dosya PASS; SQLite queue integration PASS (future task, dedupe, lease claim, wrong token, retry/backoff, dead-letter, lease recovery, handler); mock generation fixture PASS; wallet/ledger PASS; job state PASS; provider contract ve BytePlus/Wan adapter PASS; migration parser/schema PASS; Composer strict validate ve optimized autoload 51 class PASS.
- Bu testler SQLite fixture'dır, MariaDB 10.5 concurrency kanıtı değildir. Gerçek DB bağlantısı ve migration DDL yok.
- Worker için production CLI/service loop henüz yok. Queue job creation, wallet reservation, provider submit ve media delivery tek transaction/outbox akışına bağlanmadı. Gerçek video üretimi yapılmadı.
- Kanıt: docs/evidence/20261210-kalx4-queue-worker.md.


### KALX-4 devam kaydı — son regresyon kapanışı
- Tam test paketi 21 Composer script PASS; PHP lint 90 dosya; optimized autoload 51 class.
- Queue-worker SQLite integration ve mock generation fixture PASS.
- Migration default opt-in exit 2 doğrulandı; DB bağlantısı yapılmadı.
- Playwright/Edge desktop 1440x1000 ve mobile 390x844: home/studio/models/roadmap/register/login/verify; beklenen HTTP 200, unknown route 404, yatay taşma yok, JS pageerror yok, Tabler CSS ve CSRF form alanları mevcut.
- Git index 144 dosya; sensitive/ignored file scan ve git diff --cached --check PASS. Commit/push yok.
- Gerçek MariaDB migration, queue concurrency, provider call ve video üretimi yapılmadı.
- Dört gerçek alt ajan çalıştırma bu oturumda doğrulanabilir şekilde başlatılamadı. OpenAI'nin resmi ChatGPT release notes çoklu ajan özelliğini GPT-6 Pro chat tab için doğruluyor; bu oturumdaki araç yüzeyinde başlatma/izleme aracı görünmedi. Ajan promptları ve sahiplik matrisi hazır, fakat gerçek ajan çalıştırma kabul kriteri açık kalır.


### KALX-4 / DURX uygulama kaydı — 10.12.2026 (GitHub CI, medya depolama ve transactional outbox)
- Kullanıcının talimatı doğrultusunda bu geliştirme grubunun tüm uygulama işleri için önce PP yazıldı; PP'ler docs/problem-prompts altında tutuldu. Yeni PP'ler: PP-M0-001..003, PP-M1-001..005, PP-M2-001, PP-M3-001..003, PP-M4-001, PP-M5-M6-001, PP-CI-007. PP kataloğu güncellendi.
- GitHub Actions run #108: SUCCESS. PHP 8.3, Composer validate/install, PHP lint 71 dosya, 15 smoke test, migration default guard PASS. Composer lock uyarısı ve Node20 deprecated uyarısı yok.
- Private media storage eklendi: PrivateStorage/StoredMedia contract, LocalPrivateStorage, config/storage.php. Private root, random storage key, fileinfo MIME allowlist, size cap, SHA-256, bounded temp copy, post-copy checksum/byte-count recheck, atomic rename, read/delete, traversal rejection. Gerçek test fixture geçerli PNG olarak düzeltildi.
- GitHub Actions run #110: SUCCESS; private media test ve tüm mevcut testler PASS.
- Transactional outbox PP-M1-003 ile tanımlandı. Migration 004_transactional_outbox.sql, OutboxMessage/OutboxRepository, PdoOutboxRepository, OutboxRelay eklendi.
- PDO native prepare uyumluluğu için queue/outbox SQL'lerinde tekrar kullanılan named placeholder'lar ayrıldı; SQLite INSERT için kullanılmayan bind parametresi yalnız SQLite dalında gönderiliyor. Gerçek MariaDB native prepare testi henüz yok.
- SQLite outbox relay integration testi: append aynı transaction içinde kullanılabilir, event dedupe, relay, queue dedupe, delivered state, retry. Migration parser/schema testleri 4 migration ve outbox_messages tablosunu kapsayacak şekilde güncellendi.
- bin/relay-outbox.php eklendi: CLI-only, KRAL_RUN_OUTBOX_RELAY=true olmadan DB bağlantısı kurmadan exit 2; batch 1-100 ve lease 15-3600 sınırı; yalnız outbox->queue relay, provider HTTP çağrısı yok.
- Composer relay:outbox script ve GitHub Actions default guard testi eklendi.
- GitHub Actions run #124: SUCCESS. PHP lint 77 dosya, 16 smoke test keşfedildi ve tamamı PASS; migration CLI opt-in guard PASS; outbox relay CLI opt-in guard PASS; composer.lock uyarısı yok; Node20 uyarısı yok.
- Kanonik yol_harikasi.md (399 satır) GitHub root'a aktarıldı.
- Açık: gerçek MariaDB 10.5 migration/native prepared/concurrency testi; Hostinger gerçek preflight/cron; SMTP; queue worker handler/provider submit entegrasyonu; job+wallet+ledger+outbox tek transaction use case; media owner DB binding, HTTP upload/download/signed URL/retention/malware; Tabler asset ve kalan yerel kaynakların tam paritesi; payment sandbox; live model terms/pricing/quality.
- Gerçek ücretli API, ödeme, canlı video veya MariaDB DDL çalıştırılmadı. Provider offers kapalı.
- Ajan: dört ayrı görev promptu ve sahiplik matrisi var; bu oturumun tool surface'inde gerçek subagent spawn/monitor kontrolü görünmediğinden gerçek dört ajan çalıştırıldığı iddia edilmez.


### KALX-4 / DURX uygulama kaydı — 10.12.2026 (Tabler varlık kurulum otomasyonu ve UI kaynak senkronizasyonu)
- PP-M0-004 yazıldı: Tabler Core 1.8.2 runtime assetlerinin sabit sürüm ve hash doğrulamasıyla temiz kurulumda hazırlanması.
- bin/install-tabler-assets.php eklendi. Yalnız resmi npm @tabler/core 1.8.2 arşivini HTTPS üzerinden, redirect kapalı ve 8 MiB sınırıyla indirir; arşiv SHA-256 B2F8735F8362EAF290E579342CA498DE7896DCA2A8862E9A03F9AA232A5CD201 kontrol edilir. Yalnız CSS ve JS çıkarılır; CSS/JS SHA-256 değerleri doğrulanır; MIT lisans bildirimi kopyalanır; dist/libs eklentileri alınmaz.
- Composer assets:tabler komutu ve GitHub Actions asset kurulum adımı eklendi.
- GitHub Actions run #168 SUCCESS: Composer validate/install, pinned Tabler asset download/extract/hash, PHP lint, 22 smoke test, migration CLI guard ve outbox relay CLI guard PASS.
- Authenticator, admin/account/auth/error/home/layout/models/roadmap/studio view dosyaları, CSRF/session testleri, PDO user/verification/rate-limit/RBAC testleri, Tabler MIT notices ve kaynak doğrulama belgeleri GitHub'a aktarıldı.
- GitHub main, MATRIX temiz checkout için Tabler CSS/JS dosyalarını doğrudan repoda tutmaz; kurulum scripti bu dosyaları deterministik olarak üretir. MATRIX ve Hostinger'da kurulum davranışı ayrıca doğrulanmalı.
- Binary ekran görüntüleri ve npm tarball, GitHub UTF-8 contents API üzerinden yüklenmedi. Tam parity henüz sağlanmadı.


### KALX-4 / DURX uygulama kaydı — 10.12.2026 (MATRIX → GitHub metin kaynak paritesi)
- Yerel Git envanteri 139 izlenen dosya; GitHub main 164 dosya. Fark yalnız sayısal sayımla değil yol bazında karşılaştırıldı.
- GitHub'a aktarılan yerel eksik metin dosyaları: CsrfToken/SessionAuthenticator; admin/account/login/register/registered/verified/verify, 403/404/503, home/layout/models/roadmap/studio view'ları; rate-limit, authorization, user repository, verification/session, CSRF/session security testleri; Tabler MIT lisans bildirimleri ve upstream doğrulama JSON/MD; M0/M1/hosting evidence belgeleri; KRAL CSS/JS.
- Tabler CSS/JS büyük metin dosyaları GitHub contents API'ye yüklenmedi. PP-M0-004 installer resmi @tabler/core 1.8.2 arşivinden tam hash doğrulamalı olarak kurulum sırasında üretir. MATRIX üzerinde installer çalıştırıldı ve mevcut CSS/JS SHA-256 değerleri beklenen değerlerle eşleşti; installer "already verified" no-op verdi.
- GitHub Actions run #168 SUCCESS: 22 smoke tests; PHP lint; Composer; Tabler installer; migration ve outbox CLI opt-in guard.
- GitHub'a aktarılmayan binary kanıtlar: 15 PNG ekran görüntüsü ve 4.7 MB npm tarball. Bağlı GitHub aracı yalnız UTF-8 text contents yazabildiğinden binary upload aracı bu oturumda mevcut değil. Tabler runtime assets bu yüzden tarball değil installer ile elde edilir.
- Yerel/GitHub farkı: GitHub'da uygulama/test/evidence/PP dosyaları yerel kaynaklardan fazla; yerel eksik kalanlar binary screenshot/tarball ve installer tarafından üretilecek Tabler CSS/JS'dir. Tam binary parity yok.


### KALX-4 / DURX uygulama kaydı — 10.12.2026 (Outbox lease exhaustion)
- PP-M1-006: outbox worker son denemede çöker ve lease süresi biterse max-attempt mesajı dead state'e alınır.
- PdoOutboxRepository::claim başlangıcında expired + attempts>=max_attempts kayıtlarını dead-letter yapar; lease token/expiry temizlenir ve safe error code yazılır.
- PP-M1-007: dead-letter testindeki başka pending retry event'in claim edilmesi test izolasyon hatasıydı; ikinci mesaj ileri tarihe alınarak senaryo ayrıştırıldı.
- GitHub Actions run #182 SUCCESS: PHP 8.3, Tabler asset integrity, PHP lint, 22 smoke test, migration/outbox CLI opt-in guard PASS.
- Gerçek MariaDB native lock/prepare concurrency testleri hâlâ DB credential/backup engeli nedeniyle BLOCKED.


### KALX-4 / DURX uygulama kaydı — 10.12.2026 (Gerçek MariaDB 10.5 CI kabulü)
- PP-M1-008 ile GitHub Actions'a izole MariaDB 10.5 service container eklendi. Test DB adı kral, user kral_app; CI-only ephemeral credentials; job bitiminde container yok edilir. MATRIX/Hostinger/production DB kullanılmaz.
- tests/Integration/mariadb_migration_smoke.php gerçek MariaDB üzerinde migration 001-004 clean-schema apply, ikinci run idempotency, FK inventory, PDO native prepare, iki bağlantılı queue lease sahipliği, transactional outbox append/duplicate/claim/deliver ve migration checksum drift rejection testlerini kapsar.
- İlk gerçek testte outbox claim yarış koşulu bulundu: DATETIME(6) ile UTC_TIMESTAMP(6) microsecond yazılırken relay saniye hassasiyetinde zaman gönderiyordu. PP-M1-009 yazıldı; OutboxRelay UTC microsecond zaman üretir; MariaDB test de microsecond kullanır.
- GitHub Actions run #193 SUCCESS. Gerçek MariaDB 10.5.29-MariaDB-ubu2004 üzerinde dört migration uygulandı; ikinci run idempotent; native PDO prepare ve queue/outbox testleri PASS.
- Tam CI: PHP lint 102 dosya PASS; 23 smoke test PASS; Tabler 1.8.2 pinned asset installer PASS; migration/outbox CLI opt-in guards PASS.
- Bu test yalnız ephemeral GitHub Actions MariaDB konteyneridir. MATRIX veya Hostinger üretim DB'sine bağlanılmadı. Hostinger backup/restore, gerçek cron, SMTP, provider API, ödeme ve video üretimi hâlâ ayrı kabul kapılarıdır.

### KALX-4 / DURX uygulama kaydı — 10.12.2026 (Atomik üretim talebi kabulü)
- PP-M1-010: quote, wallet reservation, job, çift kayıt ledger, job event ve outbox aynı MariaDB transaction içinde oluşturulacak.
- app/Application/Generation/SubmitGeneration.php ve ayrı PSR-4 GenerationSubmission DTO eklendi.
- Açık onay, quote sahibi/expiry/tek kullanım, aktif offer/model/provider, wallet FOR UPDATE, integer kredi rezervasyonu, dengeli ledger, quote used_at, job event ve outbox aynı transaction içinde.
- Provider HTTP çağrısı bu transaction içinde yapılmıyor; durable outbox daha sonra queue_tasks'a aktarılır.
- PP-M1-011: quote row lock sonrasında idempotency key tekrar kontrol edilerek aynı anahtarla eşzamanlı gelen ikinci isteğin ilk job sonucunu döndürmesi sağlandı.
- PP-M1-012 ve PP-M1-013: CHAR(26) fixture uzunluğu ve PDO SQL NULL assertion test hataları düzeltildi.
- GitHub Actions run #210 SUCCESS: MariaDB 10.5.29 üzerinde gerçek migration 001-004, native prepare, iki bağlantılı lease, checksum drift, atomic generation submission, 100 kredi reserve, dengeli ledger, tek outbox event, idempotent replay, insufficient credit ve expired quote testleri PASS.
- CI: PHP lint 104 dosya; 23 smoke test PASS; Tabler 1.8.2 hash doğrulaması PASS; migration/outbox CLI default guards PASS.
- Kanıt: docs/evidence/20261210-generation-submission.md.
- Açık: eşzamanlı multi-process submit stress testi; müşteri POST /api/v1/jobs ve quote/studio akışına entegrasyon; provider submit worker handler; media teslim/ownership/download; Hostinger gerçek preflight/cron/SMTP; ödeme sandbox.
- Canlı sağlayıcı API/ödeme/üretim çağrısı yok. MATRIX ve Hostinger production DB'ye bağlanılmadı.


### KALX-4 / DURX uygulama kaydı — 10.12.2026 (MATRIX ↔ GitHub kaynak eşitleme)
- GitHub main kaynak ağacındaki MATRIX'te bulunmayan 52 dosya yol bazında belirlendi ve yalnız eksik dosyalar MATRIX'e yazıldı. Mevcut yerel dosyalar toplu şekilde ezilmedi.
- Eşitlenenler: GitHub Actions workflow, generation submission/outbox, private media storage, migration 004, CLI araçları, PP kataloğu, MariaDB/outbox/private media testleri ve kanıt raporları.
- yol_harikasi.md GitHub main ile aynı sürüme getirildi; önceki yerel içerik ve mevcut çalışma korunarak karşılaştırıldı.
- MATRIX yerel doğrulama: PHP lint 104 dosya PASS; Composer strict validate PASS; 22 yerel smoke test PASS; migration ve outbox CLI default guard exit 2.
- MariaDB smoke testi yerelde çalıştırılmadı; KRAL'a özel DB credential/backup bulunmadığından güvenli biçimde yalnız GitHub'ın ephemeral MariaDB 10.5 CI servisinde çalıştırıldı.
- GitHub Actions run #210 ve #213 SUCCESS.
- Yerel Git index/çalışma durumu korunmuştur: yeni eşitlenen dosyalar untracked, mevcut 144 dosyalık başlangıç indexi ve önceki staged/modified değişiklikler korunmuştur. Commit/reset/clean/stash/push yapılmadı.
- Kanıt: docs/evidence/20261210-matrix-sync-local.md.
- Açık: gerçek Hostinger hPanel/DB/backup/cron/SMTP; müşteri HTTP generation endpoint entegrasyonu; worker provider-submit handler; çoklu process submit stres testi; media ownership/signed download/retention; ödeme sandbox; live provider price/license/quality.


### KALX-4 / DURX uygulama kaydı — 10.12.2026 (Müşteri üretim API endpoint'i)
- PP-M1-014 yazıldı: kimlik doğrulamalı POST /api/v1/jobs endpoint'i.
- public/index.php içine POST /api/v1/jobs route eklendi; GenerationController persistent SessionAuthenticator ve PdoSessionRepository ile aktif oturumu doğrular.
- CSRF header, cross-site fetch rejection, JSON Content-Type, 16 KiB body sınırı, quote ID/client request ID/açık confirm doğrulaması eklendi. Kullanıcı ID'si request body'den alınmaz; kredi tutarı veya provider model ID istemciden kabul edilmez.
- Controller, SubmitGeneration use case'ini çağırır; HTTP request içinde provider API çağrısı yok. 202/401/419/409/503 JSON cevapları ve no-store başlıkları.
- Contract smoke test: route wiring, CSRF, session auth, cross-site koruması, body limit ve client kredi alanının kabul edilmediği doğrulandı.
- GitHub Actions run #222 SUCCESS: PHP 8.3, Tabler asset integrity, lint, 24 smoke test, MariaDB 10.5 integration, migration/outbox CLI guards PASS.
- Yerel MATRIX'e GenerationController, route, contract test, Composer script ve PP-M1-014 eşitlendi.
- Kanıt: docs/evidence/20261210-generation-http-endpoint.md.
- Açık: tarayıcıyla gerçek authenticated HTTP E2E; studio quote alma/onay akışı; worker provider submit/poll handler; private media teslim/indirme; multi-process idempotency stress; Hostinger DB/cron/SMTP; payment sandbox.


### KALX-4 / DURX uygulama kaydı — 10.12.2026 (Outbox → queue → provider submit worker)
- PP-M1-015 ve PP-M1-016 yazıldı.
- GenerationSubmitHandler eklendi: job/offer/provider/quote doğrulama, job state RESERVED → QUEUED → SUBMITTING, request_sent_at ve deterministic attempt key kalıcı kaydı.
- Provider submit çağrısı DB transaction kapatıldıktan sonra yapılır.
- Kabul edilen mock submit external_task_id ile kaydedilir ve job PROVIDER_QUEUED olur.
- Kesin provider reddinde job FAILED, kredi rezervasyonu serbest bırakılır ve çift kayıt ledger release yazılır.
- Acceptance unknown veya request_sent_at sonrası process crash durumunda ikinci provider POST yapılmaz; job REVIEW_REQUIRED ve rezervasyon reconcile için korunur.
- Duplicate queue teslimi accepted/review_required/terminal durumda yeni attempt veya provider POST üretmez.
- QueueWorker UTC microsecond timestamp kullanacak şekilde düzeltildi; OutboxRelay DATETIME(6) ile aynı hassasiyet.
- GitHub Actions run #241 SUCCESS: MariaDB 10.5.29 üzerinde outbox -> queue_tasks -> test-only MockVideoProvider submit -> provider_queued; tek attempt; duplicate delivery ikinci attempt üretmiyor.
- Canlı BytePlus/Alibaba API çağrısı yapılmadı; tüm gerçek offers kapalı.
- Kanıt: docs/evidence/20261210-provider-submit-worker.md.
- Açık: definitive rejection/refund ve acceptance-unknown crash/reconcile için ayrı MariaDB senaryoları; provider poll worker; medya transfer/teslim; gerçek HTTP browser E2E; Hostinger production DB/cron/SMTP; payment sandbox.


### KALX-4 / DURX devam kaydı — 10.12.2026 (Provider rejection ve acceptance-unknown MariaDB testleri)
- PP-M1-017 yazıldı: definitive provider rejection ve ambiguous acceptance/crash-after-send için MariaDB 10.5 kabul testleri.
- `tests/Integration/mariadb_migration_smoke.php` içine test-only fake VideoProvider eklendi; gerçek dış API çağrısı yapmaz.
- Definitive rejection testinde job FAILED, reserved credit release delta, ledger iki satır dengesi ve duplicate delivery no-resubmit kontrol ediliyor.
- Ambiguous acceptance testinde job REVIEW_REQUIRED, attempt unknown, kredi rezervinin korunması, duplicate delivery no-resubmit ve provider submit sırasında DB transaction kapalı kontrol ediliyor.
- GitHub Actions run #248 (test ekleme) ve #249 (assertion düzeltmesi) başlatıldı; sonuçları henüz bekleniyor. Bu nedenle PP-M1-017 henüz PASS kabul edilmedi.
- Önceki son doğrulanmış kabul Run #246 SUCCESS: 24 smoke test, PHP lint 102 dosya, MariaDB 10.5 migration/outbox/provider-submit accepted path, Tabler integrity, migration ve outbox opt-in guard.

### KALX-4 / DURX uygulama kaydı — 10.12.2026 (Provider failure/reconciliation test kabulü)
- PP-M1-017–020 yazıldı ve uygulandı.
- MariaDB 10.5.29 testinde fake provider definitive rejection döndürdüğünde job FAILED, reserved credit tam olarak available'a iade, reserved azalması ve release ledger iki satır toplamı sıfır doğrulandı.
- Acceptance-unknown testinde job REVIEW_REQUIRED, attempt unknown, submit call count değişmiyor ve job reservation korunuyor.
- Crash-after-send fixture: request_sent_at dolu, attempt acceptance_status=sent ve job SUBMITTING. Worker ikinci provider POST atmadan REVIEW_REQUIRED'a alıyor; wallet rezervi değişmiyor; duplicate delivery de POST atmıyor.
- PP-M1-018/019 düzeltmeleri: quote public_id CHAR(26) fixture uzunlukları ve reservation baseline assertion.
- GitHub Actions run #257 SUCCESS (commit 72342c3129f99661737ca25052fe3020dec1f4d3): PHP lint 107 dosya, 24 smoke test, Tabler integrity, MariaDB 10.5.29 migrations/outbox/native prepare/queue lease/definitive reject/ambiguous acceptance/crash-after-send, migration/outbox CLI guards PASS.
- Run #255 SUCCESS: definitive rejection ve acceptance-unknown kredi mutabakat testleri PASS; run #257 bunlara crash-after-send no-resubmit testini de ekledi.
- CI logunda Node 20 deprecated ve Composer lock warning yok.
- Gerçek BytePlus/Alibaba API çağrısı yapılmadı; tüm canlı provider offers kapalı.
- Kanıt: docs/evidence/20261210-provider-failure-reconciliation.md.
