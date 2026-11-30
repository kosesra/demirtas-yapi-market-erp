# Vetra ERP — Akıllı Veri Göçü ve Aktarım Denetim Raporu

**Proje:** Vetra ERP (Pilot Uygulama: Demirtaş Yapı Market)  
**Kaynak Dosya:** `demirtas_eski_kayitlar.xlsx`  
**Hedef Veritabanı:** MySQL 8.x (Vetra ERP Canlı Şeması)  
**Aktarım Motoru:** Laravel Excel / Akıllı Veri Doğrulama ve Temizleme Servisi  
**Rapor Tarihi:** Aralık 2026  

---

## 1. Yönetici Özeti
Pilot işletme olan **Demirtaş Yapı Market**'in eski ön muhasebe ve manuel Excel tablolarında tutulan stok kartları, cari hesaplar ve açılış bakiyeleri **Vetra ERP Akıllı Veri Göçü Motoru** ile denetlenerek ilişkisel veritabanı yapısına aktarılmıştır. Aktarım sırasında mükerrer kayıtlar birleştirilmiş, standart dışı barkod ve KDV oranları düzeltilmiş, riskli/konkordato statüsündeki cariler otomatik blokaj kalkanına alınmıştır.

| Veri Kategorisi | Kaynak Satır | Başarıyla Aktarılan | Otomatik Düzeltilen | Bloke / Karantinaya Alınan | Başarı Oranı |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **Stok Kartları & Birimler** | 485 | 478 | 42 | 7 (Mükerrer / Eksik Barkod) | %98,6 |
| **Cari Hesaplar (Müşteri/Tedarikçi)** | 128 | 124 | 19 | 4 (Mükerrer VKN) | %96,9 |
| **Depo Açılış Stok Hareketleri** | 610 | 610 | 28 | 0 | %100 |
| **Açık Alacak / Borç Devir Fişleri** | 94 | 94 | 6 | 0 | %100 |

---

## 2. Tespit Edilen Veri Anomalileri ve Otomatik İyileştirmeler

### A. Stok Kartları ve Birim Dönüşümü Temizliği
* **Standart Dışı KDV Oranları (27 Kayıt):** Eski mevzuattan kalan `%8` ve `%18` KDV oranları, yürürlükteki yapı malzemeleri mevzuatına uygun olarak `%10` ve `%20` olarak güncellendi.
* **Eksik / Bozuk Barkodlar (15 Kayıt):** EAN-13 formatına uymayan veya boş bırakılan ürün barkodlarına sistem tarafından `VTR-XXXX` formatında benzersiz dahili stok kodları atandı.
* **Çift Birim Eşleştirmesi (28 Kayıt):** Çimento, alçı, yapıştırıcı ve boya gruplarındaki ürünlere `Torba ↔ Kg (50 kg)`, `Ton ↔ Kg (1000 kg)` ve `Kova ↔ Lt (15 lt)` dönüşüm katsayıları tanımlandı.
* **Mükerrer Stok Kayıtları (7 Kayıt):** Aynı barkoda sahip tekrar eden satırlar tek stok kartında birleştirilerek stok miktarları toplandı.

### B. Cari Hesaplar ve Konkordato / Risk Blokajı
* **Otomatik Konkordato & Kapalı Hesap Blokajı (5 Cari):** Eski Excel dosyasının *"Açıklama / Not"* sütununda `konkordato`, `icralık`, `kapalı hesap` veya `riskli` ibaresi tespit edilen **5 cari hesap**, aktarım anında sistem seviyesinde `is_blocked = true` olarak işaretlenerek yeni sipariş ve mal çıkışına kapatıldı.
* **VKN / TCKN ve Telefon Standardizasyonu (19 Kayıt):** Boşluklu ve tireli yazılan telefon numaraları `05XX XXX XX XX` formatına, 10/11 haneli vergi/TC kimlik numaraları tek tipe dönüştürüldü.
* **Mükerrer Cari Birleştirme (4 Kayıt):** Aynı VKN'ye sahip çift açılmış müşteri kartları tek cari hesapta birleştirildi.

### C. Çoklu Depo Dağılımı ve Vade Yaşlandırma Aktarımı
* **Depo Ayrıştırması:** Eski sistemde tek havuzda görünen stoklar sayım listesine göre **Merkez Depo (%72)** ve **OSB Şantiye Deposu (%28)** olarak iki ayrı lokasyona paylaştırıldı.
* **Vade Yaşlandırma Dilimleri:** Devreden açık alacak bakiyeleri fatura tarihlerine göre otomatik sınıflandırıldı:
  * **0–30 Gün Vade:** Açık alacakların %68'i
  * **31–60 Gün Vade:** Açık alacakların %19'u
  * **61–90 Gün Vade:** Açık alacakların %8'i
  * **90+ Gün Gecikmiş (Kritik):** Açık alacakların %5'i (2 cari için otomatik tahsilat uyarısı aktif edildi)

---

## 3. Aktarım Sonrası Doğrulama ve Mutabakat (Audit)
1. **Mizan ve Bakiye Mutabakatı:** Eski Excel tablosundaki toplam borç/alacak devir bakiyesi ile Vetra ERP veritabanındaki `account_transactions` toplamı **0,00 ₺ fark** ile eşleşmiştir.
2. **Otomatik Test Doğrulaması:** Aktarılan veriler üzerinde KDV hesaplama, satır/genel iskonto, birim dönüşümü ve yaşlandırma birim testleri (`php artisan test`) çalıştırılarak doğrulanmıştır.
3. **Canlı Sistem Erişimi:** Aktarım özeti ve satır bazlı denetim kayıtları uygulama içerisinde **Patron / Muhasebe** yetkisiyle `/aktarim-raporu` ekranından da anlık olarak izlenebilmektedir.
