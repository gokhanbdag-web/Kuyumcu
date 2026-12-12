# 01/60 — şartname denetimi (2026-12-12)
Denetim tabanı: 3882e0d0cb00923af25d0290590f9bf59f02743e; PR #1; 35 değişiklik dosyası. Tam PR patch, anayasa, 60 satırlı plan, çalışma talimatları ve konu şartnameleri karşılaştırıldı. Önceki head Push ve PR 2/2 başarılı. Kullanıcının bu turdaki nihai denetim talimatı teknik doküman incelemesini kapsar; yeni ticari karar, tasarım onayı veya üçüncü taraf onayı varsayılmadı.

| Karar | Kaynak şartname | Denetim |
|---|---|---|
| K01 aracılık, platform stok tutmaz | BUSINESS-MODEL, MARKETPLACE-SPECIFICATION | Uyumlu |
| K02 ücretsiz ERP/POS, üyelik, güncelleme, entegrasyon; altyapı maliyeti kısıtı yok | BUSINESS-MODEL, ERP-SPECIFICATION | Uyumlu; açık ücretsiz kapsam netleştirildi |
| K03 sadece platform satış komisyonu, fiziki/harici işlem özel | DATA-ISOLATION, FINANCIAL-RULES | Uyumlu; finansal/telemetri ayrımı korunur |
| K04 satışa hazır ürün zorunlu yayın, istisna sadece satış dışı kayıtlar | SYNC-PROTOCOL, ERP-SPECIFICATION | Offline tahsis ve yayın iptali sınırı açık; hukuki inceleme blokajı |
| K05 tek stok, yükseliş koruması, satıcı bağımsız fiyat | PRICING-ENGINE, DATABASE | Kur ekranı ile korumalı satış fiyatı ayrımı eklendi |
| K06 açık isim, lokasyon rehberi yok, yasal istisna | ANTI-BYPASS, MARKETPLACE-SPECIFICATION | Uyumlu |
| K07 Windows-only satıcı yönetimi | DESKTOP-SPECIFICATION, SCREEN-INVENTORY | Mobil müşteri ile satıcı mobil ayrımı korunur |
| K08 PHP 8.5 MariaDB 10.11.19, SQLite, Redis opsiyonel | TECHNOLOGY-STACK, ARCHITECTURE | Uyumlu; gerçek web SAPI ve paket testi sonraki aşamada |
| K09 özgün zarif tasarım ve BiSarraf paritesi | DESIGN-SYSTEM, COMPETITOR-ANALYSIS | Tasarım onayı yok; ayrıntılı parite genişletildi |
| K10 platform dışı yönlendirme önleme ve yasal istisna | ANTI-BYPASS | Uyumlu |
| K11 geri döndürülebilirlik, bağımsız yedek | DISASTER-RECOVERY | Uyumlu; gerçek tatbikat şart |
| K12 bağımsız onaylı teknik destek, arka kapı yok | REMOTE-SUPPORT, SECURITY | Uyumlu; protokol ve gerçek test açık |
| K13 60 sabit, hazırlık onaysız üretim yok | DEVELOPMENT-PLAN, AGENTS, SESSION-HANDOFF | Uyumlu |

Eksik/iyileştirme: belge indeksi ve karar izlenebilirliği; rakip özelliklerinin kaynak ve kabul senaryosu düzeyinde ayrıştırılması; sarrafiye ürün türleri; çok kalemli takas ve ayni ödeme; sadakat, fiyat panosu, üretim reçetesi, banka hareketi eşleştirme; gerçek sektör doğrulama protokolü; eski CI'nin yeni belgeleri kapsamaması. Bu tur bunları mevcut plan içinde şartnameye işler. Üretim yeteneği doğrulanmadı.
Açık kapılar: 02 kapsam ve güncel head CI (rakip demo/uzman şartı açık kullanıcı kararıyla kaldırıldı); 03–05 kullanıcı görsel kabulü; 06 teknik prototip, ERD ve API; hukuk, ödeme, kargo, gerçek cihaz ve canlı kur doğrulaması ilgili oturumlarda. Bu belge kabul koşullarını gevşetmez.
01 teknik doküman denetimi tamamlanmıştır; kapanış yalnız bu değişikliklerin güncel head Push/PR başarılı olduğunda geçerlidir. Bu kayıt kullanıcıya ait yeni imza/onay iddiası değildir.

12 Aralık 2026 güncel karar: ilgili rakip beyanları bağlayıcı rekabetçi kapsam; 02 için rakip işlem/uzman kanıtı zorunlu değil. Kendi ürünümüzün gerçek testleri, pilot ve nihai kabul korunur. 95 madde ve 60 oturum sabit.
