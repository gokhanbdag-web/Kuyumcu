# KodPazar + Kuyumcular Çarşısı — 6 Ocak 2027 teslimat kritik yolu

Tarih: 30 Aralık 2026  
Kullanıcı kararı: Bir haftalık hedef yalnızca KodPazar ve Kuyumcular Çarşısı'dır. Pazardayız bu hedefin dışındadır.

## Bu belgenin yetkisi ve sınırı

Bu, sabit 852 ortak planını veya Kuyumcu'nun sabit 60 oturumunu yeniden numaralandırmaz. K01–K14, F01–F27, B/W/C/D/V, KI/UH/UX, G01–G12 ve 60/60 kabul şartlarını silmez, gevşetmez veya tamamlandı saymaz. Bir haftalık hedefi mevcut oturumların tek teslimat paketleri halinde yürütülmesi için operasyonel kritik yol olarak tanımlar. Bir oturumun kod, test, düzeltme, inceleme ve handoff işleri aynı paket içindedir; yapay alt oturum açılmaz.

**6 Ocak hedefi bir teslimat hedefidir, başarı garantisi değildir.** Mevcut Main kaynak envanteri, eksik ürün modülleri ve bağımsız dış kabul kapıları nedeniyle mevcut tam kapsamın bu tarihte tamamlanacağı henüz kanıtlanmış değildir. Kapsamı yetişmiş gibi göstermek veya dış kanıtları sentetik testle ikame etmek yasaktır.

## Sabit kaynak başlangıçları

- KodPazar Main: `d44d7411ca650f1b660d3b3725889a256beb04d9`; PR #36 docs-only merge; Main CI run `52791659391`, 18/18 başarılı, 18 ham log exact-merge SHA ile doğrulandı.
- Kuyumcu Main: `bf594543abacee958a51378fcb1cd0d6ae541ca6`; PR #16 docs-only merge; Main CI runları 5/5 başarılı, beş ham log exact-merge SHA ile doğrulandı. K13 katalog kabulü korunur; K06 açık ve PR #17 üzerinde v0.2.9 tasarım uzlaştırması sürüyor.
- Kuyumcu Main kaynak ağacında 166 dosya; 53 PHP ve 14 SQL. `index.php` JSON API giriş noktasıdır. Mevcut `WindowsProbe.csproj` bir CI prototipidir, dağıtılabilir ERP/POS istemcisi değildir.
- Kuyumcu sabit 60 oturum planında K06 teknik tasarım kabulü açık, K07 henüz başlamamıştır. Planın kendi kuralı gereği K06 kabul edilmeden üretim geliştirme oturumları başlatılamaz.

## Bir haftalık kritik yol

| Gün | Tek teslimat paketi | Tamamlanma kanıtı |
|---|---|---|
| 30 Aralık | Ortak mimari ve K06 tasarım kapanışı | A01–A13, I02, ERD, OpenAPI, finans/cihaz/kaynak geçişi semantik uzlaştırması; exact-head Push/PR; açık kullanıcı mimari kabulü |
| 31 Aralık | KodPazar mevcut Hub ve 028 iç kaynak eksikleri | Kaynak/tenant/izin sınırları, gerçek uygulama bağlantısı, olay/tekrar/mutabakat, yönetim ve işletim; mevcut H08 tekrar yazılmaz |
| 1 Ocak | Kuyumcu PHP Core ve veri modeli | Kurulabilir PHP 8.5/MariaDB, migration/rollback, kimlik/rol/şube/depo, katalog/ürün/varyasyon |
| 2 Ocak | Kuyumcu kuyumcu ERP çekirdeği | Has/ayar/milyem/karat/gram, fiyat/işçilik, tekil stok, transfer, cari, emanet, kasa ve atomik satış |
| 3 Ocak | Kuyumcu Windows ERP/POS | Gerçek WPF uygulaması, SQLCipher/DPAPI, offline tahsis ve senkronizasyon, installer/update/rollback |
| 4 Ocak | Kuyumcu web pazaryeri | Müşteri/satıcı, ürün arama, sepet/rezervasyon, sipariş, ödeme/komisyon/hakediş, teslimat/iade |
| 5 Ocak | KodPazar–Kuyumcu uçtan uca entegrasyon ve güvenlik | Tek Hub rotası, katalog/tarife projeksiyonu, stok/fiyat/sipariş olayları, replay/idempotency, izolasyon ve mutabakat |
| 6 Ocak | Bütünleşik kabul ve sürümleme | Temiz kurulum, tüm ilgili regresyonlar, gerçek Windows paket testi, backup/restore/rollback, exact-head CI, imzalı release ve kabul dosyaları |

## Blokajlar ve dış bağımlılıklar

Aşağıdakiler CI veya mock ile tamamlandı sayılamaz:

1. K06 teknik tasarımın tam semantik ve kullanıcı kabulü.
2. KodPazar 028 bağımsız güvenlik değerlendirmesi ve retest.
3. Bağımsız immutable off-site DR, anahtar emaneti, restore tatbikatı ve ölçülmüş RPO/RTO.
4. Gerçek sağlayıcı yetkisi/sandbox, imzalı istek/yanıt, webhook replay, provider readback.
5. İmzalı ve gerçek cihazlarda kurulup test edilmiş Windows ERP/POS pilotu.
6. Gerçek kuyumcu pilotu, ödeme/kargo/mali cihaz ve hukuki/mali doğrulamalar.
7. Production-like cutover, rollback, izleme, on-call ve operasyon onayı.

Bu kapıların sahibi/katılımcısı ve kanıtı yoksa durumları BLOCKED kalır. Bu, iç kaynak geliştirmesini durdurmak için gerekçe değildir; ancak nihai üretim kabulü yerine de geçmez.

## İlk gün zorunlu karar kapısı

K06 açıkken 07–60 üretim koduna geçiş yapılamaz. İlk teslimat K06 tasarım uzlaştırmasını kapatmak ve kullanıcıya açık mimari kabulünü sunmaktır. Bu kabul, kullanıcı adına varsayılamaz. K06 kapanmadan Kuyumcu üretim oturumlarına başlandığı iddia edilmez.

## Günlük yönetim

- Her gün tek bir bütün teslimat raporu; alt oturum yok.
- CI yalnızca yeni kaynak head için bir kez çalıştırılır; başarısızlık aynı teslimat paketinde düzeltilir.
- Önceki kabul edilmiş kaynak tekrar geliştirilmez; yalnız regression kanıtı gerekirse test edilir.
- Main merge yalnız exact-head tüm zorunlu PR/Push kontrolleri başarılı ve kabul kriterleri sağlanmışsa.
- Her merge sonrası Main CI ve handoff aynı paket içinde tamamlanır.
- Production deploy, canlı provider aktivasyonu veya production DB değişikliği ayrı açık yetki ve gerçek kanıt gerektirir.

## Şu anki gerçek karar

Bu plan iki ürünün bir haftada tamamlanması için en kısa kritik yolu tarif eder; fakat mevcut kaynak durumunda 3–6 Ocak aralığına sığması kanıtlanmış değildir. Özellikle Kuyumcu'nun gerçek ERP, WPF POS ve web pazaryeri henüz mevcut kaynak ağacında tam ürün olarak bulunmamaktadır. Bu nedenle 6 Ocak hedefi korunur, fakat tam kapsamın yetiştiği ancak gerçek kod, test, paket ve dış kabul kanıtlarıyla söylenebilir.
