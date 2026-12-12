# Test stratejisi
Linux PHP 8.5 + gerçek MariaDB 10.11 (fresh install, migration, rollback/restore, sql/tenant/concurrency), Windows .NET10 WPF build ve installer smoke, ortak decimal vectors, API contract, browser E2E, Win UI automation, security scanning, dependency/SBOM, signed release, load/chaos/backup. Push ve PR head doğrulaması; test sayısı proje gerçek matrix'ine göre (KodPazar 36 test kuralı otomatik taşınmaz).
Kritik örnekler: 10g916+50 milyem; kur düşüş/geri yükseliş; concurrent POS/online last item; offline tahsis/expiry/conflict; draft POS yasak; emanet yayın yok; fiziki komisyon 0; admin private data deny; webhook replay; payment timeout; OCR false positives; support consent revoke, compromised marketplace can't connect; signed update tamper; immutable restore, multi-device replay/dedup; real payment/cargo/device and pilot. Her test id, expected, actual, SHA, runner, evidence. Sahte sağlayıcı yalnız test fixture, production değil.

## 02 izlenebilir kabul
B01–B26 parite, W01–W21 işlem akışları, V01–V08 hesap örnekleri için test mapping; fiziksel komisyon sıfır, açılış onay reddi, sarrafiye family collision, taş gram düşümü, karma ödeme, cari birim dengesi, fire farkı, bank duplicate, emanet mülkiyeti, fiyat panosu vs korumalı fiyat, cihaz ve personel özel kayıt erişimi. 02 kapsam kabulü ve isteğe bağlı rakip demo/uzman protokolü SECTOR-VALIDATION; kendi ürün test/pilot koşulları zorunlu. Belge CI yalnız dosya ve ID bütünlüğü; üretim testleri ayrı.

## Rekabetçi kabul senaryoları
C01–C30 kabul sütunları ve B01–B26, W01–W21 ile bağlanır. Özellikle C03 milyem mahsup, C04 taş denklik, C05 departman çift onay/fire, C08 toplu RFID, C09 KYC/NFC izin ve gizlilik, C10 banka dedup, C11 özel matrah ve ÖKC, C12 muhasebeci yetki, C18 B2B kısmi tahsis, C20 gerçek fotoğraf ve AI ayrımı, C26 ücretsiz modül ve C27 kurtarma. Gerçek cihaz/sağlayıcı ve yasal doğrulama; sentetik fixture üretim kanıtı değildir.

## İkinci tur kabul ayrıntısı
D01–D10 için SECTOR-EVIDENCE beklenen davranış ve oturum eşleştirmesi. Şube belge uygunluğu, satış sonrası, hurda özeti, kapora snapshot, banka belge dedup, kanal mapping, kayıpsız geçiş, izole eğitim, iletişim izni, görev/kalite. Gerçek test daha sonra; SECTOR-REVIEW-FORM boş dış doğrulama tutanağıdır.

## KodPazar
KI01–KI10/UH01–UH16 contract fixtures, app/tenant/connection negatif test, key/OAuth vault redaction, duplicate/late events, remote listing stale/zero acknowledgement, allocation race, timeout/retry ve mutabakat, gerçek provider kategori izinleri ve E2E, ücretsiz model ve dış satış sıfır komisyon. KodPazar kapalıyken güvenli iç satış, ayrılmış harici stok geri açılmaz. 51/56/57/59 kanıtı gerekir.

UX01–UX08: iki eşzamanlı onboarding, alıcı/personel başına hesap yok, KodPazar API key gerektirmeden provider bağlantısı, uygunsuz yemek modülü URL/API/queue/cache/notification/export negatif test, ortak e-belge/kargo capability, schema compatibility ve revocation, Hub outage iç satış/tahsis testi. Gerçek provider erişimi ve Windows E2E 51/59.

12 Aralık 2026 güncel karar: ilgili rakip beyanları bağlayıcı rekabetçi kapsam; 02 için rakip işlem/uzman kanıtı zorunlu değil. Kendi ürünümüzün gerçek testleri, pilot ve nihai kabul korunur. 95 madde ve 60 oturum sabit.

## 06/60 teknik sözleşme adayı
contracts/06-STOCK.md ST01–ST12, contracts/06-SECURITY-DR.md T01–T15, prototypes/session06/README.md. Önceki gereksinimler aynen yürürlükte. 06 aday tasarım ve izole prototip kanıtı; gerçek Windows çalıştırma/kurulum, MariaDB yarış, mimari inceleme ve kullanıcı kabulü açık. Üretim 07 öncesi yok; gerçek sağlayıcı, pilot, pentest ve nihai test şartları korunur.

EKOSİSTEM-01 rota kabulü: first-party auto binding idempotent, yanlış app/sector/tenant/mağaza reddi, yetkisiz kanal reddi, external credential vault, kendi ve harici iki yönlü kanal olayları sadece Hub, duplicate/different payload, stok yarış ve kesinti fail-safe, başka pazaryeri üzerinden transit yasak, özel veri redaction. Gerçek Hub E2E 51 ve pilot 59; 06 tasarım/contract prototip incelemesi. Mevcut tüm kabul koşulları korunur.

## EKOSİSTEM-01 — son bağlayıcı kullanıcı kararı
[Ortak mimari kararı](ECOSYSTEM-DECISION.md) ve Library /KODPAZAR-EKOSISTEM-ORTAK-KARAR.md önce okunur. ERP/POS ve web pazaryerleri bağımsız; KodPazar Core/Universal Hub kendi ve harici bütün pazaryeri senkronizasyonunun tek vekili. Kendi kanal otomatik app/sector/tenant/mağaza binding, harici kanal isteğe bağlı dinamik credential/OAuth; pazaryerleri birbirine bağlanmaz. ERP özel iş mantığı/tek stok otoritesi ve verileri korunur. Önceki doğrudan rota, sadece harici vekil veya tek ortak iş Core'u yorumları geçersiz. Hub kesintisinde güvenli yerel ERP, online yeni stok onayı/senkronizasyon fail-safe/pending; doğrudan bypass yok. K14/F27/KI/UH/UX kapsamı korunur, çelişen eski rota düzeltildi; KodPazar ve Pazardayız kendi sohbetlerinde uyarlanacak, burada yazılmadı. 01–05 tamam, 06 açık; yeni rota contract ve gerçek E2E kanıtı olmadan 07 yok. 60 plan, tüm özellikler, 95 kabul, tasarım, ücretsiz iş modeli, özel veri, pilot ve testler korunur. Main merge/dağıtım yok. Her devamda ortak kararı uygula, kullanıcıya yeniden açıklatma.

G01–G12 test: product policy deny, multi-seller account mapping, feed vs rendered page price/stock/version, duplicate/delta/delete/retry, sitemap URL limit/canonical/lastmod, robots/noindex/private deny, schema consistency, true price history/discount policy, alert idempotency/consent, share stale card, source metric attribution/no-data/quota, admin RBAC, no private ERP, scale/field metrics. Google account/API proof and policy eligibility required; no indexing/ranking guarantee. No fake test results.

## 13 Aralık 2026 — G01–G12 organik büyüme kapsamı
[SEO, Merchant Center ve organik büyüme şartnamesi](SEO-GROWTH-SPECIFICATION.md) bağlayıcı F12/F16/F17/F27 alt kapsamdır. Google Merchant API, teknik SEO, otomatik sitemap, yapılandırılmış veri, gerçek fiyat geçmişi, fiyat/stok alarmı, paylaşılabilir fırsat kartları, organik trafik ve SEO sağlık paneli, içerik/GEO. EKOSİSTEM-01: Google sağlayıcı API adaptörleri yalnız KodPazar; web SEO ve kamuya açık ticaret verisi Kuyumcu. 95 rekabetçi madde, F01–F27, K01–K14, KI/UH/UX, 60 oturum ve onaylı Zümrüt korunur. G01–G12 PLANLANDI; 06 teknik tasarım uyarlaması açık. Üretim, main merge, dağıtım ve diğer repo değişikliği yok.
