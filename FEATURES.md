## K06/60 — v0.3.6 AWS KMS envelope + legal hold + semantic traceability · AKTİF · accepted=false

01.01.2027 · PR #19 açık, merge edilmedi. Branch session/k06-final-semantic-review. Candidate 179 tables / 1,238 columns / 386 FK / 115 unique / 71 CHECK / 468 indexes; 117 API operations / 114 paths / 127 schemas. Added AWS KMS SigV4 GenerateDataKey/Decrypt envelope provider, message-bound context, wrapped_key persistence, DEK zeroization and retention erasure of ciphertext+wrapped key. Deterministic KMS fake-transport tests added; live AWS key/IAM integration remains unverified. v0.3.6 source HEAD 51c843cb802eb1d0df8ebdf3b1bcd7a2f3cfada0 passed Push 3/3 + PR 3/3; six raw logs SHA matched and KMS envelope tests passed. K06 remains OPEN: live AWS key lifecycle, transcript read/export/access audit/legal approval, all-operation runtime semantics, A09, signed production ledger, real provider/device, independent security and measured immutable DR remain open. No merge/deployment/production activation; K07 not started.



## K06/60 — v0.3.0 sahiplik ve API kapsamı · AKTİF · accepted=false

30 Aralık 2026 UTC · Sayaç **26 / 852 / 826** değişmedi. [PR #17](https://github.com/gokhanbdag-web/Kuyumcu/pull/17) açık. Güncel aday 176 fiziksel tablo / 1.207 kolon / 373 FK / 109 unique / 64 CHECK / 457 index; OpenAPI 115 operation / 124 schema. Cart/alert/support sahiplik bağları composite FK ve CHECK ile güçlendirildi. Yeni MariaDB ownership probe ve 115-operation API scope assertions eklendi. Güncel exact-head CI kuyrukta; kullanıcı mimari kabulü bekleniyor. K06 kapanmadı; K07 başlamadı. Ayrıntı: [uzlaştırma](contracts/06-V028-RECONCILIATION.md).

# Özellik kabul matrisi — başlangıç

## 026 · Kuyumcu K13 · Merkezi katalog ve nitelikler · AKTİF · accepted=false

28 Aralık 2026 UTC · **25 / 852 / 827**. [025 Pazardayız P16](https://github.com/gokhanbdag-web/Pazardayiz/pull/15) ve önceki kabuller korunur. Ortak plan `abdf241c8d3a379f0beaa8c9d280704036a896b1` K06–K60 dizisini içerir. Ayrı K13 satırı yoktur. Ortak anayasa §11–12, K12 kabulü ve [yerel plan 13/60](DEVELOPMENT-PLAN.md) birlikte esas alındı. Özgün Excel satırı bağımsız doğrulanmadı.

Dal `session/026-k13-catalog`, main tabanı `9532c16b1c5ed082c5b590dabb9d43f3ae6eb365`. [K13 uygulama sözleşmesi](docs/k13.md). KodPazar H05 imzalı TLS, sürümlü ağaç, nitelik ve varyasyon değerleri, 0012 geçişi, alındı ve erişim iptali. Sonuçlar için güncel Push ve PR işlerinin ham günlüklerini doğrula. Main ve üretim kabulü açık.

## 023 · Kuyumcu K12 · TAMAMLANDI / KABUL EDİLDİ · accepted=true

[K12 kapsamı](docs/k12.md): kök index.php, PHP 8.5, gerçek MariaDB/Nginx/FPM TLS, 0010/0011 migration ile 196 InnoDB tablo, kurulmamış/yarım sürüm fail-closed, private-path ve doğrudan PHP deny, 13 çalışan REST/OpenAPI işlem ve önceki 115 tasarım operation korunur. Staff/buyer/admin MFA, cihaz şube/anahtar bağı, ayrı token/tek kullanımlık rotation, sabit süre, replay ve revoke; yetkili depo okuma, imzalı receipt ve atomik inbox/outbox, rate limit; izole gerçek imzalı Hub keşfi. Composer yok. [Bağımsız Codex kaynak ve güvenlik incelemesi](https://github.com/gokhanbdag-web/Kuyumcu/pull/13#issuecomment-7809107974) `77e4724...` P1 kısmi SELECT readiness açığını saptadı; son SHA'da gerçek sorgu sütunları ve altı TLS yetki kaybı/geri yükleme regresyonu ile giderildi, ayrı ajan tekrar inceleyerek kaynak blocker'ı olmadığını doğruladı. P2 outer REPEATABLE READ transaction deadlock halinde tam işlem retry gereksinimi belgelendi, engelleyici olmayan işletim riski.

**11/11 CI, 11 exact-head ham log:** Push 3/3 + PR 3/3 + gerçek Main 5/5. 1174 Push/PR + 1513 Main = 2687 PASS sözcüğü içeren satır, benzersiz test sayısı değildir. Taranan Actions error/PHP Fatal/Uncaught Exception yok. Üç migration job'unda yeni partial auth readiness ve stale RR iptal PASS; K07–K11 regresyonları, imzalı Hub keşfi, Composer'sız PHP8.5/OpenAPI ve Main mimari MariaDB 455, Windows WPF/SQLite/MSI 471 PASS kayıtları korunur. [11 ham log bağlantısı ve ayrıntı](https://github.com/gokhanbdag-web/Kuyumcu/pull/13#issuecomment-7809234125).

K12 kapsamı kabul edildi; ileri planlı işlevler ayrı kalır. [Kabul/devir](SESSION-HANDOFF.md).


## 17.12.2026 — 020 K11 teknik özellik kabulü
F01 K11 satıcı başvuru/doğrulama, D01 şube/faaliyet bazlı belge uygunluğu ve C09 teknik satıcı incelemesi kapsamında gerçek PHP/MariaDB kaynak, 0009 migration, ayrı MFA/WebAuthn yetkileri, korumalı belge, onay/ret/yenileme/iptal/expiry admission ve audit **DOĞRULANDI (K11 teknik kapsam)**. [8/8 exact-head kabul](https://github.com/gokhanbdag-web/Kuyumcu/pull/12#issuecomment-7799495450); [kaynak ve ileri sınırlar](docs/seller-verification.md). F01'in tüm 07–12 kapsamı veya C09'un tüm doğrulaması tamamlandı iddiası yok. Diğer F/K/KI/95/G ve K10 regresyonları aynen; dış hukuk/KTBS/pilot/üretim ve K12/K15 ileri şartları açık. Sayaç 20/852/832.

## Güncel K06/60 devam — Master v1.7 / v0.2.6
Three master/plan copies exact. Core 285e3b0 and P07 efb9e00 observed job metadata 36/36 and 4/4 success (actual current logs to be checked before their own acceptance). Kuyumcu predecessor 20a8aa53d8a4566f7ce5b4741baaccaa253fe377 4/4, previous exact logs retained. Candidate 174 tables/1184 columns/362 FK/96 unique/447 indexes/60 checks; 168 baseline entities preserved, 115 operations/114 schemas unchanged. [Finite review](contracts/06-FINITE-DESIGN-REVIEW.md): A01–13, device/fiscal scope and definitive query, source rights/receipt, tariff currency FK. New exact-engine probe and strengthened old FK count; old tests retained. New CI pending; no local runtime or real device/provider/permission claimed. I02 full semantic review and final design acceptance open, K07 not started. Actual Hub E2E K51, no Hub prerequisite for design. Only Kuyumcu branch; no main merge/deploy/force/other repo write. No new package accepted in this turn until evidence.

> Earlier records are historical; exact-head PR evidence controls.


## 002/852 — K06 technical design candidate v0.2.5 / Master v1.7
Three master copies exact blob 586aad1768c448fe0290c40896836930207ba3f1, plan a006f53dd510c330bc1173154c3f90a0e9b6cf5e. Pazardayız P07 1e17d7fc8331f053cbbb76b644b9ca1e1bee370f exact-head four logs verified, 4/4 and 10/10 new tests; AC07 still open. Core e69573bd 35/36 browser package 403; Hub 19d61eb3 0/8 unchanged. Kuyumcu predecessor b8c0456c96f5d8d68454f7a4efb62a01d819b2ac 4/4 (job metadata; earlier four actual logs recorded). New K06 design model: original 163 tables retained; import_row.target_ref nullable only for explicit no-target outcomes; 5 additive evidence tables, 168/1125/349/84/435/50 table/column/FK/unique/index/check; original 115 operations and 114 schemas unchanged. Candidate JSON/DDL and CI structural assertions updated, original names explicitly preserved. [I02 item-level trace](contracts/06-I02-SEMANTIC-TRACE.md) includes all old and new tables and 115 operations, domain risk/owner; structural review, not complete semantic acceptance. New MariaDB relation proof checks quarantine, source grant, identity and evidence constraints; tariff row case conditional on prior fixture graph, no claim if unavailable. No local runtime executed; new exact-head 4/4 pending. Full semantic/domain review, exact wire, A12 hardware physical mapping, service transaction/replay/ledger, I02 requirement/file audit still open. Working Hub not K06 prerequisite; actual E2E K51 remains. K06 OPEN, K07 not started. 25 earlier accepted, 0/852 new accepted; 877 planning budget. All old 60/95/K/F/KI/UH/UX/G and design preserved; only Kuyumcu working branch, no main/merge/deploy/force, other repos read-only.

> Previous records below are historical; current PR #1 head evidence controls.


## 13.12.2026 — 06/60 imzalı kategori kabulü/teklif aday dilimi (güncel)

Ortak Master v1.6 üç depoda aynı blob `744d773df594cc4bf4267a53b4ebaeb5c97d5843`. Son Pazardayız PR #1 head `18da02f3f15af68a47e1960287790610bc4c512e` AC06 tasarım/prototip ACCEPTED, Push 49121494740 ve PR 49121499824 4/4 kayıtlı ve koşumlar success; sonraki yetkili dilim Kuyumcu 06. Core PR #8 `6af392581b7a342765e5f8aa8b9e91c8d6ee8e2d` 14/15 kabul, 15 açık, 36/36 kayıtlı; Hub PR #9 `19d61eb35d3e5e9eea6a50d604cc24f65b973cc5` 0/8, Core'a bağımlı. Pazardayız 6/80, Kuyumcu 5/60; toplam 25/163, tahmini 867 korunur.

Kuyumcu başlangıç head `4aabf86355d4f1aa19f07aff3365f9300bc0768d`, main `8ef00fdd47d46a920fb432485ee8370636359144`. Önceki Push spec 49113693995, PR spec 49113698108, teknik Push 49113693871 success; 4/4 iş ve 726 teknik çıktı/464 farklı kontrol önceki PR kanıtıdır. Bu dilimde `prototypes/session06/signed_tariff_probe.py` eklendi. Yerel Python 3.13.5 çalıştırmasında 44/44 farklı kontrol (42 negatif, 2 pozitif/kanıt; ayrıntılı liste betikte), py_compile başarılı. Kaynak SHA256 `9341b668e9cfb8992fe669a72e01ae41fffb795cb71fe81cab7fe0ccd2faa273`, Git blob `3a042f0ab33d6fe41da8b4b4de785b3492cccd88`, yerel stdout SHA256 `b4e29c21656e5d9efb82539ddc5e494169a5c50aefed42722cd5bb6c70c11cba`. Bu testler sentetik tek-process HMAC ve güvenilir fixture policy/order girdileri içindir; yerel MariaDB/Windows çalıştırılmadı. Kapsam: app/sector/tenant/actor/device/store/connection/target/capability, kategori/dağıtım/şema/authority epoch, expiry, imza ve issuer/purpose ayrımı, tarife/vergi/yuvarlama/sipariş bağlamı değişikliği, örnek exact decimal ve eski teklif kanıtının mutasyonsuz okunması. Gerçek oran veya key trust onayı değildir. Eski testler değiştirilmedi; mevcut MariaDB teknik workflow'una bağımsız Python proof adımı eklendi. Yeni head'in kendi Push/PR ve teknik CI sonuçları bu kayıt yazılırken BEKLENİYOR; eski başarı taşınmaz.

Ana model/API/DDL aynı kalır: 163 tablo /1081 kolon/338 FK/80 unique/426 index/43 check; 115 operation/114 schema. Signed admission ve quote kanıtı kalıcı order_line_tariff_snapshot transaction/lock/replay, gerçek current-policy resolver, key lifecycle ve gerçek Hub admission yerine geçmez. Bu dilim 06'yı kapatmaz. 07 başlamadı. Üretim, cihaz/sağlayıcı, hukuk, pilot ve önceki açık teknik kapılar korunur. Main merge, deploy, force push, diğer depo/dal yazımı veya canlı aktivasyon yok. Yeni exact-head iş sonuçları PR #1 güncel kanıtına ayrıca yazılır. Sonraki yetkili proje bu çalışma dilimi sonunda KodPazar Core 15/15, sonra Pazardayız 07/80, sonra Kuyumcu açık 06; Hub uygulaması Core kabulünden önce yok.

> Aşağıdaki önceki dilim kayıtları tarihsel referanstır; güncel başlık ve PR #1 son head kanıtı esas alınır.

Durumlar: PLANLANDI / GELİŞTİRİLİYOR / TEST BEKLİYOR / DOĞRULANDI. Şu anda hiçbir üretim işlevi doğrulanmadı. Alt gereksinimler bağlı şartnamelerde, oturum bazlı izlenebilir ID ile genişletilecek; tamamlandı demek için gerçek test kanıtı.
| ID | Alan | Oturum | Durum |
|---|---|---|---|
| F01 | Kimlik, rol, şube, cihaz, doğrulama | 07–12 | PLANLANDI |
| F02 | Katalog, varyasyon, sertifika, medya, zorunlu yayın | 13–15 | PLANLANDI |
| F03 | Admin, CMS, queue, audit, gözlem | 16,39 | PLANLANDI |
| F04 | Has/milyem/ayar/karat, işçilik, ondalık | 17–18 | PLANLANDI |
| F05 | Canlı kur, yükseliş koruması | 19–20 | PLANLANDI |
| F06 | Ortak stok, transfer, sayım, atomik tahsis | 21–22 | PLANLANDI |
| F07 | Cari/emanet/kasa/banka/masraf | 23–24 | PLANLANDI |
| F08 | Hurda/takas/rafineri/atölye | 25 | PLANLANDI |
| F09 | Has ve TL rapor, özel veri izolasyonu | 26 | PLANLANDI |
| F10 | Windows ERP/POS, offline ve cihazlar | 27–37 | PLANLANDI |
| F11 | İmzalı EXE, updater, destek ve teşhis | 38 | PLANLANDI |
| F12 | Premium web, arama, ürün, vitrin, müşteri | 39–42 | PLANLANDI |
| F13 | Sepet, checkout, ödeme, hakediş | 43–44 | PLANLANDI |
| F14 | Sipariş, kargo, teslim, iade ve uyuşmazlık | 45–46 | PLANLANDI |
| F15 | Anti-bypass, mesaj ve teklif | 47 | PLANLANDI |
| F16 | Kampanya, SEO/GEO, bildirim | 48 | PLANLANDI |
| F17 | Import/export, e-belge, harici SDK | 49–51 | PLANLANDI |
| F18 | B2B, AI, eğitim, müşteri mobil | 52–54 | PLANLANDI |
| F19 | Güvenlik, performans, görsel, pilot, dağıtık kurtarma | 55–60 | PLANLANDI |
Ayrıntı: ERP-SPECIFICATION, MARKETPLACE-SPECIFICATION, DESKTOP-SPECIFICATION, SECURITY, SYNC-PROTOCOL, DATA-ISOLATION, ANTI-BYPASS, DISASTER-RECOVERY. İptal edilenler: web Partner, yıldızlama, lokasyon keşfi, bağımsız ERP satış, PostgreSQL, Redis zorunluluğu.

## 02 izlenebilir alt kapsam (tamamı PLANLANDI)
| ID | Ayrıntı | Oturum | Durum |
|---|---|---|---|
| F20 | Sarrafiye tür/tarih/nominal ağırlık; taş/net gram | 13,17,30 | PLANLANDI |
| F21 | Has/ziynet dahil karma ödeme ve tek işlemde takas | 23,25,33 | PLANLANDI |
| F22 | Sayım onaylı açılış, çok birimli kapanış | 22,24,31,34 | PLANLANDI |
| F23 | Reçete, yarı mamul, fason ve rafineri farkı | 25,35 | PLANLANDI |
| F24 | Banka hareketi eşleştirme ve e-belge onayı | 24,34,50 | PLANLANDI |
| F25 | Sadakat, izinli bildirim ve özel personel prim raporu | 26,34,48 | PLANLANDI |
| F26 | TV/müşteri fiyat ekranı, RFID, cihaz matrisi | 19,32,37 | PLANLANDI |
B01–B26 parite: COMPETITOR-ANALYSIS. W01–W21 ve V01–V08: JEWELRY-WORKFLOWS. Dış doğrulama: SECTOR-VALIDATION. Bu ekler mevcut 60 oturumda; hiçbir üretim işlevi tamamlandı değil.

## Genişletilmiş rekabetçi parite
COMPETITIVE-PARITY.md içindeki C01–C30, P01–P25 kaynak ve oturum eşleştirmeleri bu matrisin ayrılmaz parçasıdır; tümü PLANLANDI. F01–F26 ve B01–B26 korunur. Özellik satırı yalnız belgelenmiş gereksinimdir, üretim kanıtı değildir. 54 parite denetimi, 59 pilot, 60 nihai kapı. Ücretsiz ERP'de ücretli özellik kilidi yok; anayasa ile çatışan rakip erişim biçimleri eklenmez.

## İkinci tur ayrıntı
D01–D10 (SECTOR-EVIDENCE.md) planlanmış alt kabul maddeleridir. Şube/faaliyet bazlı belge, satış sonrası ölçü/garanti, hurda özeti, has kapora, banka-belge gruplama, kanal marj/eşleştirme, geçiş, eğitim, izinli CRM ve iş organizasyonu. Tümü PLANLANDI; 02 kapsam kabulü tamam; resmi kapanış head CI; kendi ürün testleri ve pilot açık.

## Evrensel entegrasyon hedefi
F27 — KodPazar bağlantısı, yetkili otomatik provisioning, dinamik provider capability, kendi ve harici kanal stok tahsisi ve ücretsiz Windows yönetimi. PLANLANDI; KI01–KI10, UH01–UH16, oturum 06/12/15/21–22/27–38/51/56/57/59/60. Gerçek bağlantı ve sağlayıcı modülleri doğrulanmadı.

F27 alt kabul genişletmesi: UX01–UX08 sektör bazlı capability, gömülü onboarding, dinamik panel/form/API yetkisi, KodPazar üzerinden otomatik kendi pazaryeri, provider secret write-only. PLANLANDI, gerçek entegrasyon yok.

12 Aralık 2026 güncel karar: ilgili rakip beyanları bağlayıcı rekabetçi kapsam; 02 için rakip işlem/uzman kanıtı zorunlu değil. Kendi ürünümüzün gerçek testleri, pilot ve nihai kabul korunur. 95 madde ve 60 oturum sabit.

## EKOSİSTEM-01 — güncel rota
[Bağlayıcı ortak karar](ECOSYSTEM-DECISION.md) tüm çelişkili eski yönlendirme hükümlerinden üstündür. Kendi ve harici pazaryeri ERP senkronizasyonu yalnız KodPazar üzerinden; bağımsız ERP iş hizmetleri ve web pazaryeri korunur. Gerçek yeni rota henüz doğrulanmadı.

## 13 Aralık 2026 — G01–G12 organik büyüme kapsamı
[SEO, Merchant Center ve organik büyüme şartnamesi](SEO-GROWTH-SPECIFICATION.md) bağlayıcı F12/F16/F17/F27 alt kapsamdır. Google Merchant API, teknik SEO, otomatik sitemap, yapılandırılmış veri, gerçek fiyat geçmişi, fiyat/stok alarmı, paylaşılabilir fırsat kartları, organik trafik ve SEO sağlık paneli, içerik/GEO. EKOSİSTEM-01: Google sağlayıcı API adaptörleri yalnız KodPazar; web SEO ve kamuya açık ticaret verisi Kuyumcu. 95 rekabetçi madde, F01–F27, K01–K14, KI/UH/UX, 60 oturum ve onaylı Zümrüt korunur. G01–G12 PLANLANDI; 06 teknik tasarım uyarlaması açık. Üretim, main merge, dağıtım ve diğer repo değişikliği yok.

## 13.12.2026 — 06 teknik dilimde Master v1.6 alt kapsamı

F01–F27 ve 95 rekabetçi gereksinim korunur. ERP, dışa/içe aktarma, cihaz, güvenlik ve F27 entegrasyon alt kapsamı [06 kaynak, veri geçişi ve yerel donanım sözleşmesi](contracts/06-SOURCE-MIGRATION-HARDWARE.md) ile üç kaynak yolu, dört bağımsız kaynak capability, imzalı önizleme/onay, private ERP staging, source identity/checkpoint/karantina, kontrollü tek-yazarlı cutover ve yerel mali sorgu/tekrar güvenliğine bağlandı. Kendi ERP kurma şartı pazaryerine katılımın genel şartı olmaktan §14 ile çıkar; tam sektör web/mobil ERP yasağı korunur. Ana model/API sayıları değişmez. Yeni izole Python/MariaDB/Windows fixture kodu üretim migration engine veya gerçek sağlayıcı/cihaz desteği değildir. 06 açık, 07 başlamadı; gerçek sonuçlar TEST-RESULTS içindedir.

## 13.12.2026 — 06 kod diliminin gerçek CI kanıtı

Kod SHA [`0e405cd55a41d961becb6db47b6c5d3999df3939`](https://github.com/gokhanbdag-web/Kuyumcu/commit/0e405cd55a41d961becb6db47b6c5d3999df3939) için actual checkout doğrulanmış Push/PR specification ve MariaDB/Windows teknik CI **4/4** geçti. MariaDB 321 farklı PASS (154 baseline +98 contract +69 DB uzantısı), Windows 405 çıktı/143 farklı kontrol; toplam teknik 726/464. Ayrıntılı run/job/checkout ve kaynak hash kanıtı [TEST-RESULTS](TEST-RESULTS.md) içindedir. Python private import own_erp sınırı ve schema satır sonu regresyonu, özel veri/karantina/checkpoint/tek-yazar ve yerel unknown/query/retry teknik kontrolleriyle birlikte doğrulandı.

Mevcut F01–F27 ve 95 gereksinim daraltılmadı; ana physical-model/OpenAPI byte içeriği değişmedi. Üç kaynak yolu ve dört capability sözleşmesi, ayrı sentetik fixture kapsamındadır; tam reader/adaptör, gerçek stok cutover/cihaz/sağlayıcı/üretim/pilot desteği kabul edilmedi. Tam ERD/API, tam imzalı kategori admission/quote/snapshot ve bunların eşzamanlı transaction kabulü ile ilgili dış kabul kapıları açık: 06 kapanmadı, 07 başlamadı. Geçen migration/checkpoint/cutover yarış kontrolleri kategori transaction kabulünün yerine geçmez. Sonraki yalnız bellek commit'inin kendi exact SHA/CI kanıtı PR #1 son kanıt bölümünden ayrıca doğrulanır. Sonraki proje Core 15/15; 163/867 korunur.


## 13.12.2026 — v0.2.6 CI fixture kök nedeni

Güncel 4bc527bf kaynaklı MariaDB testinde yanlış kısıta takılan şube/cihaz kontrolü düzeltildi: inquiry kurulumu iki operation negatifinin sonrasına alındı, 1452 hedef constraint adları da doğrulanıyor. Çocuğu bulunan operation tutarına ayrı 1451/constraint negatif eklendi; önceki 13 kontrol korunup 14 oldu. Workflow exact-source guard korunarak github.sha logu eklendi. Son kendi kaynak SHA'sındaki dört job CI kanıtı PR1'de tamamlanır. [Birleşim/handoff](contracts/06-RECONCILIATION-HANDOFF.md) gönderilmemiş yerel aday ile yeni 174 tabloluk modelin sınırını, açık teknik işleri ve163/867 ile v1.7/877 plan çelişkisini kaydeder; 06 açık, 07 başlamadı; gerçek cihaz/sağlayıcı/üretim kabulü yok.
