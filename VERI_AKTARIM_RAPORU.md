# Vetra ERP — Akıllı Veri Göçü ve Aktarım Denetim Raporu

**Proje:** Vetra ERP (Pilot Uygulama: Demirtaş Yapı Market)  
**Kaynak Dosya:** `database/seeders/data/demirtas_eski_kayitlar.xlsx`  
**Aktarım Komutu:** `php artisan app:import-legacy-data` (İdempotent — tekrar çalıştırıldığında kayıtlar çoğalmaz)  
**Web Denetim Ekranı:** `/import-report` (veya `/aktarim-raporu`, Patron & Muhasebe yetkili)

---

## 1. Gerçek Aktarım Özeti (`import_logs` Doğrulanmış Sonuçları)

| Veri Kategorisi | Kaynak Satır | Sorunsuz Aktarılan | Düzeltilerek Aktarılan | Atlanan | Toplam Sistem Kaydı |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **Cariler (`Cariler` sayfası)** | 312 | 162 | 150 | 0 | **312** (273 Müşteri, 39 Tedarikçi) |
| **Ürünler (`Ürünler` sayfası)** | 498 | 249 | 249 | 0 | **498** (496 Aktif, 2 Pasif) |
| **Depo Açılış Stok Hareketleri** | 996 | 996 | — | 0 | **996** (498 Ürün × 2 Depo) |
| **Açılış Bakiye Devir Fişleri** | 255 | 255 | — | 0 | **255** (Sıfır bakiyeliler hariç) |

* **Dövizli Cariler:** 3 tedarikçi (`€`, `EUR`, `Euro` → `EUR`).
* **Otomatik Bloke Edilen Cariler (5 Adet):**
  1. `[120.01.274]` Ali Sevim - Sevim Elektrik — *Konkordato ilan etti, mal verme!*
  2. `[120.01.157]` Bulut İnşaat Tic. Ltd. Şti. — *KAPANDI - kullanma*
  3. `[120.01.065]` Uçar Tesisat Tic. Ltd. Şti. — *Konkordato ilan etti, mal verme!*
  4. `[120.01.036]` HALIL KORKMAZ - KORKMAZ HIRDAVAT — *kapalı hesap*
  5. `[120.01.063]` Şimşek Yapı Market A.Ş. — *kapalı hesap*
* **Satıştan Kalkan / Pasife Alınan Ürünler (2 Adet):**
  1. `[BOY-0056]` Dış Cephe Akrilik Boya Fildişi 7,5 L *(KULLANMA - SATIŞTAN KALKTI)*
  2. `[YLT-0001]` Taşyünü Levha 5 cm *(KULLANMA - SATIŞTAN KALKTI)*

---

## 2. Tespit Edilen Veri Anomalileri ve Otomatik Düzeltmeler

### A. Cari Hesaplar (Sayı, Tarih, VKN ve Metin Temizliği)
* **Bozuk Ondalık/Binlik ve Metin Bakiyeler:**
  * `120.01.081` (`12,500,00` çift virgül) → **12.500,00 ₺**
  * `120.01.255` (`1.250.50` çift nokta) → **1.250,50 ₺**
  * `120.01.257` (`yaklaşık 15 bin`) → **15.000,00 ₺** *(muhasebe teyit uyarısıyla)*
  * `120.01.166` (`4.500 (ödeme sözü var)`) → **4.500,00 ₺**, parantez içi not `notes` alanına taşındı.
  * `120.01.178`, `120.01.056` (`?` belirsiz bakiye) → `0,00 ₺` *(muhasebe teyit uyarısıyla)*.
  * Negatif borçlu 4 cari (`120.01.136`, `120.01.143`, `120.01.129`, `120.01.250`) alacak (`A`) yönünde işlendi.
* **Hatalı ve Karışık Tarihler:**
  * İmkansız tarihler (`31.02.2025` — satır #32 ve #188) ve metin (`geçen yıl` — satır #45) → `2025-12-31` olarak düzeltildi.
  * 31.12.2025 devir kesiminden ileri tarihler (`14.02.2027` — satır #138 ve #184) → `2025-12-31` olarak düzeltildi.
  * ABD `MM/DD/YYYY` tarihleri (`10/13/2025`, `12/13/2025`, `12/18/2025`) doğru ISO tarihe (`2025-10-13` vb.) çevrildi.
* **VKN / TCKN, İl ve İletişim Temizliği:**
  * Excel'in baştaki sıfırını sildiği **8 adet 8–9 haneli VKN** (`371606023` → `0371606023`, `45614943` → `0045614943`) GİB uyumlu 10 haneye tamamlandı.
  * Aynı VKN'yi paylaşan **17 mükerrer cari çifti** ve 10 haneden kısa telefon numaraları denetim raporunda işaretlendi.
  * İl isimleri (`Sıvas`, `SIVAS`, `KAYSERI`, `ERZINCAN`) **6 standart Türkçe ile** birleştirildi (`Erzincan, Kayseri, Malatya, Sivas, Tokat, Yozgat`).

### B. Ürün Kartları, Birimler, Fiyatlar ve Stoklar
* **Birim & Çevrim Düzeltmesi:** `trb`, `kilo`, `adt`, `ad.`, `pk`, `kt`, `m2`, `mt` → standart birimler (`Torba`, `Kg`, `Adet`, `Paket`, `Kutu`, `m²`, `Metre`, `Ton`). Çimento (`1 Torba = 50/25 Kg`), İnşaat Demiri (`1 Ton = 1.000 Kg`, `sub_to_base`), Bağ Teli (`1 Rulo = 25 Kg`), Seramik (`1 Kutu = 1,44 m²`) doğru yönde eşlendi.
* **Kategori Birleştirme:** Büyük/küçük Türkçe harf farklılıklarından oluşan 16 dağınık kategori **12 temiz kategoriye** indirildi.
* **KDV & Fiyat Temizliği:** `DMR-0004` (`33,44 KDV dahil` → `27,87 ₺`) ve `ELK-0041` (`38,68 KDV dahil` → `32,23 ₺`) KDV hariç fiyata indirildi; eski `%18` KDV'ler `%20` yapıldı; `sorulacak` / `-` / boş fiyatlar ve alışın altındaki 9 satış fiyatı denetim raporuna uyarı olarak işlendi.
* **Stok ve Barkod Temizliği:** Negatif (`-91`, `-73` vb.) ve metin (`yok`, `bitti`, `sayılacak`) stoklar `0` olarak düzeltildi; `Adet` birimli ürünlerdeki küsüratlı stoklar (`12,5`, `7,25`, `3,5`) sayım uyarısı olarak raporlandı; bilimsel gösterimli (10) ve mükerrer (3) barkodlar temizlendi.

---

## 3. İdempotency Doğrulaması

`tests/Feature/ErpWorkflowTest::test_excel_import_is_idempotent_and_fixes_unit_directions_and_kdv_dahil` testi `app:import-legacy-data` komutunu aynı veritabanında 2 kez arka arkaya çalıştırarak tüm satır sayılarının (`312` cari, `498` ürün, `996` açılış stoğu, `255` devir fişi) ve yukarıdaki tüm kenar durumlarının birebir korunduğunu doğrular.
