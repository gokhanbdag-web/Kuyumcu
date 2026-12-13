# Sabit 60 oturum
Önceki 25/30 planları geçersiz. Oturum sayısı sabit; açık koşullar aynı numarada giderilir. Tasarım, bağımsız denetim, gerçek sağlayıcı ve pilot onayı beklerse oturum açık kalır. Üretim kodu 06 kapanmadan yok.

## 01–06: Hazırlık
| Oturum | Kapsam |
|---|---|
| 01/60 | Proje anayasası, belgeler, handoff |
| 02/60 | BiSarraf/rekabet ve sektör iş akışları |
| 03/60 | Marka, logo, tipografi, tasarım sistemi |
| 04/60 | Müşteri web mobil/masaüstü tasarım kabulü |
| 05/60 | Windows ERP/POS/installer/admin tasarım kabulü |
| 06/60 | Teknik mimari, ERD, tehdit, API, Windows prototip, dağıtık kurtarma ve destek |

## 07–16: PHP Core
| Oturum | Kapsam |
|---|---|
| 07/60 | PHP 8.5, MariaDB, migrasyon |
| 08/60 | Kimlik mimarisi |
| 09/60 | MFA, cihaz, destek kimlik ayrımı |
| 10/60 | Firma/şube/depo/personel izolasyonu |
| 11/60 | Satıcı başvuru/doğrulama |
| 12/60 | REST/OpenAPI/webhook/rate limit |
| 13/60 | Merkezi katalog ve nitelikler |
| 14/60 | Ürün/varyasyon/sertifika/medya |
| 15/60 | Zorunlu yayın/POS yetkisi |
| 16/60 | Admin Core, queue, audit, kurtarma ve destek servisleri |

## 17–26: ERP çekirdeği
| Oturum | Kapsam |
|---|---|
| 17/60 | Has, ayar, milyem, karat, gram |
| 18/60 | İşçilik/maliyet/vergi/marj |
| 19/60 | Canlı kur ve yedek kaynak |
| 20/60 | Sadece yükseliş fiyat motoru |
| 21/60 | Çok birimli tekil stok |
| 22/60 | Transfer/sayım/rezervasyon |
| 23/60 | Cari, emanet, çok birim |
| 24/60 | Kasa/banka/masraf/gün sonu |
| 25/60 | Hurda/takas/rafineri/atölye |
| 26/60 | Raporlar, izolasyon ve ERP kabul |

## 27–38: Windows ERP/POS
| Oturum | Kapsam |
|---|---|
| 27/60 | C# WPF SQLite şifreli mimari, destek bileşeni |
| 28/60 | Özgün masaüstü UI ve kısayol |
| 29/60 | Otomatik bağlantı ve cihaz kaydı |
| 30/60 | Ürün ve zorunlu yayın |
| 31/60 | Stok/şube/depo/sayım |
| 32/60 | Hesaplama ekranları |
| 33/60 | Tezgâh/POS/karma ödeme |
| 34/60 | Cari/kasa/banka/emanet |
| 35/60 | Hurda/rafineri/atölye |
| 36/60 | Offline tahsis, sync, dağıtık kurtarma |
| 37/60 | Terazi/barkod/yazıcı cihazlar |
| 38/60 | İmzalı self-contained EXE, updater, teşhis ve güvenli destek |

## 39–48: Pazaryeri
| Oturum | Kapsam |
|---|---|
| 39/60 | Premium ön yüz, CMS |
| 40/60 | Kategori/arama/filtre/karşılaştırma |
| 41/60 | Ürün/vitrin/sertifika |
| 42/60 | Müşteri hesabı/favori/yorum/soru |
| 43/60 | Çok satıcı sepet/rezervasyon/checkout |
| 44/60 | Ödeme/komisyon/hakediş |
| 45/60 | Sipariş/sigortalı kargo/teslim |
| 46/60 | İptal/iade/uyuşmazlık |
| 47/60 | Mesaj/teklif/OCR/QR/anti-bypass |
| 48/60 | Kampanya/bildirim/SEO ve kabul |

## 49–54: Entegrasyon
| Oturum | Kapsam |
|---|---|
| 49/60 | Excel/XML kayıpsız aktarım/export |
| 50/60 | E-belge/muhasebe/mali cihaz |
| 51/60 | KodPazar ve harici pazaryeri SDK |
| 52/60 | B2B üretici/toptancı |
| 53/60 | AI, analiz, eğitim, satıcı kazanımı |
| 54/60 | Müşteri mobil uygulamalar ve tüm parite doğrulama |

## 55–60: Nihai kabul
| Oturum | Kapsam |
|---|---|
| 55/60 | PHP/C# kaynak ve veri bütünlüğü denetimi |
| 56/60 | Bağımsız pentest, sync/update/support saldırı testleri |
| 57/60 | Yük ve çok cihaz kurtarma testleri |
| 58/60 | Tüm ekran görsel ve erişilebilirlik kabulü |
| 59/60 | Gerçek kuyumcu pilotu ve destek/donanım/ödeme |
| 60/60 | Felaket tatbikatı, nihai kapsam, dağıtım, imzalı EXE ve kabul |

Her oturum için kabul: ilgili özellik ve test kanıtı, son head CI, belge/hand-off, gerekiyorsa gerçek görüntü ve dış onay; 60 nihai RELEASE-CHECKLIST.

## 02 araştırmasından gelen izlenebilir ayrıntılar
B01–B26, W01–W21, V01–V08 ve F20–F26 mevcut oturumlara bağlandı; numara veya faz değişikliği yok. 02 kapsam kabulü SECTOR-VALIDATION.md; head CI ile 03 geçişi. 13/17 sarrafiye/taş; 22/24 açılış/kapanış; 23/33 karma ödeme; 25/35 üretim/rafineri; 19/32/37 fiyat ekranı ve cihaz; 26/34 özel personel/sadakat; 50 banka/e-belge. 54 parite, 59 gerçek pilot.

## Rekabetçi kabul — 60 oturum değişmedi
P01–P25/C01–C30 kaynak/özellik/test planı COMPETITIVE-PARITY.md. 17–26 ve 33–35 üretim/taş/mahsup/cari, 37 RFID/QR/etiket, 49–50 banka ve mevzuat/e-belge, 52 kısmi B2B talep, 53 AI/ücretsiz geçiş eğitim, 54 kapsam ve parite, 59 gerçek pilot, 60 açık kritik/yüksek ilgili parite eksiği olmadan kabul. 02 rakip demo/uzman kanıtı zorunlu değil; head CI ile 03 geçişi.

## İkinci tur araştırma eşleştirmesi
D01–D10 mevcut oturumlara ek kabul ayrıntıları: 11/15 satıcı belge; 17/25/33 hurda; 23/43–46 kapora; 24/34/50 banka-belge; 49/51 kanal ve geçiş; 38/53 eğitim; 22/26/31 kalite; 59/60 doğrulama. 60 numara ve faz korunur. 02 kapsam kabulü tamam, head CI beklenir.

## KodPazar ortak merkez
K14 ve KI01–KI10 mevcut oturumlara bağlandı: 06 sözleşme/mimari, 12 API, 15 yayın, 21–22 tahsis, 27–38 Windows, 51 gerçek bağlantı, 56/57/59/60 güvenlik/yük/pilot/kabul. KodPazar UH01–UH16 ayrı taslak PR #9. 51 uygun KodPazar sürümü ve gerçek sağlayıcıya bağımlı; eksikse açık. 60 sabit; 02 kapsam ve head CI kapısı geçerlidir.

K14/KI/UX kapsamı 06/12/27–38/51/56/59/60 içinde. KodPazar PR #9 önerilen 8 Hub Core oturumu ayrı; Kuyumcu 60 sabit, 02 rakip uzman/demo şartı kaldırıldı. 51 gerçek uyumlu Hub ve provider gerektirir.

## 12 Aralık 2026 — güncel bağlayıcı karar
2026-12-12 — bağlayıcı kullanıcı kararı: Rakiplerin beyan ettiği ilgili, proje anayasasıyla uyumlu işlevler, gerçekten çalışıp çalışmadıklarından bağımsız olarak Kuyumcu rekabetçi gereksinimidir. Rakip demo/uzman kanıtı 02 kapanış şartı değildir; kaynak beyanı gerçek işlem kanıtı olarak etiketlenmez. Kendi ürünümüzün gerçek testleri, hukuk/sağlayıcı/cihaz doğrulaması, 59 pilot ve 60 nihai kabul aynen zorunlu. W01–W21, B01–B26, C01–C30, D01–D10, V01–V08 (95 madde), K01–K14, F01–F27, KI01–KI10, UH01–UH16, UX01–UX08 ve 60 oturum korunur. Kuyumcu penceresi yalnız Kuyumcu yazar; KodPazar/Hub/SDK/adapter geliştirmesi yalnız ayrı KodPazar penceresinde, burada salt okunur. 02 kapsam kabulü tamam; resmi kapanış bu değişikliğin head Push/PR CI 2/2 sonucuna bağlı; 03 marka görsel onayı bekler.

## EKOSİSTEM-01 — son bağlayıcı kullanıcı kararı
[Ortak mimari kararı](ECOSYSTEM-DECISION.md) ve Library /KODPAZAR-EKOSISTEM-ORTAK-KARAR.md önce okunur. ERP/POS ve web pazaryerleri bağımsız; KodPazar Core/Universal Hub kendi ve harici bütün pazaryeri senkronizasyonunun tek vekili. Kendi kanal otomatik app/sector/tenant/mağaza binding, harici kanal isteğe bağlı dinamik credential/OAuth; pazaryerleri birbirine bağlanmaz. ERP özel iş mantığı/tek stok otoritesi ve verileri korunur. Önceki doğrudan rota, sadece harici vekil veya tek ortak iş Core'u yorumları geçersiz. Hub kesintisinde güvenli yerel ERP, online yeni stok onayı/senkronizasyon fail-safe/pending; doğrudan bypass yok. K14/F27/KI/UH/UX kapsamı korunur, çelişen eski rota düzeltildi; KodPazar ve Pazardayız kendi sohbetlerinde uyarlanacak, burada yazılmadı. 01–05 tamam, 06 açık; yeni rota contract ve gerçek E2E kanıtı olmadan 07 yok. 60 plan, tüm özellikler, 95 kabul, tasarım, ücretsiz iş modeli, özel veri, pilot ve testler korunur. Main merge/dağıtım yok. Her devamda ortak kararı uygula, kullanıcıya yeniden açıklatma.

G01–G12: 06 model/contract; 12/13–15 feed/metadata/yayın; 19–20 fiyat geçmişi; 39–42 web SEO ve müşteri bileşenleri; 48 tam sitemap/JSON-LD/fırsat/alarm/SEO analizi; 51 Google sağlayıcı adaptörleri KodPazar gerçek tüketimi; 53/54 analiz/mobil; 56–60 güvenlik/yük/görsel/pilot/kabul. Numara değişmez.

## 13 Aralık 2026 — G01–G12 organik büyüme kapsamı
[SEO, Merchant Center ve organik büyüme şartnamesi](SEO-GROWTH-SPECIFICATION.md) bağlayıcı F12/F16/F17/F27 alt kapsamdır. Google Merchant API, teknik SEO, otomatik sitemap, yapılandırılmış veri, gerçek fiyat geçmişi, fiyat/stok alarmı, paylaşılabilir fırsat kartları, organik trafik ve SEO sağlık paneli, içerik/GEO. EKOSİSTEM-01: Google sağlayıcı API adaptörleri yalnız KodPazar; web SEO ve kamuya açık ticaret verisi Kuyumcu. 95 rekabetçi madde, F01–F27, K01–K14, KI/UH/UX, 60 oturum ve onaylı Zümrüt korunur. G01–G12 PLANLANDI; 06 teknik tasarım uyarlaması açık. Üretim, main merge, dağıtım ve diğer repo değişikliği yok.

## 13.12.2026 — sabit plana EKOSİSTEM-03/04 eşlemesi

60 satırlı ana plan ve kabul sırası değişmez. 06 teknik sözleşme/ERD/tehdit/izole veri prototipi; 12 API/bağlama; 12–14 katalog/veri; 15 kaynak bağımsız satıcı politikası; 17–26 gram/ayar/milyem/has/işçilik/emanet/hurda/stok/cari/finans dönüşümü; 27–38 yerel WPF/okuyucu/şifreli SQLite/cihaz; 49 kapsamlı izinli format/API/DB veri geçişi; 50 tarihsel mali belgeyi yeniden düzenlememe; 51 gerçek Hub/web/harici ERP; 55–60 güvenlik, kurtarma, gerçek kuyumcu ve cihaz pilotu/nihai kabul. Ayrıntı: [06 kaynak, veri geçişi ve yerel donanım sözleşmesi](contracts/06-SOURCE-MIGRATION-HARDWARE.md).

06 uzantısı mevcut physical-model ve OpenAPI'yi değiştirmeden ayrı aday sözleşme ve izole testler ekler. Test geçmesi 06 tam mimari kabulü veya 07 başlangıcı sayılmaz. Ortak 15+8+80+60=163 ana ve düzeltilmiş HD001–164 ile 867 tahmini toplam program korunur. Master §16'daki sağlayıcı/cihaz ve 17 kalıcı plan belgesinin tamamı bu dilimde hazırlanmış sayılmaz; ilgili yetkili sırada izlenir. Sıradaki proje KodPazar Core 15/15; Hub geliştirmesi Core nihai kabulünü bekler.
