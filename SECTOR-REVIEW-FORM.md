# 02/60 — sektör doğrulama tutanağı (boş, doldurulmamış)
Bu form kamuya açık depoda yalnız sentetik/anonim veri ile doldurulabilir. İsim, telefon, gerçek müşteri, kimlik, mali veri, hesap anahtarı veya rakip özel ekranı yok. Dış uzman/demoya erişim izni gerekir. Görüşme veya test henüz gerçekleşmedi.

Tarih:
Kanıt türü: izinli demo / gerçek uzman
Anonim rol: perakende / imalat / pırlanta / toptan / mali müşavir
İzin veya kanıt referansı (özel veri yok):
Sonuç: AÇIK

| Kontrol | İlgili gereksinim | Girdi/örnek | Gözlem | Düzeltme/karar |
|---|---|---|---|---|
| Açılış, stok ve kasa | W01,W11,W13,D10 | | AÇIK | |
| Sarrafiye, ayar, taş, işçilik | W02–W04,V01–V04 | | AÇIK | |
| Karma ödeme, takas, hurda | W05,W06,C02,D03 | | AÇIK | |
| Cari ve emanet | W07,W08,V08 | | AÇIK | |
| Rafineri ve üretim | W09,W10,C03–C07 | | AÇIK | |
| Kur koruması, kapora | W17,V06,D04 | | AÇIK | |
| Banka, belge, muhasebe | W12,W19,C09–C12,D05 | | AÇIK | |
| Online sipariş, stok ve offline | W14,W15,V07,C16–C19 | | AÇIK | |
| Cihaz ve geçiş | W16,W21,C08,D06,D07 | | AÇIK | |
| Satıcı doğrulama ve satış sonrası | D01,D02,D09,W20 | | AÇIK | |
| Destek, kurtarma ve eğitim | W18,D08,C27 | | AÇIK | |

Her satır için kanıt türü, görülen davranış, beklenen davranış ve varsa fark. Demo özellikleri yalnız demo için kanıt; gerçek ERP/POS üretim kabulü ayrı. Eksik alanı doğrulanmış gibi işaretleme. Tutanak isteğe bağlı rakip/uzman gözlemi için boş bırakılmıştır; 02 kapanışını engellemez. Kendi ürün pilotu ve kabulü ayrı zorunludur.

## 12 Aralık 2026 — güncel bağlayıcı karar
2026-12-12 — bağlayıcı kullanıcı kararı: Rakiplerin beyan ettiği ilgili, proje anayasasıyla uyumlu işlevler, gerçekten çalışıp çalışmadıklarından bağımsız olarak Kuyumcu rekabetçi gereksinimidir. Rakip demo/uzman kanıtı 02 kapanış şartı değildir; kaynak beyanı gerçek işlem kanıtı olarak etiketlenmez. Kendi ürünümüzün gerçek testleri, hukuk/sağlayıcı/cihaz doğrulaması, 59 pilot ve 60 nihai kabul aynen zorunlu. W01–W21, B01–B26, C01–C30, D01–D10, V01–V08 (95 madde), K01–K14, F01–F27, KI01–KI10, UH01–UH16, UX01–UX08 ve 60 oturum korunur. Kuyumcu penceresi yalnız Kuyumcu yazar; KodPazar/Hub/SDK/adapter geliştirmesi yalnız ayrı KodPazar penceresinde, burada salt okunur. 02 kapsam kabulü tamam; resmi kapanış bu değişikliğin head Push/PR CI 2/2 sonucuna bağlı; 03 marka görsel onayı bekler.
