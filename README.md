$readmeContent = @'

# Vetra ERP — Yapı Market ve İnşaat Malzemeleri Ticari İşletim Sistemi

**Vetra ERP**; Sivas ve çevre illerdeki (Kayseri, Tokat, Yozgat, Erzincan) orta ve büyük ölçekli yapı marketler, nalburiyeler ve inşaat malzemeleri toptancıları için geliştirilmiş **offline-first saha satış, çoklu depo stok yönetimi, cari risk/konkordato blokajı, UBL-TR e-Fatura ve doğal dil destekli Patron AI** platformudur.

- **Canlı Sistem Girişi:** https://demirtas-yapi-market-erp-production.up.railway.app/login
- **Canlı Tanıtım & Demo Sitesi:** https://demirtas-yapi-market-erp-production.up.railway.app/tanitim
- **Tek Sayfalık A4 PDF Ürün Broşürü:** https://demirtas-yapi-market-erp-production.up.railway.app/brosur
- **Pilot Referans İşletme:** Demirtaş Yapı Market (Sivas Merkez & OSB Şantiye Depoları)

---

## 1. Teknoloji Yığını ve Mimari Altyapı

| Katman                             | Kullanılan Teknolojiler ve Standartlar                                                                                                  |
| :--------------------------------- | :-------------------------------------------------------------------------------------------------------------------------------------- |
| **Backend & Çekirdek Mimari**      | PHP 8.x, Laravel Framework, RESTful API mimarisi, Rol Tabanlı Erişim Kontrolü (RBAC: Patron, Muhasebe, Depo Sorumlusu, Saha Satışçısı)  |
| **Veritabanı & Veri Göçü**         | MySQL, İlişkisel Şema Tasarımı, Otomatik Excel Temizleme ve Veri Göçü Motoru (`VERI_AKTARIM_RAPORU.md`)                                 |
| **Frontend & Arayüz**              | Laravel Blade şablon motoru, Bootstrap 5.3, Bootstrap Icons, özel SVG kurumsal kimlik rotaları (`/vetra-logo.svg`, `/vetra-icon.svg`)   |
| **Mobil & Offline-First Altyapı**  | Android saha satış mimarisi, yerel depolama ve bağlantı geri geldiğinde otomatik merkez senkronizasyon kuyruğu                          |
| **e-Dönüşüm & Dış Entegrasyonlar** | GİB Uyumlu UBL-TR 1.2 e-Fatura XML üretimi, TCMB canlı döviz kuru entegrasyonu                                                          |
| **Yapay Zeka (Patron AI)**         | Salt-okunur (Read-Only) veritabanı sorgulama güvenliğine sahip doğal dil finansal analiz asistanı                                       |
| **Bulut Barındırma & DevOps**      | Railway Cloud PaaS, GitHub sürekli dağıtım (CI/CD)                                                                                      |
| **Pazarlama & Analitik Altyapısı** | Google Analytics 4 (`G-VETRAERP2026` — `generate_lead`), Meta Pixel (`Lead` dönüşüm takibi), Schema.org JSON-LD (`SoftwareApplication`) |

---

## 2. Tamamlanan Çalışmalar (Yazılım & Pazarlama)

### A. Yazılım ve Teknik Geliştirme (Bölüm A)

- [x] **Rol Tabanlı Kullanıcı Yönetimi ve Kurumsal Giriş:** Patron, Muhasebe, Depo ve Saha Satışçısı rolleri için yetkilendirme ve özel logolu giriş ekranı (`/login`).
- [x] **Çoklu Depo ve Çift Birim Dönüşüm Motoru:** Merkez mağaza ve şantiye depoları arası stok transferi; yapı market sektörüne özgü _Torba ↔ Kg_, _Ton ↔ Kg_ ve _Kova ↔ Lt_ otomatik birim dönüşümleri.
- [x] **Konkordato ve Cari Risk Limiti Kalkanı:** Risk limitini aşan veya notunda konkordato / kapalı hesap uyarısı bulunan carilere yeni sipariş ve sevkiyat çıkışını sistem seviyesinde otomatik engelleyen kontrol mekanizması.
- [x] **Offline-First Saha Satış Akışı:** Şantiye ve bodrum depolarda internet kesilse bile plasiyerin sipariş oluşturabilmesi ve bağlantı sağlandığında merkeze otomatik senkronizasyonu.
- [x] **Sipariş → İrsaliye → UBL-TR 1.2 e-Fatura Zinciri:** Tek akışta belge dönüşümü ve GİB standartlarında XML fatura çıktısı üretimi.
- [x] **Vade Yaşlandırma ve TCMB Döviz Takibi:** Açık alacakların 0-30, 31-60, 61-90 ve 90+ gün dilimlerinde analizi ve canlı TCMB kur takibi.
- [x] **Salt-Okunur Patron AI Asistanı:** Veritabanına yazma/silme yetkisi olmadan Türkçe doğal dil sorularıyla cari risk ve finansal özet raporlama.
- [x] **Akıllı Excel Veri Göçü ve Raporlama:** Eski sistemden gelen bozuk barkodların, eski KDV oranlarının ve mükerrer kayıtların temizlenerek aktarılması (`VERI_AKTARIM_RAPORU.md`).

### B. Pazarlama ve Lansman Planı (Bölüm B)

- [x] **01 — Rakip Analizi ve Konumlandırma:** Türkiye pazarındaki 3 gerçek rakibin (Paraşüt, Logo İşbaşı, Bizim Hesap) fiyat, güçlü ve zayıf yön analizi ile tek cümlelik değer konumlandırması.
- [x] **02 — Tanıtım Sitesi, SEO ve Dönüşüm Ölçümü:** Anahtar kelime araştırmasına dayalı SEO meta etiketleri, JSON-LD yapılandırılmış veri, 3 katmanlı fiyat tablosu (790 ₺ / 1.390 ₺ / 2.490 ₺), senkronize demo talep formu, **GA4 (`generate_lead`)** ve **Meta Pixel (`Lead`)** kurulumu (`/tanitim`).
- [x] **03 — Google Ads Arama Kampanyası:** 3 reklam grubu, anahtar/negatif kelime listeleri, 3 farklı reklam metni, aylık **15.000 TL (500 TL/gün)** bütçe dağılımı ve Google Ads paneli kampanya tahmin doğrulaması.
- [x] **04 — Meta ve LinkedIn Kampanyası (Kısmi):** Sivas ve çevre iller odaklı kanal bazlı hedef kitle tanımları ve 4 farklı kreatif (görsel/video) reklam kurgusu.
- [x] **05 — İçerik Üretimi (Kısmi):** 30 günlük yayın takvimi (gün, kanal, konu, metin) ve 5 adet sosyal medya tasarım metni/kurgusu (örnek görsel tasarım dahil).
- [x] **06 — Satış Materyalleri:** Yazdırılabilir tek sayfalık A4 PDF ürün broşürü (`/brosur`) ve potansiyel müşterilere yönelik B2B demo davet e-postası.
- [x] **07 — Hedefler ve Ölçüm Planı:** İlk 3 ay için aylık demo sayısı hedefleri (45 → 65 → 80), demodan satışa dönüşüm oranı (%15,8 ortalama), müşteri başına edinme maliyeti (CAC: 2.400 TL) ve geri ödeme süresi hesaplamaları.

---

## 3. Eksik Kalan / Tamamlanmayan Kısımlar

Proje teslim kapsamı doğrultusunda aşağıdaki 3 alt başlık henüz üretilmemiş olup sonraki iterasyon kapsamına bırakılmıştır:

1. **Adım 04 (Meta & LinkedIn Kampanyası) — Bütçe Dağılımı ve Ölçüm Planı:** Meta (Soğuk/Retargeting) ve LinkedIn kanalları için ayrı bütçe kırılımı ile haftalık KPI/optimizasyon planı dokümante edilmemiştir.
2. **Adım 05 (İçerik Üretimi) — LinkedIn Carousel Sunumu:** Çok sayfalı kaydırmalı (PDF) LinkedIn Carousel görsel tasarımı hazırlanmamıştır.
3. **Adım 05 (İçerik Üretimi) — 30–60 Saniyelik Ürün Demo Videosu:** Canlı sistem ekranlarından kaydedilmiş sesli/altyazılı tanıtım videosu henüz çekilmemiştir.

---

## 4. Yerel Ortamda Kurulum Adımları

Projeyi yerel bilgisayarınızda (Localhost) çalıştırmak için sisteminizde **PHP 8.1+**, **Composer** ve **MySQL** kurulu olmalıdır:

1. **Depoyu Klonlayın ve Klasöre Girin:**
   `git clone <repo-url>`
   `cd demirtas-yapi-market`

2. **PHP Bağımlılıklarını Yükleyin:**
   `composer install`

3. **Ortam Değişkenlerini (`.env`) Ayarlayın:**
   `cp .env.example .env`
   `php artisan key:generate`
   _(Ardından `.env` dosyası içindeki `DB_DATABASE`, `DB_USERNAME` ve `DB_PASSWORD` alanlarını yerel MySQL veritabanı bilgilerinize göre düzenleyin.)_

4. **Veritabanı Tablolarını ve Demirtaş Yapı Market Pilot Verilerini Yükleyin:**
   `php artisan migrate --seed`

5. **Geliştirme Sunucusunu Başlatın:**
   `php artisan serve`
   _(Tarayıcınızdan `[http://127.0.0.1:8000/login](http://127.0.0.1:8000/login)` veya `[http://127.0.0.1:8000/tanitim](http://127.0.0.1:8000/tanitim)` adreslerine erişebilirsiniz.)_

---

## 5. Test Kullanıcıları ve Giriş Bilgileri

Hem canlı sunucuda hem de yerel kurulumda rol bazlı test yapmak için `/login` ekranından aşağıdaki hazır hesaplar kullanılabilir (**Ortak Parola:** `12345678`):

- **Patron Hesabı:** `patron@demirtas.test`
- **Muhasebe Hesabı:** `muhasebe@demirtas.test`
- **Depo Sorumlusu:** `depo@demirtas.test`
- **Saha Satışçısı:** `satisci@demirtas.test`

Yapay Zekâ Kullanım Beyanı

Google Gemini: Proje süresince PHP/Laravel backend mimarisi ve hata ayıklama, Blade arayüz şablonları, kurumsal SVG logo tasarımları, tanıtım sayfası SEO/JSON-LD ve Google Analytics 4 / Meta Pixel dönüşüm kodları, 7 adımlı pazarlama ve lansman stratejisi dokümantasyonu, sosyal medya reklam görseli üretimi ve README.md teknik dokümantasyonunun hazırlanmasında geliştirme ve içerik asistanı olarak kullanılmıştır.
CapCut video oluşturmak için kullanılmıştır.
