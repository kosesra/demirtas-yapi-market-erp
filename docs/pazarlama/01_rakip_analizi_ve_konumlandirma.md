# Vetra ERP — Adım 01: Rakip Analizi ve Konumlandırma Stratejisi

**Hedef Pazar:** Sivas (Merkez & OSB) ve çevre illerdeki (Kayseri, Tokat, Yozgat, Erzincan) orta ve büyük ölçekli yapı marketler, nalburiyeler ve inşaat malzemeleri toptancıları (100–1.000+ cari, 300–5.000 ürün, 2+ depo, sahada plasiyer ekibi bulunan işletmeler).

---

## 1. Türkiye Pazarındaki Gerçek Rakiplerin Karşılaştırmalı Analizi

Türkiye'de yapı market ve hırdavat toptancıları bugün iki uç arasında sıkışmıştır: ya **basit bulut ön muhasebe** araçları (çift birim, çoklu depo ve saha risk blokajı yetersiz) ya da **ağır kurumsal ERP** paketleri (yüksek lisans/danışmanlık maliyeti, haftalar süren kurulum, karmaşık arayüz).

| Kriter | **Paraşüt** (Bulut Ön Muhasebe) | **Logo İşbaşı / Logo GO 3** | **Mikro Run / Mikro Jump** | **Akınsoft Wolvox ERP** | **Vetra ERP (Bizim Ürün)** |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Fiyatlandırma (2026 Piyasa Bandı)** | ~550 – 1.800 ₺/ay (ek modüller ve e-Fatura kontörleri hariç) | İşbaşı: ~600 – 1.500 ₺/ay<br>GO 3: ~45.000 – 95.000 ₺ lisans + yıllık LEM (%20–25) | Run: ~18.000 ₺/yıl<br>Jump: ~65.000 – 130.000 ₺ lisans + saha modülü ek ücretli | ~35.000 – 90.000 ₺ modül bazlı lisans + yıllık bakım + Android modül ek ücretli | **790 ₺ / 1.390 ₺ / 2.490 ₺/ay** (kurulum, Excel aktarımı ve güncellemeler dahil) |
| **Güçlü Yönleri** | Çok kolay arayüz, hızlı fatura kesimi, KOBİ bilinirliği, e-Fatura entegrasyonu | Türkiye'de en yaygın muhasebe/mali müşavir ekosistemi, geniş bayi ağı | Köklü ticari/depo muhasebesi, güçlü stok/barkod ve mali mevzuat uyumu | Esnek modüler yapı, Anadolu'da yaygın bayi desteği, sektörel eklentiler | **Yapı market & hırdavat toptancısına özel** hazır iş akışı, şantiyede offline Android APK, çift birim (`Torba↔Kg`, `Ton↔Kg`), konkordato/risk kalkanı, salt-okunur **Vetra Zeka** |
| **Zayıf Yönleri (Toptancı Gözüyle)** | Çoklu depo transferi, `Ton↔Kg` / `Torba↔Kg` çift birim dönüşümü, konkordato/risk onayı ve **offline saha satış APK'sı yok** | İşbaşı toptancı/depo için çok yüzeysel; GO 3 ise **pahalı, kurulumu haftalar sürüyor**, masaüstü bağımlı ve mobil saha ek lisans gerektiriyor | Yüksek başlangıç yatırım maliyeti, eski masaüstü arayüz, sahada çevrimdışı kullanım için pahalı ek terminal lisansları | Arayüz karmaşık ve eğitim süresi uzun; her ek modül (mobil saha, çoklu depo, rapor) ayrı ücretlendiriliyor | Yeni marka (henüz ulusal bilinirlik yok — pilot referans ve ücretsiz 15 dk Excel aktarımı ile aşılıyor) |
| **Offline Saha Satış (Android)** | Yok | GO 3 için 3. parti/ek modül (ek maliyet) | Ek saha modülü (yüksek lisans) | Ek mobil modül | **Standart (Expo React Native APK + `client_uuid` mükerrer koruması)** |
| **Çift Birim (`Torba↔Kg`, `Ton↔Kg`)** | Yok | GO 3'te karmaşık kurulum | Var (karmaşık tanımlama) | Var (karmaşık tanımlama) | **Hazır, canlı dönüşüm önizlemeli** |
| **Risk Limiti & Konkordato Blokajı** | Yok | Kısmi (manuel yapılandırma) | Var (ek ayar gerektirir) | Var | **Hazır — bloke caride otomatik engel, limit aşımında Patron onayı** |
| **Kurulum & Excel Veri Göçü** | Şablonla manuel | Bayi danışmanlığı (günler/haftalar + ücretli) | Bayi danışmanlığı (ücretli) | Bayi danışmanlığı (ücretli) | **15 dakikada ücretsiz & idempotent otomatik aktarım + denetim raporu** |

---

## 2. Hedef Müşterinin Satın Alma Kararındaki 4 Gerçek Acı Noktası

1. **WhatsApp Sipariş Kaosu:** Sahadaki 3–6 satışçının yazdığı siparişler kayboluyor veya iki kez işleniyor; şantiyede internet çekmediğinde sipariş akşama kalıyor.
2. **Stok Tutarsızlığı & Birim Karışıklığı:** Demir tonla alınıp kilogramla, çimento torbayla (50 kg) satılıyor; Merkez ve OSB depoları arasında transferler Excel'de unutuluyor.
3. **Kontrolsüz Alacak & Konkordato Riski:** Vadesi geçmiş veya konkordato ilan etmiş müşteriye satışçı farkında olmadan yeni mal çıkarıyor; kâğıt üzerindeki risk limiti çalışmıyor.
4. **Ağır ERP Maliyeti & Patron Körlüğü:** Logo/Mikro kurulumu için 80.000+ TL başlangıç bütçesi ayırmak istemeyen toptancı, akşam tek ekranda günlük satış, tahsilat ve 30 günlük nakit akışını göremiyor.

---

## 3. Tek Cümlelik Konumlandırma ("Neden Bizi Seçmeliler?")

> **"Vetra ERP; yapı market ve inşaat malzemeleri toptancılarının ağır ERP maliyetlerine girmeden şantiyede internet yokken bile sipariş alabildiği, çift birim ve çoklu depo stoklarını birebir tuttuğu, riskli cariye sevkiyatı otomatik durdurup 15 dakikada eski Excel'inden canlıya geçebildiği tek dikey ticari işletim sistemidir."**

### Destekleyici 3 Kanıt (Demirtaş Yapı Market Pilotu)
- **Sıfır Geçiş Sürtünmesi:** 312 cari hesap (açılış bakiyeleriyle) ve 498 ürün kartı 15 dakikada sıfır mizan farkıyla aktarıldı; 5 konkordato/kapalı hesap otomatik bloke edildi.
- **Sektöre Özel Doğru Hesap:** Aynı faturada `%1 / %10 / %20` karışık KDV, satır + genel iskonto, `Torba↔Kg` / `Ton↔Kg`, TCMB canlı EUR kur farkı ve GİB UBL-TR 1.2 XML kutudan çıktığı anda hazır.
- **Erişilebilir SaaS Fiyatı:** Lisans, sunucu veya bayi ücreti yok; 790 ₺/ay'dan başlayan şeffaf abonelik ve salt-okunur **Vetra Zeka** ile akşam tek ekranda tam kontrol.
