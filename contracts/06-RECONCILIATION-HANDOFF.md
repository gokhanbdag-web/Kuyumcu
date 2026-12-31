## 30.12.2026 — güncel yetkili devam kaydı

Kullanıcının 30 Aralık tarihli bir haftalık teslimat kararıyla bu operasyonel hedefte yalnız KodPazar + Kuyumcular Çarşısı yürütülür; Pazardayız hariçtir. Sabit 852 ortak planı, Kuyumcu 60 oturumunu ve eski kabul şartlarını değiştirmez. Bu hafta için [ONE-WEEK-DELIVERY-CRITICAL-PATH.md](../ONE-WEEK-DELIVERY-CRITICAL-PATH.md) sırası geçerlidir; aşağıdaki 13 Aralık tarihli “Next ONLY Core C15-B” ve ardından Pazardayız P07 yönlendirmesi tarihsel kayıttır, bugünkü operasyon sırası değildir.

Kuyumcu Main bf594543abacee958a51378fcb1cd0d6ae541ca6; PR #16 docs-only merge sonrası Main CI 5/5 exact-head raw logs. K06 çalışma [PR #17](https://github.com/gokhanbdag-web/Kuyumcu/pull/17) açık; v0.2.9 model 176/1.204/372/107/63/456; OpenAPI 115/124; I02 176 tablo + 115 operation trace. source_sync → api_continuous MariaDB fixture trigger ve probe eklendi. Exact-head Push/PR CI 8/8 başarılı; Main CI PR merge edilmediği için henüz çalışmadı. K06 mimari kabulü açık. K06 accepted=false, kullanıcı mimari kabulü açık, K07 başlamadı. Tam semantik/gerçek provider/cihaz/source cutover/DR/pilot kanıtı yok.

KodPazar Main d44d7411ca650f1b660d3b3725889a256beb04d9; PR #36 docs-only merge sonrası Main CI 18/18, 18 ham log exact SHA ile doğrulandı. Ürün kapsamının tamamlandığı iddia edilmez.

Bu kayıt K06'nın kabulü veya K07 yetkisi değildir. Sadece bu haftanın operasyon sırasını ve güncel kanıtı sabitler.

# 06/60 — güncel CI düzeltmesi ve birleşim sınırı

## 13.12.2026 — K06/60 devam, Master v1.8 / v0.2.7 remote-based proof
Yetkili PR1 preparation/master-specification, başlangıç 28ed973a499f45577e4fc3b8038b1194d896108c; main 8ef00fdd47d46a920fb432485ee8370636359144 sabit. Üç ortak docs head af69cc34/7499c19a/bc2e0019, eşit Master 5e64c6f47b4c22ee9421e1a937b37620a8221287 ve plan a006f53dd510c330bc1173154c3f90a0e9b6cf5e. Önceki dört ham log exact-source 4/4: Push spec49158314503/151220983379, PR spec49158318355/151220996201 (event SHA 2d4747fa… actual 28ed973), teknik Push49158314489/151220983405 MariaDB389 ve /151220983724 Windows405 çıktı/143 farklı; 532 farklı, 794 teknik çıktı, iki spec98 tekrar. Önceki 01–05 kabul korunur.
A01–A13 [finite review v0.2.7](https://github.com/gokhanbdag-web/Kuyumcu/blob/preparation/master-specification/contracts/06-FINITE-DESIGN-REVIEW-V027.md), [I02 current inventory](https://github.com/gokhanbdag-web/Kuyumcu/blob/preparation/master-specification/contracts/06-I02-current-inventory.json). 86 kaynak blob, 174 tablo/1184 kolon/362 FK/96 unique/447 indeks/60 CHECK, 115 API/114 schema aynen. Fiziksel import_source_identity PK mağaza kapsamı eksik; import_row CHECK quarantine ile target ve belirsiz result vocabulary'yi tam engellemiyor; tam model/API uzlaştırması açık. Yeni 10 MariaDB fixture assertion, aynı source version upgrade/approval/stale grant, replay, checkpoint, quarantine fault-injection apply/reconcile/cutover ve etkisizlik. Önceki testler korunur, test-only stage param default 0; model/DDL/OpenAPI/workflow değişmez. Cutover negatifinde freeze henüz yok, quarantine tek engel kanıtı değil. Actual new CI pending, no local execution claimed. Tariff current-policy/quote/immutable snapshot, signed close and latest fiscal proof consumption by operation/attempt, typed API and full model/native reconciliation remain open; I02 full semantic audit separate. No K07, no production/provider/device/legal/pilot acceptance. 36-file old tree 6fc98a56… 404, scratch unavailable, search found memory notes only; no fabricated/recovered bytes or merge. Retain old manifest SHA256 d2cf08a15bfada89a732c7213e1bcd98f599527333f90351abbdf1bd64f973f2.
Core PR8 15e248b5da0f86579faf9fea6392888fa0676f64 12/36 (Push6/18 PR6/18 metadata; 24 fail). B01 test fixture omitted required description SQLSTATE1364 job151225004398; repair only authorized next Core turn, C15-A accepted at 285e3b0 remains. Hub PR9 19d61eb3 0/8; Pazardayız d58eccf5f75dbdfe7fe0b39ad4465a13f169ec02 4/4 exact logs verified, both spec jobs 10+11+10 P07 tests and AC06 regressions, AC07 still open. 25 historical +1/852 new =26/877, 851 new remaining; 867 historical, common plan unchanged. No changes to 60/95, K/F/KI/UH/UX/G/HD, free policy, Zümrüt, or legal gates.
Next ONLY KodPazar C15-B: verify live Master v1.8, exact-head, repair B01 required description using schema-aware fixture, preserve all six new checks and old tests, then B01–08 finite scope and own 36/36 logs; no C15-C acceptance before B gates, no Hub writes/implementation. Then Pazardayız P07 open and then K06 open. Only respective authorized branch, no main merge/deploy/force/other repo write. New own head and CI status in PR1, no previous success inherited.

> Earlier records below are historical; current PR1 exact-source evidence controls.

13 Aralık 2026. Bu kayıt yalnız Kuyumcu PR #1 / preparation/master-specification içindir. 01–05 kabulü korunur; 06 açık, 07 başlamadı.

## Doğrulanmış kaynak değişimi

Bu çalışma 4aabf86355d4f1aa19f07aff3365f9300bc0768d üzerinden başladı. Çalışma sırasında GitHub dalı b8c0456c96f5d8d68454f7a4efb62a01d819b2ac, 20a8aa53d8a4566f7ce5b4741baaccaa253fe377 ve 4bc527bf8b2338a6e7cd0ce5561cf2dc307d18e4 başlarına ilerledi. Bu kayıt bu commit'leri kendi gönderdiği değişiklikler olarak göstermez. Güncel düzeltmenin ebeveyni 4bc527bf…; eski yerel kaynak onun yerine yazılmadı. Main 8ef00fdd47d46a920fb432485ee8370636359144 değişmedi.

Mevcut remote model 174 tablo /1184 kolon /362 FK /96 unique /447 explicit indeks /60 check ve 115 API /114 şemadır. Bu dar CI düzeltmesi model, OpenAPI, önceki testler ve kabul kapılarını değiştirmez.

## Gerçek hata ve düzeltme

4bc527bf kaynaklı teknik run [49157639172](https://github.com/gokhanbdag-web/Kuyumcu/actions/runs/49157639172), MariaDB job [151218790741](https://github.com/gokhanbdag-web/Kuyumcu/actions/runs/49157639172/job/151218790741), actual checkout 4bc527bf8b2338a6e7cd0ce5561cf2dc307d18e4: önceki 375 PASS tamamlandı; model_v026_probe ilk kontrolde başarısız oldu. Başka şubedeki cihazı denemeden önce inquiry çocukları eklenmişti. UPDATE hedef operation→device FK'sinden 1452 almak yerine önce mevcut inquiry→operation bağından 1451 aldı.

İki operation negatif kontrolü inquiry oluşturulmadan önce çalışır; her biri yine 1452 ister ve ayrıca beklenen fk_fiscal_operation_context_1 / _3 adını doğrular. Inquiry kayıtları aynı değerlerle daha sonra eklenir. Ayrı yeni kontrol, inquiry bulunan operation tutarının değiştirilmesini 1451 ve tam fk_fiscal_inquiry_evidence_0 adıyla reddeder. Bütün eski 13 davranış kontrolü korunur; toplam 14 olur. 1451 genel başarılı alternatif yapılmadı. Mevcut başarısız hata kaydı başarı diye yeniden adlandırılmaz.

İki workflow'a yalnız GitHub event SHA logu eklenir; expected/actual source head eşitliği ve tüm eski job/step/testler korunur. Run head_sha, github.sha ve actual checkout ayrı okunur. Yeni commit'in dört işi tamamlanmadan CI success veya 06 kabulü yoktur. Dosya kendi gelecekteki SHA'sını tahmin etmez; son head ve dört gerçek job/log sonucu [PR #1](https://github.com/gokhanbdag-web/Kuyumcu/pull/1) kaydında tamamlanır.

## Gönderilmemiş yerel paket ayrı tutulur

Bağlantı kesilmeden önce /workspace/scratch/f1165810b6ad/Kuyumcu içinde 4aabf863 tabanlı 36 dosyalık aday hazırlandı; yerel staged tree 6fc98a561902a2529cd4d30df0a1a94d95ff24fd, taşıma manifesti SHA256 d2cf08a15bfada89a732c7213e1bcd98f599527333f90351abbdf1bd64f973f2. Bu ağaç GitHub'da bulunamadı; remote kabulü veya yeni commit değildir. Son denemelerde yerel ortam bağlantısı offline/502 olduğu için paket güncel 174 tabloluk kaynakla birleştirilip yeniden çalıştırılamadı. Ortam döndüğünde gerçek dosya bytes/index/hash yeniden denetlenir; reset ile bu çalışma kaybedilmez.

O yerel kaynakta kategori 173, dinamik signed-close 57, model 268, Linux .NET/SQLCipher 98+78=176 kontrolü ve Windows cross-build doğrulandı. Bunlar mevcut remote head'in testleri, native Windows çalışması veya üretim kabulü değildir. Windows DynamicClose ekinin 78 kontrolü henüz GitHub CI'a gönderilmemiştir.

Birleşimin sonlu açık listesi:
1. Güncel remote ilave tabloları, source grant/right, mali evidence, tarife currency bağı ve yeni probelar korunarak model/API üç yönlü uzlaştırılır; aday sürümler aynı adla aynı içerikmiş gibi gösterilmez.
2. Legacy quarantine ile yerel quarantined alias'ı açıkça eşlenir. Accepted/applied/duplicate hedef şartı korunur; karantina için sahte hedef yaratılmaz.
3. Stable source identity tenant/store/source-instance/data-group/source-key bağını korur. Source version admission/preview/approval bağlamındadır; yalnız sürüm yükselmesi aynı geçmiş kayda ikinci iş etkisi vermez.
4. Karantina inceleme kararı, çözülmemiş satır varken apply/reconcile/cutover kapısını açmaz. Eski Python/SQL/SQLCipher negatifleri gevşetilmez.
5. Current authority, scope/epoch/revoke ve değişmez tarihsel snapshot aynı sahiplik modeliyle eşlenir. Kategori P-256 admission/quote/snapshot yarışları ile migration yarışı ayrı kanıttır. Signed-close güncel trust, journal kilidi ve atomik stok/receipt/outbox yeniden doğrulanır.
6. Birleşmiş kaynak gerçek MariaDB/Windows ve kendi exact-head Push/PR işlerinde sınanır; ardından ayrı kullanıcı mimari kabulü sunulur. Bu birleşim yapılmadan “yalnız kullanıcı onayı kaldı” denmez.

## Master ve program çelişkisi

Üç ortak Master güncel v1.7: 59.941 UTF-8 byte, blob 586aad1768c448fe0290c40896836930207ba3f1, SHA256 9b6930e33eeef5a41514980aaafd5d33d05a5813cb3536feb296f7cd84dd3eed; üç içerik eşittir. Önceki v1.6'dan fark sürüm satırı ve yeni madde17'dir. Üç ortak plan blob a006f53dd510c330bc1173154c3f90a0e9b6cf5e, SHA256 eabe2523a13611bab4b42fef2713da5098db176975b30ebdcbc30efd81135229, 4.441 byte; bu Excel'in 852 satırının tamamı değildir.

Bu konuşmanın açık talimatı 163 ana /867 tahmini programı korur; yeni depo madde17'si 877 toplam /852 kalan ve ek Core/POS paketleri bildirir. Bu commit hiçbir planı yeniden yazmaz, 877 veya ek kapsamı kendiliğinden yetkilendirmez. Çelişki kullanıcı açıklamasına sunulmuştur. 163 eski ana kimlik, 60 Kuyumcu, HD001–164, bütün K/F/95/KI/UH/UX/G ve tasarım/platform şartları korunur.

## Güncel diğer proje referansları

- Core PR8 285e3b03080a62ed9fedf0b97969f4eb5c2b391b: Push49156530228 + PR49156535260, 36/36 success; 36 tam logda actual source eşit. Core nihai kabul açık. Önceki 35/36 bu head'in sonucu değildir.
- Hub PR9 19d61eb35d3e5e9eea6a50d604cc24f65b973cc5: 0/8; eski PR actual merge1ab2f263bee1fdc4206b77a10d38f036b0fb5fa7. Core kapanmadan Hub uygulaması yok.
- Pazardayız PR1 efb9e00caf9adea1e5373409cb617b597fa87fc0: Push49157016565 + PR49157020572 actual-source4/4; iki spec işinde önceki10+yeni11 Python testi. 01–06 kabul, AC07 açık, 08 başlamadı. Yeni efb9 ekranlarının tamamı incelenmiş sayılmaz.
- Kuyumcu 01–05 kabul,06 açık; bu dosyanın kendi son head CI'ı PR1'de ayrıca doğrulanır.

Gerçek cihaz/model/firmware/driver/üretici/GİB, provider, gerçek reboot/uzak destek, offsite/KMS/key custody/ölçülen DR/RPO/RTO, hukuk/pilot/üretim kapıları kendi sahip oturumlarında açıktır. Fixture veya geçici CI imzası bunları kapatmaz. Ücretsiz ERP/POS/entegrasyon, fiziksel/harici satışta sıfır bizim komisyonumuz, özel ERP verisinin yerel kalması ve tek Hub/tek stok yazarı korunur. Pazardayız D22–D24 Kuyumcu'ya aktarılmaz.

Yalnız Kuyumcu yetkili dalında normal commit. Main merge/deploy/force push, diğer repo/dal değişikliği, canlı sağlayıcı/cihaz/katalog/Hub aktivasyonu, gerçek ödeme veya ücretli işlem yok. Sıradaki proje kullanıcı geçişiyle güncel açık KodPazar Core15; otomatik başlanmaz.
