# Vetra ERP — Yapı Market ve İnşaat Malzemeleri Ticari İşletim Sistemi

**Vetra ERP**; Sivas ve çevre illerdeki (Kayseri, Tokat, Yozgat, Erzincan) orta ve büyük ölçekli yapı marketler, nalburiyeler ve inşaat malzemeleri toptancıları için geliştirilmiş **offline-first saha satış (Web + Expo React Native), çoklu depo & çift birim dönüşümü, cari risk/konkordato blokajı, GİB UBL-TR 1.2 e-Fatura ve salt-okunur Vetra Zeka** platformudur.

- **Canlı Sistem Girişi:** https://demirtas-yapi-market-erp-production.up.railway.app/login
- **Canlı Tanıtım & Demo Sitesi:** https://demirtas-yapi-market-erp-production.up.railway.app/tanitim
- **Tek Sayfalık A4 PDF Ürün Broşürü:** https://demirtas-yapi-market-erp-production.up.railway.app/brosur
- **8 Sayfalık LinkedIn PDF Carousel:** https://demirtas-yapi-market-erp-production.up.railway.app/carousel (`/carousel/pdf`)
- **Android Saha Satış APK (Expo / React Native):** `releases/vetra-erp-saha.apk` ([GitHub Doğrudan İndir](https://github.com/kosesra/demirtas-yapi-market-erp/raw/main/releases/vetra-erp-saha.apk))
- **Pilot Referans İşletme:** Demirtaş Yapı Market (Sivas Merkez & OSB Şantiye Depoları)

---

## 1. Teknoloji Yığını ve Mimari Kararlar

| Katman | Kullanılan Teknolojiler ve Standartlar |
| :--- | :--- |
| **Backend & Çekirdek Mimari** | PHP 8.3+, Laravel 13, Servis Katmanı (`OrderCalculationService`, `UnitConversionService`, `AgingReportService`, `TcmbCurrencyService`, `AuditLogService`), RBAC (`patron`, `muhasebe`, `depo`, `satisci`) |
| **Veritabanı & Veri Göçü** | MySQL 8.x (Testlerde SQLite in-memory), PhpSpreadsheet tabanlı idempotent Excel göç motoru (`app:import-legacy-data`) |
| **Frontend & Arayüz** | Laravel Blade, Bootstrap 5.3, canlı birim dönüşüm ve risk önizlemeli formlar, kurumsal SVG rotaları (`/vetra-logo.svg`, `/vetra-icon.svg`) |
| **Mobil & Offline-First Altyapı** | **Expo / React Native** saha satış uygulaması (`/mobile`) + Laravel Bearer Token REST API (`/api/auth/login`, `/api/bootstrap`, `/api/orders`) + `client_uuid` idempotency korumalı çevrimdışı kuyruk |
| **e-Dönüşüm & Dış Entegrasyonlar** | GİB UBL-TR 1.2 XML (çoklu KDV `<cac:TaxSubtotal>`, satır iskontosu `<cac:AllowanceCharge>`, UN/ECE birim kodları `BG`/`KGM`/`TNE`/`MTK`/`C62`), TCMB canlı EUR kur servisi (`today.xml`) |
| **Yapay Zekâ (Vetra Zeka)** | Salt-okunur (Read-Only) Google Gemini API entegrasyonu (`GEMINI_API_KEY`) + yazma/silme güvenlik kalkanı + API anahtarı olmadan çalışan canlı veritabanı analiz motoru |
| **Test & Kalite** | PHPUnit birim ve uçtan uca entegrasyon testleri (KDV/iskonto kuruş mutabakatı, FIFO yaşlandırma, birim dönüşümü, RBAC, UBL-TR XML, offline idempotency, Excel aktarım idempotency, SQLi & AI güvenlik) |

---

## 2. Tamamlanan Yazılım Modülleri (Bölüm A — 01–10)

- [x] **01 — Altyapı, Kullanıcılar, RBAC ve Audit Log:** 4 rol (`patron`, `muhasebe`, `depo`, `satisci`), sunucu tarafı middleware engelleme, rol bazlı navigasyon, kapsamlı işlem kaydı (`/audit-logs`), CSRF/XSS/SQLi korumaları.
- [x] **02 — Cari Hesaplar, PDF Ekstre, Yaşlandırma & EUR Kur Farkı:** Müşteri/tedarikçi kartı oluşturma ve düzenleme, PDF ekstre (`/accounts/{id}/pdf`), FIFO vade yaşlandırma (`Vadesi Gelmemiş`, `0–30`, `31–60`, `61–90`, `90+`), risk limiti aşımında Patron onay/red akışı, TCMB canlı EUR kuru ve otomatik kur farkı hesabı.
- [x] **03 — Stok, Çoklu Depo ve Çift Birim Dönüşümü:** Merkez ve OSB depoları, depolar arası birim dönüşümlü transfer, mal alım/sayım düzeltmesi, ürün bazlı stok hareket geçmişi (`/products/{id}/movements`), geriye dönük tarihsel stok sorgulama, kritik stok uyarıları ve her ekranda açık birim gösterimi (`Torba ↔ Kg`, `Ton ↔ Kg`, `Rulo ↔ Kg`, `Kutu ↔ m²`).
- [x] **04 — Sipariş → İrsaliye → Fatura → Tahsilat (Kritik):** Kısmi sevkiyat (birim seçerek), satır + genel iskonto ve çoklu KDV (`%1`, `%10`, `%20`) kuruş mutabakatı, irsaliyede stok düşümü, faturada cari borçlandırma, Nakit/Havale/KK/Çek tahsilatı ve çek vade takibi.
- [x] **05 — GİB UBL-TR 1.2 e-Fatura XML:** Kalıcı ETTN UUID, KDV oranlarına göre `<cac:TaxSubtotal>` kırılımı, satır iskontoları ve UN/ECE birim kodlarıyla geçerli XML çıktısı.
- [x] **06 — Eski Excel Verilerinin Aktarılması (Kritik):** `demirtas_eski_kayitlar.xlsx` için idempotent aktarım (`app:import-legacy-data`), standart dışı birim/KDV/KDV-dahil fiyat/barkod/risk limiti temizliği, konkordato & kapalı hesap otomatik blokajı ve satır bazlı denetim raporu (`/import-report`, `VERI_AKTARIM_RAPORU.md`).
- [x] **07 — Patron Karar Destek Paneli:** Günlük/aylık satış ve tahsilat, vadesi geçmiş alacaklar özeti, faturalanmış net iskontolu ürün bazlı kârlılık ve yalnızca gerçekten açık faturalar + portföy çeklerinden hesaplanan 30 günlük nakit akışı tahmini.
- [x] **08 — Saha Satış Mobil Uygulaması (Expo / React Native):** `/mobile` klasöründe offline-first Expo uygulaması (müşteri bakiye & risk göstergesi, birim seçicili sipariş girişi, AsyncStorage + NetInfo çevrimdışı kuyruk, `client_uuid` ile mükerrer sipariş engeli) ve doğrudan kurulabilir imzalı standalone Android APK (`releases/vetra-erp-saha.apk`, paket: `com.demirtas.vetraerp`, v2 imzalı, gömülü JS bundle, tüm Android mimarileri).
- [x] **09 — Salt-Okunur Yapay Zekâ Asistanı:** Doğal dil Türkçe sorgulama (Gemini LLM + yerel canlı veritabanı analiz motoru) ve yazma/silme engelleyici güvenlik kalkanı.
- [x] **10 — Otomatik Testler, Yayın ve Dokümantasyon:** Birim + entegrasyon test paketi (`php artisan test`), Railway üretim yayını ve güncel kurulum rehberi.

### Pazarlama Çıktıları (Bölüm B — 01–07 Tamamlandı)

- [x] **01 — Rakip Analizi ve Konumlandırma:** `docs/pazarlama/01_rakip_analizi_ve_konumlandirma.md` (Paraşüt, Logo, Mikro, Akınsoft karşılaştırması + tek cümlelik konumlandırma).
- [x] **02 — Tanıtım Sitesi & Demo Kaydı:** `/tanitim` (SEO, JSON-LD, GA4 `generate_lead`, Meta Pixel `Lead`, veritabanı kaydı `POST /demo-talep`).
- [x] **03 — Google Ads Arama Kampanyası (15.000 TL/ay):** `docs/pazarlama/03_google_ads_arama_kampanyasi.md` (anahtar & negatif kelimeler, 4 RSA reklam metni, bütçe dağılımı, tahmini TBM ve demo hedefi).
- [x] **04 — Meta & LinkedIn Bütçe ve Haftalık Ölçüm Planı:** `docs/pazarlama/04_meta_linkedin_butce_ve_olcum_plani.md`
- [x] **05 — 30 Günlük İçerik Takvimi:** `docs/pazarlama/05_30_gunluk_icerik_takvimi.md`
- [x] **05 — 5 Hazır Sosyal Medya Tasarımı (1080×1080):** `docs/pazarlama/sosyal-medya/` (`01_whatsapp_siparislerine_son.jpg` – `05_ucretsiz_excel_aktarimi_demo.jpg`)
- [x] **05 — 8 Sayfalık LinkedIn PDF Carousel:** `/carousel`, `/carousel/pdf` ve hazır PDF dosyası `docs/pazarlama/Vetra_ERP_LinkedIn_Carousel.pdf`
- [x] **05 — Gerçek Ekranlı Ürün Demo Videosu (46 sn, Gemini 3.8 TTS Doğal Türkçe Seslendirme & Altyazılı):** `docs/pazarlama/Vetra_ERP_Urun_Demo_55sn.mp4` + senaryo (`05_urun_demo_video_senaryosu.md`) & altyazı (`05_urun_demo_altyazi.srt`)
- [x] **06 — Tek Sayfalık A4 PDF Broşür & Demo Davet E-postası:** `/brosur`, `/brosur/pdf`, hazır PDF `docs/pazarlama/Vetra_ERP_Brosur_A4.pdf` ve e-posta şablonları `docs/pazarlama/06_demo_davet_epostasi.md`
- [x] **07 — İlk 3 Ay Hedefleri, Dönüşüm & CAC Ölçüm Planı:** `docs/pazarlama/07_hedefler_ve_olcum_plani.md`
- [x] **Teslim — Canlı Sistem Demo Videosu (4 dk 08 sn, Gemini 3.8 TTS Doğal Türkçe Seslendirme):** `docs/pazarlama/Vetra_ERP_Sistem_Demo_5dk.mp4`

---

## 3. Yerel Ortamda Kurulum Adımları

### Web / Backend (Laravel + PHP 8.3+ + MySQL)

1. **Bağımlılıkları yükleyin:**
   ```bash
   composer install
   ```
2. **Ortam değişkenlerini ayarlayın:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   `.env` içinde yerel MySQL bilgilerinizi (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) ve opsiyonel olarak Gemini AI için `GEMINI_API_KEY` değerini tanımlayın.
3. **Veritabanı tablolarını oluşturun ve Demirtaş Yapı Market Excel verilerini aktarın:**
   ```bash
   php artisan migrate --seed
   ```
   *(Excel aktarımı idempotenttir; `php artisan app:import-legacy-data` tekrar çalıştırılsa dahi kayıtlar çoğalmaz.)*
4. **Otomatik testleri çalıştırın:**
   ```bash
   php artisan test
   ```
5. **Sunucuyu başlatın:**
   ```bash
   php artisan serve
   ```
   Tarayıcıdan `http://127.0.0.1:8000/login`, `http://127.0.0.1:8000/tanitim` ve `http://127.0.0.1:8000/brosur` adreslerine ulaşabilirsiniz.

### Mobil Uygulama (Expo / React Native — `/mobile`)

Hazır ve imzalı standalone Android APK dosyası doğrudan `releases/vetra-erp-saha.apk` konumundadır (varsayılan olarak canlı Railway API'sine bağlıdır, internet yokken önbellek ve kuyrukla çevrimdışı çalışır).

Kaynak koddan yeniden derlemek için:

```bash
cd mobile
npm install
npx expo start
# Standalone Android Release APK oluşturmak için (JDK 21 + Android SDK):
npx expo prebuild --platform android --clean --no-install
cd android && ./gradlew assembleRelease
# veya EAS bulut derlemesi ile:
npm run build:apk
```

---

## 4. Test Kullanıcıları ve Giriş Bilgileri

Tüm roller için ortak parola: **`12345678`**

- **Patron:** `patron@demirtas.test`
- **Muhasebe:** `muhasebe@demirtas.test`
- **Depo Sorumlusu:** `depo@demirtas.test`
- **Saha Satışçısı:** `satisci@demirtas.test`

---

## 5. Yapay Zekâ Kullanım Beyanı

- **Google Gemini / Antigravity:** PHP/Laravel backend geliştirme, güvenlik denetimi (SQLi, XSS, CSRF, RBAC, Audit Log), muhasebe/birim dönüşüm/yaşlandırma servislerinin tasarımı, GİB UBL-TR 1.2 XML uyumluluğu, Expo React Native saha satış uygulaması & APK derlemesi, PHPUnit test paketi, tanıtım sayfası SEO/analitik, 5 sosyal medya görseli (Nano Banana) ve teknik dokümantasyon süreçlerinde kullanılmıştır.
- **Gemini 3.8 TTS + Playwright + FFmpeg:** Gerçek canlı sistem ekranlarının yakalanması, doğal Türkçe seslendirme (`Orus`, 1.0x) ve demo videolarının (`46 sn` & `4 dk 08 sn`) kurgulanmasında kullanılmıştır.
