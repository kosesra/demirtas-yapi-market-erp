# Vetra ERP — Akıllı Veri Göçü ve Aktarım Denetim Raporu

**Proje:** Vetra ERP (Pilot Uygulama: Demirtaş Yapı Market)  
**Kaynak Dosya:** `database/seeders/data/demirtas_eski_kayitlar.xlsx`  
**Aktarım Komutu:** `php artisan app:import-legacy-data` (İdempotent — tekrar çalıştırıldığında kayıtlar çoğalmaz)  
**Web Denetim Ekranı:** `/import-report` (veya `/aktarim-raporu`, Patron & Muhasebe yetkili)

---

## 1. Gerçek Aktarım Özeti (`import_logs` Doğrulanmış Sonuçları)

| Veri Kategorisi | Kaynak Satır | Sorunsuz Aktarılan | Düzeltilerek Aktarılan | Atlanan | Toplam Sistem Kaydı |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **Cariler (`Cariler` sayfası)** | 312 | 189 | 123 | 0 | **312** (273 Müşteri, 39 Tedarikçi) |
| **Ürünler (`Ürünler` sayfası)** | 498 | 256 | 242 | 0 | **498** |
| **Depo Açılış Stok Hareketleri** | 996 | 996 | — | 0 | **996** (498 Ürün × 2 Depo) |
| **Açılış Bakiye Devir Fişleri** | 255 | 255 | — | 0 | **255** (Sıfır bakiyeliler hariç) |

* **Dövizli Cariler:** 3 tedarikçi (`€`, `EUR`, `Euro` formatlarından standart `EUR` olarak aktarıldı).
* **Otomatik Bloke Edilen Cariler (5 Adet):**
  1. `[120.01.274]` Ali Sevim - Sevim Elektrik — *Konkordato ilan etti, mal verme!*
  2. `[120.01.157]` Bulut İnşaat Tic. Ltd. Şti. — *KAPANDI - kullanma*
  3. `[120.01.065]` Uçar Tesisat Tic. Ltd. Şti. — *Konkordato ilan etti, mal verme!*
  4. `[120.01.036]` HALIL KORKMAZ - KORKMAZ HIRDAVAT — *kapalı hesap*
  5. `[120.01.063]` Şimşek Yapı Market A.Ş. — *kapalı hesap*

---

## 2. Tespit Edilen Veri Anomalileri ve Otomatik Düzeltmeler

### A. Ürün Kartları, Birim Standardizasyonu ve Fiyat/KDV Temizliği
* **Standart Dışı Birim Kısaltmaları:** Excel'de farklı biçimlerde yazılan `trb`, `TORBA`, `kilo`, `adt`, `ad.`, `pk`, `kt`, `m2`, `metrekare`, `mt`, `TON` değerleri standart Türkçe birimlere (`Torba`, `Kg`, `Adet`, `Paket`, `Kutu`, `m²`, `Metre`, `Ton`) dönüştürüldü.
* **Çift Yönlü Birim Dönüşümü Düzeltmesi:**
  * `Çimento` vb. ürünlerde ana birim `Torba`, alt birim `Kg` (`base_to_sub`: `1 Torba = 50 Kg` / `25 Kg`). Çevrimi boş bırakılan `25 kg`, `30 kg`, `5 kg` ürünlerde çevrim katsayısı ürün adından çıkarılarak raporlandı.
  * `İnşaat Demiri` (Ø8–Ø32) ürünlerinde ana stok/satış birimi `Kg`, alım/toptan birimi `Ton` (`sub_to_base`: `1 Ton = 1.000 Kg`); `Bağ Teli` için `1 Rulo = 25 Kg` yönü doğru tanımlandı.
* **KDV Dahil Fiyat Düzeltmesi:** Örneğin `DMR-0004` (*İnşaat Demiri Ø14 B420C*) satırındaki `33,44 KDV dahil` satış fiyatı (%20 KDV arındırılarak) **27,87 ₺ KDV hariç** olarak sisteme işlendi.
* **Eski KDV Oranları:** Mevzuat öncesi kalan `%18` oranları `%20` olarak güncellendi (`%20`, `%10`, `%1` standartlaştırıldı).
* **Fiyat Anomalisi Uyarısı:** `DMR-0007` (*İnşaat Demiri Ø20 B420C*) satırında satış fiyatının (`18,53 ₺`) alış fiyatının (`26,33 ₺`) altında olduğu tespit edilerek aktarım raporuna uyarı işlendi.
* **Metin Stok Değerleri ve Bozuk Barkodlar:** `yok`, `bitti`, `sayılacak` ifadeleri `0` olarak; Excel bilimsel gösterimle bozulan (`8,60E+12`) barkodlar `null` olarak temizlendi.
* **Boş/Mükerrer Stok Kodları:** Kodu boş olan satırlara (ör. `#12 Kara Sıva Alçısı 35 kg` → `URN-0012`) benzersiz kod atandı.

### B. Cari Hesaplar, Risk Limiti ve Tarih Temizliği
* **Risk Limitleri:** `"limitsiz"` ifadeleri `is_unlimited_risk = true`, `"25 bin"` gibi metinler sayısal `25000.00`, binlik noktalı `"50.000"` gibi tutarlar `50000.00` olarak ayrıştırıldı.
* **Karışık Tarih Formatları:** `17.08.2025`, `17/10/25`, `2025-11-27`, `07-04-2025`, `12/1/24` formatlarındaki son işlem tarihleri `YYYY-MM-DD` standardına dönüştürülerek devir bakiyesi vade tarihlerine işlendi.
* **Geçersiz E-posta ve Boş Cari Kodları:** Bozuk e-postalar (`muhasebe@@yapi.com`) temizlendi; boş cari kodlarına `120.99.XXXX` / `320.99.XXXX` formatında benzersiz kod atandı.

---

## 3. İdempotency (Tekrar Çalıştırılabilirlik) Doğrulaması

`tests/Feature/ErpWorkflowTest::test_excel_import_is_idempotent_and_fixes_unit_directions_and_kdv_dahil` otomatik testi kapsamında `app:import-legacy-data` komutu aynı veritabanında art arda iki kez çalıştırılmış; ikinci çalıştırmada `accounts` (312), `products` (498), `stock_movements` (996) ve `account_transactions` (255) satır sayılarının **birebir sabit kaldığı** doğrulanmıştır.
