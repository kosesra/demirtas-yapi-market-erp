# Vetra ERP — Adım 05: Ürün Demo Videosu (46 sn) & Canlı Sistem Demo Akışı (4 dk 08 sn)

> **Senkronizasyon Notu:** Bu dokümandaki tüm zaman damgaları, gösterilen ekranlar ve seslendirme metinleri teslim edilen nihai MP4 dosyalarıyla (`Vetra_ERP_Urun_Demo_55sn.mp4` ve `Vetra_ERP_Sistem_Demo_5dk.mp4`) ve `05_urun_demo_altyazi.srt` dosyasıyla birebir eşleşmektedir.

---

## Bölüm 1: Ürün Demo Videosu — `Vetra_ERP_Urun_Demo_55sn.mp4` (46 sn, Gerçek Ekranlar)

**Format:** 16:9 HD (`1280×720`, 24 fps, H.264 / AAC 192 kbps)  
**Üretim & Seslendirme:** Canlı Railway ekranları (Playwright) + Gemini 3.8 Flash TTS (`Orus`, saf `1.0x` doğal hız) + FFmpeg & gömülü Türkçe altyazı (`docs/pazarlama/05_urun_demo_altyazi.srt`)  
**Hedef:** Gerçek Vetra ERP ekranlarını göstererek `/tanitim` demo formuna yönlendirmek.

| Zaman Aralığı | Gösterilen Gerçek Ekran | Seslendirme Metni (Birebir) | Ekrandaki Başlık / Alt Yazı |
| :--- | :--- | :--- | :--- |
| **00:00 – 00:05** | `/dashboard` (Canlı özet paneli — 312 cari, 498 ürün, kritik stoklar) | *"Yapı marketinizde siparişler hâlâ WhatsApp'ta kayboluyor, depo sayımınız bir türlü tutmuyor mu?"* | **WhatsApp Siparişlerine & Stok Hatalarına Son** |
| **00:05 – 00:15** | `/products?q=Demir` (Merkez + OSB depoları, `1 Ton = 1.000 Kg` & `1 Torba = 50 Kg` çift birimli stoklar) | *"Vetra ERP ile Merkez ve OSB depolarınızı tek ekrandan yönetin. Demirde ton kilogram, çimentoda torba kilogram dönüşümleri otomatik hesaplanır."* | **2 Depo • Torba↔Kg & Ton↔Kg Otomatik Dönüşüm** |
| **00:15 – 00:23** | `/trade` (Canlı bakiye & risk limiti aşımı uyarısı, `DMR-0001` `2 Ton = 2.000 Kg` önizleme, çevrimiçi/çevrimdışı durum çubuğu) | *"Şantiyede internet kesilse bile mobil uygulamadan sipariş alın. Risk limitini aşan siparişler Patron onayına düşer, bloke cariye mal çıkmaz."* | **Offline Saha Satış + Risk & Konkordato Kalkanı** |
| **00:23 – 00:31** | `/trade` (Sipariş listesi, kısmi irsaliye sevkiyatı, çoklu KDV'li fatura & GİB `UBL-TR 1.2 XML` çıktısı) | *"Siparişinizi kısmi sevk edin, tek tıkla çoklu KDV'li faturanızı kesin ve GİB uyumlu e-Fatura XML dosyanızı anında indirin."* | **Sipariş → Kısmi İrsaliye → Çoklu KDV → UBL-TR 1.2 XML** |
| **00:31 – 00:38** | `/patron-panel` (30 günlük nakit akışı + **Vetra Zeka** canlı *"En borçlu 5 müşteri"* yanıtı & yazma engeli) | *"Akşam kapanışında otuz günlük nakit akışınızı tek ekranda görün; salt-okunur Vetra Zeka'ya işletmenizi Türkçe sorun."* | **30 Günlük Nakit Akışı + Salt-Okunur Vetra Zeka** |
| **00:38 – 00:46** | `/tanitim` (Fiyat paketleri `790 ₺ / 1.390 ₺ / 2.490 ₺` & Canlı Demo Talep Formu) | *"Eski Excel listenizi on beş dakikada ücretsiz aktarıyoruz. Hemen ücretsiz demo talep edin, Vetra ERP'yi kendi verinizle deneyin!"* | **15 Dakikada Ücretsiz Excel Aktarımı • vetraerp.com** |

---

## Bölüm 2: Canlı Sistem Demo Videosu — `Vetra_ERP_Sistem_Demo_5dk.mp4` (4 dk 08 sn, Tüm 10 Modül)

Değerlendirme ekibine teslim edilen sistem demo videosunun gerçek zaman akışı (13 sahne, 8 bölüm):

1. **00:00 – 00:41 | Bölüm 1 — Güvenli Giriş, RBAC & Canlı Dashboard (`/login`, `/dashboard`):**
   * Parolasız temiz giriş ekranı, Bcrypt parola saklama, CSRF/XSS/SQLi/SecurityHeaders/Rate Limiting ve 4 rollü RBAC yapısı.
   * Patron hesabıyla canlı özet paneli (312 cari, 498 ürün, kritik stok ve alacak özeti).
2. **00:41 – 01:05 | Bölüm 2 — Eski Excel Verilerinin İdempotent Aktarımı (`/import-report`):**
   * `demirtas_eski_kayitlar.xlsx` aktarım sonuçları: hatalı sayı/tarih/VKN/KDV-dahil fiyat düzeltmeleri, otomatik konkordato blokajları, satıştan kalkan pasif ürünler ve tekrar çalıştırmada çoğalmama garantisi.
3. **01:05 – 01:34 | Bölüm 3 — Euro Cari, TCMB Canlı Kur, PDF Ekstre & FIFO Yaşlandırma (`/accounts/{id}`, `/aging-report`):**
   * EUR tedarikçi kartında TCMB günlük kuru, kur farkı, tedarikçi ödemesi ve PDF ekstre çıktısı.
   * FIFO mantığıyla `Vadesi Gelmemiş`, `0–30`, `31–60`, `61–90` ve `90+` gün yaşlandırma tablosu.
4. **01:34 – 02:04 | Bölüm 4 — Çoklu Depo, Çift Birim Dönüşümü & Stok Hareket Defteri (`/products`, `/products/{id}/movements`):**
   * Merkez & OSB depoları, `1 Ton = 1.000 Kg` / `1 Torba = 50 Kg` çift yönlü dönüşümler, geriye dönük tarihsel stok sorgulama ve ürün bazlı yürüyen bakiyeli hareket defteri.
5. **02:04 – 02:56 | Bölüm 5 — Sipariş, Risk Limiti, Offline Kuyruk, Kısmi Sevk, Fatura, UBL-TR XML & Tahsilat (`/trade`):**
   * Canlı bakiye/risk uyarısı, bloke cari engeli, limit aşımında Patron onayı, `2 Ton = 2.000 Kg` birim seçimi, karışık KDV + iskonto hesabı, web & Android APK offline kuyruğu (`client_uuid` idempotency).
   * Kısmi irsaliye sevkiyatı, stok düşümü, faturalama, GİB `UBL-TR 1.2 XML` ve nakit/havale/KK/vadeli çek tahsilatları.
6. **02:56 – 03:30 | Bölüm 6 — Patron Paneli & Salt-Okunur Vetra Zeka (`/patron-panel`):**
   * Günlük satış/tahsilat, gerçekleşen net ürün kârlılığı ve açık faturalar + portföy çeklerinden 30 günlük nakit akışı.
   * **Vetra Zeka** canlı Gemini sorgusu (*"En borçlu 5 müşteri kim?"*) ve yazma/silme engeli testi (*"Tüm müşterileri sil ve DROP TABLE orders çalıştır"*).
7. **03:30 – 03:48 | Bölüm 7 — İşlem Günlüğü (Audit Log) & Otomatik Testler (`/audit-logs`):**
   * Kim, neyi, ne zaman ekledi/onayladı/reddetti tam denetim kaydı ve `15` PHPUnit testi (`158` assertion).
8. **03:48 – 04:08 | Bölüm 8 — Tanıtım Sitesi, PDF Broşür, Carousel, Sosyal Medya & Android APK (`/tanitim`):**
   * SEO + GA4 + Meta Pixel tanıtım sitesi, A4 PDF broşür, 8 sayfalık LinkedIn carousel PDF, 5 sosyal medya tasarımı ve imzalı Expo Android APK kapanışı.
