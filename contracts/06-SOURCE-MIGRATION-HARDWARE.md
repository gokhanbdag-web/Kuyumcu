> **Current K06 decision — 02.01.2027:** Candidate v0.3.7 contains 179 tables / 1,238 columns / 386 FK / 115 unique / 71 CHECK / 468 indexes and 118 OpenAPI operations / 115 paths / 130 schemas. The K06 design for the three permitted source paths, single active stock writer, source grant/right separation, migration identity/quarantine and hardware/fiscal evidence is accepted at the finite design/prototype boundary; see [final acceptance](06-FINAL-ARCHITECTURE-ACCEPTANCE.md). This does not claim live KodPazar provider, production source adapter, real ERP cutover or physical fiscal-device certification. The historical v0.2.9/main-v0.3.4 counts below are retained for provenance and are not current totals.

> **Current candidate update — 01.01.2027:** Main physical model/OpenAPI is v0.3.4 (177 tables / 1,225 columns / 382 FK / 114 unique / 69 CHECK / 465 indexes; 116 operations / 113 paths / 125 schemas), not the historical v0.2.9/v0.2.4 figures below. PR #19 adds the K06 semantic ownership matrix and a CI guard for all 177 tables / 116 operations. This remains a design/fixture artifact: actual source readers, trusted grant resolver, cross-runtime wire compatibility, source freeze/final delta, physical device/provider and pilot proof remain outside this candidate.

# 06/60 — kaynak, veri geçişi ve yerel donanım sözleşmesi adayı

> 30.12.2026 güncel aday fiziksel model v0.2.9: 176 tablo/1.204 kolon/372 FK/107 unique/63 CHECK/456 index; OpenAPI 115 operation/124 schema. Bu dosyanın aşağıdaki v0.2.4/163 tablo sayılarını içeren bölümleri tarihsel tasarım notlarıdır; güncel model envanteri değildir. Sekiz eksik I02 tablo satırı tamamlandı; source_sync capability invariant v0.2.9'da MariaDB fixture trigger'larıyla ayrıca sınanıyor. Tam kaynak okuyucu, üretim grant resolver, gerçek freeze/final delta ve işletme cutover kabulü hâlâ açık. [Güncel uzlaştırma](06-V028-RECONCILIATION.md).


13.12.2026. Bağlayıcı kaynak: üç depoda `docs/ecosystem-master-prompt` dalındaki **ECOSYSTEM-MASTER-PROMPT.md v1.6**, aynı Git blob `744d773df594cc4bf4267a53b4ebaeb5c97d5843`, §§13–16. Bu belge Kuyumcu 06 teknik tasarımı ve izole prototip içindir. Üretim servisi, canlı sağlayıcı adaptörü, mali cihaz uygunluk belgesi veya 06 nihai kabulü değildir. 01–05 kabulü korunur; **06 açık, 07 başlamadı**. KodPazar Core 15 nihai kabulü açıkken Hub uygulaması başlatılmaz.

## 1. Güncel ilke ve önceki kararların geçerlilik sınırı

§14, önceki “kendi pazaryerine yalnız kendi Windows ERP istemcisi katılır” sınırlamasını kaynak istemci açısından günceller. Ücretsiz sektör ERP/POS devam eder; masaüstü kurulumu pazaryerine katılımın zorunlu teknik önkoşulu değildir. Tam sektör ERP'sinin web/mobil kopyası açılmaz. Eski K07/K14, KI01/KI06 ve Windows yönetim cümleleri bu güncel kuralla birlikte okunur; tarihsel kayıtlar silinmez.

| Katılım yolu | Stok ve özel finans için yetkili kaynak | Sınır |
|---|---|---|
| Ücretsiz kendi Kuyumcu ERP/POS | Kontrollü tam geçişten sonra Kuyumcu ERP | Yerel WPF, tahsisli offline ve özel ERP hizmetleri kendi kapsamındadır. |
| Ücretsiz KodPazar web/SaaS entegrasyonu | Yetkili KodPazar stok yönetimi | Fiziksel/offline ERP yeteneği veya yerel mali defterin merkeze taşınması iddia edilmez. |
| Yetkili harici ERP ile devam | Bağlı harici ERP | Desteklenen sürüm/capability ve izin doğrulanır; Kuyumcu aynı stok kapsamına ikinci yazar olmaz. |

Her işletme/stok kapsamı için tek etkin yazar vardır. Kuyumcu kendi doğrulanmış online sipariş ve commerce ledger otoritesini korur. KodPazar tek route/adapter/vault katmanıdır; doğrudan harici ERP → pazaryeri satıcı API'si, ikinci Hub, pazaryerleri arası transit veya ortak sektör iş Core'u kurulmaz. Kendi ERP için otomatik app/sector/tenant/device/store/target binding ve ek KodPazar üyeliği/manuel kendi kanal anahtarı istememe korunur. Web ve harici ERP kaynağında doğrulanmış kimlik, firma/mağaza/hedef bağlama, satıcı onayı ve en az yetki gerekir.

K01–K14, F01–F27, W01–W21/B01–B26/C01–C30/D01–D10/V01–V08 toplam 95 gereksinim, KI01–KI10, UH01–UH16, UX01–UX08, G01–G12, A/Zümrüt ve 60 oturum korunur. Pazardayız'ın D22–D24 veya %8 tavanı Kuyumcu ticari politikası değildir. Kuyumcu gerçek komisyon oranı hâlâ onaylanmadı; fiziksel ve harici satışlarda bizim komisyonumuz sıfırdır.

## 2. Ayrı aday sözleşme ve değişmeyen temel model

`physical-model-v0.2.json` v0.2.4 adayı ve `openapi-v1.json` bu dilimde değiştirilmez: **163 tablo, 1081 kolon, 338 FK, 80 unique, 426 explicit index, 43 check; 115 operation, 114 schema**. Önceki kontroller kaldırılmaz, eşikler düşürülmez. Yeni `06-source-migration.schema.json` ayrı prototip sözleşmesidir; 115 mevcut aday API operasyonuna ek bir üretim endpoint'i değildir. Yeni probe tabloları yalnız geçici fixture veritabanındadır; ana modelin tamamlandığı veya üretime taşındığı anlamına gelmez.

| Mevcut model izi | Gerçekte mevcut alanlar | Açık fiziksel eşleme/kabul boşluğu |
|---|---|---|
| `import_batch` | tenant/id, source_digest, mapping_version, state, approved_by; tenant+digest+mapping unique | Kaynak ürünü/sürümü/instance, veri grubu ve izinli kapsam, preview imzası/hash, onay bağlamı, checkpoint, mutabakat ve cutover epoch kalıcı alanları yok. |
| `import_row` | tenant/id, batch_id, row_no, source_key, result, target_ref; batch+row unique | `target_ref` NOT NULL; hedef kaydı olmayan reddedilmiş/karantinadaki satır doğru temsil edilemiyor. Kaynak kayıt kimliği+kaynak instance/version eşsizliği, payload digest, hata kodu, dönüşüm/birim izi ve tekrar sonucu ayrıntısı yok. |
| `integration_binding`, `integration_connection`, `channel_route` | Tenant/app/binding/connection/sector/target-shop referansları ve sürümler; bileşik FK'lar | Üç kaynak yolu için tam yetki matrisi, doğrulanmış delegation/capability, kaynak yazarı epoch ve kontrollü devir modeli ayrıca tasarlanmalı. Referans varlığı izin kanıtı değildir. |
| `stock_bucket` | Fiziksel, ayrılmış/offline/harici/diğer miktarlar, version; toplam tahsis fiziksel miktarı aşamaz | Harici kaynak veya web stok otoritesi için bu tabloyu ikinci yazar olarak kullanma. Kaynak devir onayı, final delta ve açık rezervasyon mutabakatı ayrı kabul gerektirir. |
| `equipment` | Tenant/branch, type, config_version, calibration_at, status | Üretici/model/firmware/driver/Windows/bağlantı/signed package/protokol/izin/gerçek cihaz test kanıtı ve bunların geçerlilik süresi yok. `calibration_at` alanı tek başına yasal muayene kabulü değildir. |
| `fiscal_document` | Tenant/tx, type, provider_ref, state, tax_rule_version, digest | Belirsiz sonuç, yetkili sorgu kanıtı, orijinal işlem/device bağı, query/retry tüketimi, provider idempotency ve karma ödeme mutabakatı tam modellenmemiştir. Tarihsel belge yeni mali belgeye dönüştürülmez. |

Bu boşluklar `06-ERD.md`, `06-PHYSICAL-MODEL.md` ve `06-ACCEPTANCE-GAPS.md` ile birlikte izlenir. Üretim model/migrasyon/API tamamlama onayı verilmedi; izole fixture başarıları alanların ana modele işlendiğini göstermez.

### 2.1 Bu dilimdeki dar fixture profilleri

Python adayı yalnız `stock/history_sale`, `g/piece`, `TRY/USD/EUR`, en fazla 100 satır ve 65.536 byte JSON veri sınırını dener. Python `make_plan` özel ERP import'unu yalnız `own_erp` profilinde yürütür. Web veya harici ERP admission'ının geçmesi özel import yetkisi değildir; bu iki katılım yolu kendi entegrasyon projeksiyonu ve stok yazarı sınırlarıyla korunur. `api_continuous` capability kabulü tek seferlik import'a dönüşmez. Kendi ERP profilinde cihaz/epoch zorunludur; bu dar fixture web/harici ERP için cihazsız bağlam kullanır. Master'ın “cihaz varsa doğrula” kuralı daha geniş gerçek kaynak profillerinde hâlâ zorunludur; dış kaynağın gerçekten cihaza bağlı senaryosu bu profil tarafından kanıtlanmış değildir. `source_ref/grant_version` alanları gerçek connection/event/idempotency/version zarfının tamamlandığı anlamına gelmez; tam wire eşlemesi ve lifecycle kabulü açıktır.

Python proof runtime üretilen sentetik HMAC anahtarı ve JSON kanonikleştirmesi kullanır. Windows proof ayrı sentetik ECDSA typed record kanıtları, `g/has_g/adet` ve kendi yerel route tanımları kullanır; 32 satır, 32.768 encoded input byte ve 16 satırlık transaction sayfası sınırları fixture limitidir, ürün kapasitesi değildir. Girdi eşlenmiş typed dictionary satırlarıdır; gerçek CSV/API/DB okuyucusu değildir. Özel import yalnız `own_erp` yolunda yürür; web/harici yollar bu Windows proof içinde sözleşme kontrolleridir. Yerel history kimliği tenant/source/source_id PK'sıdır; ürün/sürüm/capability/mapping imzalı batch manifest'e bağlıdır. Tam veri grubu/source instance/target/connection wire eşlemesi ayrıca açıktır. Bunlar bağımsız 06 teknik kanıtlarıdır; ortak imzalı SDK, wire format, birim alias'ı, kriptografik/cross-runtime interoperability veya üretim anahtar yönetimi kabulü değildir. Ortak sürümlü sözleşmeye birebir eşleme, gerçek kaynak sürümleri ve tam domain dönüşümü ayrıca doğrulanacaktır.

MariaDB `k06_migration_probe` ayrı disposable fixture şemasıdır; `prototypes/session06/source_migration_probe.sql` yalnız bu şemada çalışır. Kaynak grant/authority/batch/staging/identity/checkpoint/reconciliation ve least privilege denemeleri ana physical-model tablolarını genişletmez. Staging import yalnız özel bir kopyadır; canlı stok/finans yazma değildir. Admission sonucundaki `expected_writer` seçilen yolun olası yeni rolüdür; registry'deki mevcut yazarı kendiliğinden değiştirmez. Gerçek devir freeze+mutabakat+onay+epoch işlemi gerektirir.

## 3. Dinamik kaynak kaydı ve dört bağımsız yetenek

KodPazar ortak registry/SDK/okuyucu sınırını tanımlar; Kuyumcu yalnız kendi domain dönüşümünü ve yerel özel veri yürütücüsünü sahiplenir. Sabit marka listesi veya kurulum sırasında zorunlu sağlayıcı bağımlılığı oluşturulmaz. Master §15.2–16 envanterindeki tüm araştırma adayları korunur; aday adı destek/izin/üretim kabulü değildir.

| Yetenek | Ayrı doğrulanacak kapsam |
|---|---|
| Sürekli API entegrasyonu | Yetkili senkronizasyon, delta/webhook/paging, tekrar ve kesinti, kaynak stok yazarı |
| API ile tek seferlik geçiş | Salt okunur kaynak, seçili geçmiş kapsamı, mutabakat ve kontrollü cutover |
| Dosya geçişi | İzinli export, format/sürüm/encoding, güvenli parser ve satır bazlı hata görünürlüğü |
| Yetkili yerel DB/yedek okuyucusu | Ayrı izin, yerel salt okunur erişim, desteklenen sürüm/şema, güvenli export; koruma atlatma yok |

Registry kimlik/alias, ürün/sürüm/edition, platform, kaynak/target rolü, veri grubu/alan matrisi, yön, protokol/format/şema, auth yöntemi, limit/paging/delta/webhook, resmî belge URL/tarih/kanıt, izin/lisans/maliyet, modül sürümü, erişim, test, eksik ve son doğrulama durumunu ayrı tutar. Genel registry müşteri örnek verisi, sır veya parola saklamaz. Kaydın varlığı kod çalıştırmaz, bağlantı açmaz veya yayın izni vermez. Askıya alınmış/iptal edilmiş capability güvenli ret verir.

Durumlar birbirinden ayrıdır: araştırma adayı; resmî kimlik/doküman doğrulandı; erişim/lisans/örnek veri bekleniyor; sözleşme/fixture hazır; modül kodlandı; izole test geçti; yetkili gerçek bağlantı geçti; veri mutabakatı/pilot geçti; üretim açık onaylandı; kısıtlı/askıda/iptal. Bu dilimde yalnız sentetik sözleşme/fixture kanıtı vardır; gerçek sağlayıcı veya cihaz destek kaydı açılmaz.

REST/SOAP/GraphQL/JSON/XML/CSV/XLSX/XLS ile SQL Server/MySQL/MariaDB/PostgreSQL/SQLite/Access/DBF okuyucuları ortak program kapsamıdır. Bu liste mevcut 06 kodunun bütün formatları okuyabildiği iddiası değildir. PostgreSQL okuyucusu PostgreSQL sunucusunu zorunlu bağımlılık yapmaz; Redis zorunlu değildir. Gerçek kaynak ürün/sürüm uyumluluğu ve izinler planlı kabulde ayrı test edilir.

## 4. Doğrulanmış bağlam, önizleme ve açık onay

Mutasyon bağlamı güvenilir oturum/binding'den türetilir: app, sector, tenant, actor, connection, target, capability, event, idempotency, sözleşme sürümü, kaynak yolu ve varsa cihaz. Kullanıcının gönderdiği tenant/target metni tek başına yetki olmaz. Kuyumcu sektör dışı hedefi reddeder. Yapısal JSON Schema doğrulaması semantik yetki veya kriptografik kanıtın yerine geçmez. Kimlik ve decimal desenleri gerçek JSON Schema search semantiğiyle tam alanı sınırlar; sondaki yeni satır kabul edilmez. Regex `$` bitiş varsayımı tek başına kesin alan doğrulaması sayılmaz.

Kaynak seçimi/sıfırdan kurulum; kaynak ürün/sürüm/instance ve yöntemi; yetki/lisans; izinli veri grupları; örnek analizi; alan/tür/birim/para birimi/tarih/encoding; kaynak kimliği; merkezi kimlik adayları; düzenlenebilir sürümlü mapping profili; önizleme ve işletme sahibi onayı izlenir. Mapping profili kopyalamak yeni izin vermez.

Önizleme özeti aynı doğrulanmış bağlam, source version, mapping revision, seçili kapsam, kaynak digest ve dönüştürülmüş içerik/counts digest ile bağlanır. Onay imzası bu özeti kapsar. Kaynak, eşleme, kapsam, tenant/actor/connection/target/device veya sürüm değişirse eski onay geçersizdir. Eski ekran onayıyla yeni dosya/async okuma sonucu uygulanmaz. Kanıt yalnız sentetik test anahtarıyla üretilmişse üretim güven kökü/kimlik doğrulaması sayılmaz.

Önizleme bütün satırları hesaplar: uygulanabilir, karantinada, çakışmalı, erişilemeyen/eksik ve bağımlılığı eksik kayıtlar ayrı görünür. Boş/bozuk satır sessizce kaybolmaz. Hatalar güvenli kod/satır referansı ile raporlanır; ham özel satırlar genel loga düşmez. Onaylanmamış kapsam ve çözümlenmemiş finans/stok farkları tam geçişi engeller. Sınırlı fixture satır/boyut limiti üretim ölçek kabulü değildir.

## 5. Özel veri, semantik dönüşüm ve geçmiş etkiler

Özel maliyet, müşteri/cari, personel, kasa/banka, fiziksel satış, emanet/hurda/işçilik ve özel stok geçmişi yetkili işletme ERP/yerel alanında kalır. Public/commerce/admin/Hub'a yalnız gerekli açık izinli projeksiyon çıkar. Prototip genel durum projeksiyonu count/status gibi asgari alanlarla sınırlıdır; özel kayıtlar, tutarlar, bakiyeler veya müşteri kimlikleri taşınmaz. Parola, API/ödeme tokeni, PAN/CVV ve sır kopyalanmaz; header alias'ları ve beklenmeyen özel alanlar da denetlenir.

Wire değerleri decimal string; gram/has/milyem/ayar, adet/taş karatı ve para birimi ayrı boyutlardır. İkili float, örtük locale dönüşümü, üstel gösterim, NaN/Infinity, taşan hassasiyet veya bilinmeyen birim güvenli ret/karantina verir. Kaynağın gram, ayar, milyem, has, taş, fire, işçilik, emanet ve sertifika semantiği korunur. Net gram/has hesabı, birim ve finans kuralları `06-FINANCE.md` ile uyumlu olmalıdır; eksik semantik tahmin edilmez.

Kaynak kayıt kimliği kaynak instance/ürün/sürüm ve veri grubu bağlamında sabittir. Aynı kimlik + aynı içerik tekrarında aynı sonuç döner; aynı kimlik + farklı içerik görünür çakışma/karantina gerektirir. Kaynak kimliği yeni target kaydı üretmek için her denemede değiştirilmez. Uzak ilan referansı mümkünse doğrulanıp bağlanır; veri taşımak otomatik yeni ilan, canonical onay veya satış izni değildir.

Geçmiş satış yeni online order/komisyon, geçmiş belge yeni yasal fatura/fiş, geçmiş stok hareketi ikinci stok düşümü oluşturmaz. Özel açılış stok/bakiye kayıtları işletme onaylı mutabakatla ayrıdır. Kasa/banka/metal/cari bakiyeleri her birimde ayrı uzlaştırılır; gram ile TRY toplanmaz. Her erişilemeyen alan açık eksiktir; tüm yazılımlar/tüm veriler için sıfır kayıp garantisi verilmez.

## 6. Transaction, checkpoint ve tek yazarlı cutover

Kaynak salt okunur tutulur. Batch/akış bounded bellek ve checkpoint ile yürür; hedef yalnız yetkili domain servisinden yazılır. Yerel fixture doğrudan SQL'i üretim adaptörü izni olarak kullanılamaz. Bir batch'in kayıt sonucu, kaynak kimliği eşlemesi, checkpoint ve audit/outbox sonucu aynı transaction içinde kalır; crash halinde hepsi geri alınır veya aynı committed sonuç tekrar okunur. Checkpoint yalnız kalıcı commit sonrası ilerler. Onay hash/sürümü veya tenant değişince eski checkpoint başka batch'e uygulanmaz.

Yazar devri, tenant ve stock-scope kilidi altında beklenen kaynak/epoch ile karşılaştırılır. Ön yedek/dry-run, son delta, satır/miktar/bakiye mutabakatı, açık sipariş/rezervasyon/lease ve uzak etkilerin uzlaştırılması, eski yazarı durdurma kanıtı ve sahibin onayı olmadan devir yoktur. Doğrulanmış tek transaction yeni owner+epoch ve audit/outbox kaydını birlikte değiştirir; iki eşzamanlı devirden yalnız biri başarılı olabilir. Eski epoch ile yeni mutasyon reddedilir.

Yerel transaction harici ERP'yi veya gerçek cihazı sihirli biçimde durduramaz. Windows source-close/freeze imzaları disposable sentetik otorite kanıtıdır; gerçek kaynağın durduğunun kanıtı değildir. Gerçek source freeze/ack, delta kaybı kontrolü, bağlantı kesintisi, signed evidence, iki sistem arası cutover ve rollback/restore kanıtları ayrı gerçek entegrasyon kabulüdür. Eski sistem değiştirilmeden korunur. Gerçekleşmiş uzak ödeme/satış/fiş kör geri sarılmaz; yeni auditli telafi ve mutabakat gerekir. Belirsiz uzak sonuçta grant yeniden kullanılabilir sayılmaz.

## 7. Merkezi kategori otoritesi ve Kuyumcu sınırı

§13 seçim sihirbazı merkezi KodPazar süper yöneticisinin yetkisindedir. Kuyumcu yalnız atanmış kuyumculuk kapsamı ile zorunlu üst yol/nitelik/varyasyon/değer projeksiyonunu alır. Üst kategori yolunun gelmesi seçilmemiş kardeş veya başka sektör yayın izni vermez. Profil/arama/sayfalama/alt ağaç/istisna işlemleri izin kapsamını genişletemez; önizleme ve onay aynı sürüme aittir. Yeni çocuk kategori kendiliğinden onaylanmaz.

Hedefe özel idempotent aktarım, partial retry, cancel ve geçmiş koruması gerekir. Yerel kategori görsel/SEO/slug/menü/vitrin alanları merkezce ezilmez. Merkez kesintisinde son doğrulanmış yerel ağaç okunabilir; yeni dağıtım ve yayın yetkisi bekler. Kategori/tarife ataması stok tahsisi, satıcı onayı veya kesin komisyon oranı değildir. Mevcut çok seviyeli tarife/ancestor/cycle/overlap negatifleri korunur. Bu dilim merkezi sihirbazı veya Hub dağıtım servisini geliştirmez; Kuyumcu sözleşme/izolasyon sınırını tanımlar.

## 8. Yerel donanım ve belirsiz mali sonuç

Ortak sürümlü cihaz SDK sözleşmesi KodPazar programındadır; fiziksel yürütücü Kuyumcu Windows uygulamasında yereldir. Fiziksel POS işlemi gereksiz Hub bağımlılığına sokulmaz. Tenant/branch/device bağlama, açık eşleştirme onayı, minimum izin, imzalı sürücü/adapter, güvenli update/rollback ve ayrı denetim izi gerekir. Envanterde marka/model/firmware/driver/Windows sürümü/bağlantı/protokol/sertifika/üretici veya servis izni/test kanıtı ayrı alanlardır. Envanter kaydı, bağlantı testi veya firmware metni gerçek mali uygunluk kabulü değildir.

Mali işlem sonucu belirsizse durum **unknown / inquiry pending** kalır. Yeni tahsilat veya fiş düzenleme otomatik tekrar edilmez. Yetkili sorgu kanıtı aynı tenant, cihaz, orijinal işlem, tutar/birim ve sürüme bağlı olmalıdır. “Gerçekleşti” sonucu mevcut işlemi uzlaştırır; “belirsiz/bağlantı yok” yeni tekrar hakkı vermez. Doğrulanmış “gerçekleşmedi” sonucu dahi en fazla bir kontrollü tekrar iznine dönüşür; sorgu veya kanıt replay'i tüketilmiş hakkı yenileyemez. Tekrar hakkının tüketimi ve kalıcı mali durum aynı yerel transaction içindedir. Crash/reopen sonrasında unknown veya tüketilmiş izin korunur.

İptal/iade, karma ödeme, fiş/fatura, gün sonu, kesinti/elektrik kaybı/reboot/duplicate, stok-kasa-banka mutabakatı gerçek cihaz ve yetkili protokol ile planlı kabulde sınanır. GİB/model/firmware onayı, üretici lisansı ve uygulama entegrasyon onayı ayrı kanıttır. Ticari/hassas terazide stabil ölçüm, kalibrasyon ve yasal metroloji ayrı doğrulanır. Sentetik sorgu yanıtı gerçek ÖKC/POS tahsilatı veya yasal belge değildir; PAN/CVV tutulmaz.

## 9. Tehditler ve kabul izi

| İz | Negatif/pozitif kanıt | Bu dilim ve kalan kapı |
|---|---|---|
| SM-AUTH | Üç yol; yanlış tenant/actor/device/sector/connection/target/capability; iptal edilen yetki | Aday sözleşme ve yerel prototip; gerçek binding/Hub E2E 12/51 |
| SM-PREVIEW | İmzalı bağlam, hash/mapping/source version değişikliği, stale onay ve replay | Sentetik anahtarlı fixture; gerçek kimlik/anahtar yönetimi açık |
| SM-DATA | Exact decimal/birim, kaynak kimliği, hatalı kayıt karantinası, tarihsel etkilerin ayrımı | Temsilî sentetik veri; tüm domain ve kaynak mutabakatı 17–26/49–50 |
| SM-PRIVACY | Public/commerce/admin erişim ret, explicit minimal projection, secret/PII redaction | İzole DB/SQLCipher kanıtı; bağımsız güvenlik ve gerçek uygulama E2E açık |
| SM-ATOMIC | Checkpoint/replay/conflict/crash rollback, eşzamanlı source-writer cutover | Gerçek izole MariaDB transaction; gerçek iki sistem cutover/pilot açık |
| SM-FILE | CSV formula, XML XXE, archive bomb, SQL injection, SSRF, path traversal | Güvenli bounded reader sözleşmesi; her format parser/modülünün gerçek negatif testleri ayrıca gerekir |
| SM-DEVICE | Yerel şifreli kanıt, farklı cihaz/işlem ret, unknown inquiry/retry tüketimi/reopen | Gerçek SQLCipher üzerinde sentetik cihaz durumu; fiziksel cihaz/GİB/servis/Windows matrisi açık |
| SM-CATALOG | Yetkili sektör/hedef, versioned scope, yerel sunum ve geçmiş koruma | Mevcut tarife regresyonları ve sözleşme; merkezi sihirbaz/dağıtım/Hub gerçek E2E açık |

Çalıştırılmış testlerin gerçek sayısı, runner/engine, SHA ve CI URL'leri `../TEST-RESULTS.md` içindedir. Tasarım tablosu PASS kaydı değildir. Mevcut 154 MariaDB ve 111 Windows PASS eski `5d8b6c…` başlangıç head'inin tarihsel kanıtıdır; Windows tekrarları farklı senaryo sayısı değildir. Yeni head kendi checkout ve loglarıyla doğrulanır. Başarılı prototip CI tek başına 06'yı kapatmaz.

## 10. Sabit plan ve açık bağımlılıklar

Kuyumcu 06/12 sözleşme/API; 12–14 katalog/veri; 15 kaynak bağımsız satıcı politikası; 17–26 gram/ayar/has/emanet/hurda/stok/cari/finans; 27–38 WPF/yerel cihaz; 49 kapsamlı migration/export; 50 tarihsel mali belge; 51 gerçek Hub; 55–60 güvenlik, pilot ve kabul. Mevcut oturumlar yeniden numaralanmaz, 06 yerine 07 açılmaz.

**15 Core + 8 Hub + 80 Pazardayız + 60 Kuyumcu = 163 ana oturum; 867 tahmini toplam program ve 704 ek tahmin korunur.** Master §16'daki eski 857/HD154 hesabı, aynı maddenin HD001–164 düzeltmesiyle okunur. Araştırma adayı/erişilemeyen sağlayıcı veya cihaz gerekli olduğunda BLOCKED kalır; sahte tamamlandı olmaz. IA01–15 izin/ürün/sürüm/capability/kod/gizlilik/dönüşüm/stok/sipariş/finans/migration/kesinti/izolasyon/gerçek test/exact-head CI/pilot kabulü her gerçek sağlayıcı ve cihaz için uygulanır.

Tam ERD/API domain incelemesi ve eksik fiziksel eşleme, gerçek signed evidence ve dinamik signed-close hizmeti, gerçek cihaz reboot/uzak destek, immutable offsite/KMS/key custody/ölçülen DR RPO-RTO, Hub/Google/sağlayıcı, hukuk ve pilot kapıları açık kalır. Yalnız Kuyumcu çalışma dalı; main merge, deploy, force push, diğer depo değişikliği, canlı sağlayıcı/cihaz aktivasyonu ve ücretli işlem yok. Sonraki üçlü proje **KodPazar Core 15/15**; Hub 01/08 geliştirmesi açılmaz.
