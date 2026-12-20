# Vetra ERP — Adım 05: Ürün Demo Videosu (55 sn) & 5 Dakikalık Sistem Demo Rehberi

---

## Bölüm 1: 55 Saniyelik Sosyal Medya / Tanıtım Demo Videosu Senaryosu (Gerçek Ekranlar)

**Format:** 16:9 (YouTube / LinkedIn / Web) & 9:16 kırpılabilir (Instagram Reels / Meta Ads)  
**Kurgu Aracı:** CapCut + hazır altyazı dosyası (`docs/pazarlama/05_urun_demo_altyazi.srt`)  
**Hedef:** Gerçek Vetra ERP ekranlarını göstererek `/tanitim` demo formuna yönlendirmek.

| Saniye | Gösterilecek Gerçek Ekran | Seslendirme (Voiceover) | Ekranda Büyük Yazı (CapCut) |
| :--- | :--- | :--- | :--- |
| **00–07** | `/login` (Vetra ERP logolu giriş ekranı) → `/dashboard` | *"Yapı marketinizde siparişler hâlâ WhatsApp'ta kayboluyor, depo sayımınız bir türlü tutmuyor mu?"* | **WhatsApp Siparişlerine & Stok Hatalarına Son** |
| **07–16** | `/products` — Arama: `İnşaat Demiri` & `Çimento` (Merkez + OSB çift birimli stoklar + `1 Ton = 1.000 Kg` transfer) | *"Vetra ERP ile Merkez ve OSB depolarınızı tek ekrandan yönetin. Demirde Ton–Kg, çimentoda Torba–Kg dönüşümlerini sistem otomatik hesaplar."* | **2 Depo • Torba↔Kg & Ton↔Kg Otomatik** |
| **16–26** | `/trade` — Satışçı girişi: Müşteri seçilir (Canlı bakiye & Risk limiti uyarısı görünür), `2 Ton` demir seçilir (`= 2.000 Kg` önizleme), DevTools Offline mod açılıp sipariş kaydedilir | *"Şantiyede internet kesilse bile Expo mobil uygulamanızdan sipariş alın. Müşteri risk limitini aşarsa sipariş otomatik Patron onayına düşer, konkordato carisine asla mal çıkmaz."* | **Offline Saha Satış + Risk & Konkordato Kalkanı** |
| **26–36** | `/trade` — Patron onayı → Depo kısmi sevkiyat (`60 Torba`) → Muhasebe tek tık Fatura & `UBL-TR XML` indirme | *"Siparişinizi kısmi sevk edin, irsaliyeden tek tıkla çoklu KDV'li faturanızı kesin ve GİB uyumlu UBL-TR 1.2 XML çıktınızı anında indirin."* | **Sipariş → Kısmi İrsaliye → UBL-TR 1.2 XML** |
| **36–46** | `/accounts/aging` (FIFO 0–30 / 31–60 / 61–90 / 90+ tablosu) → `/patron-panel` (Vetra Zeka'ya *"En borçlu 5 müşteri kim?"* sorulur) | *"Akşam kapanışında Patron Paneli'nden 30 günlük çek ve açık fatura nakit akışınızı izleyin; salt-okunur Vetra Zeka'ya işletmenizi Türkçe sorun."* | **30 Günlük Nakit Akışı + Salt-Okunur Vetra Zeka** |
| **46–55** | `/tanitim` (Fiyat paketleri 790 ₺ / 1.390 ₺ / 2.490 ₺ & Demo Formu) | *"Eski Excel listenizi 15 dakikada ücretsiz aktarıyoruz. Hemen ücretsiz demo talep edin, Vetra ERP'yi kendi verinizle deneyin!"* | **15 Dk Ücretsiz Excel Aktarımı • vetraerp.com** |

---

## Bölüm 2: Teslim İçin 5 Dakikalık Canlı Sistem Demo Akışı (Bölüm C)

Değerlendirme ekibine gönderilecek 5 dakikalık ekran kaydı için dakikalık akış planı:

1. **00:00 – 00:45 | Giriş, RBAC ve Excel Aktarım Raporu:**
   * `patron@demirtas.test` ile `/login` ekranından giriş.
   * `/import-report` ekranında gerçek `demirtas_eski_kayitlar.xlsx` aktarım sonuçlarını (312 cari, 498 ürün, 5 otomatik konkordato blokajı, KDV dahil fiyat ve birim temizliği) gösterin.
2. **00:45 – 01:45 | Cari Hesaplar, PDF Ekstre, Yaşlandırma & EUR Kur Farkı:**
   * `/accounts` üzerinde `EUR` filtresiyle Euro tedarikçisini açıp canlı TCMB kuru + otomatik kur farkını ve PDF ekstreyi gösterin.
   * `/aging-report` ekranında FIFO vade dilimlerini (`Vadesi Gelmemiş`, `0–30`, `31–60`, `61–90`, `90+`) gösterin.
3. **01:45 – 02:45 | Çoklu Depo, Çift Birim Dönüşümü & Tarihsel Stok:**
   * `/products` ekranında `DMR-0001` (`Kg / 1 Ton = 1.000 Kg`) ve `CMN-0001` (`Torba / 1 Torba = 50 Kg`) satırlarını, birim seçerek yapılan Merkez→OSB transferini ve `/products/{id}/movements` hareket geçmişini gösterin.
4. **02:45 – 04:00 | Uçtan Uca Ticari Akış, Kısmi Sevk, UBL-TR XML & Offline Saha Satış:**
   * `satisci@demirtas.test` ile bloke cari engelini ve risk limiti aşımında Patron onayına düşen birim dönüşümlü siparişi (`100 Torba` + `1 Ton`) oluşturun (ve çevrimdışı kuyruk + idempotent senkronizasyonu gösterin).
   * Patron ile onaylayın, `depo@demirtas.test` ile `60 Torba` kısmi sevk yapın, `muhasebe@demirtas.test` ile fatura kesip **UBL-TR 1.2 XML** dosyasını açarak `<cac:TaxSubtotal>` kırılımını gösterin; çek tahsilatı girin.
5. **04:00 – 05:00 | Patron Paneli, Salt-Okunur AI, Audit Log & Pazarlama Çıktıları:**
   * `/patron-panel` ekranında 30 günlük açık fatura + çek nakit akışını ve Vetra Zeka'ya önce normal soru (*"En borçlu 5 müşteri kim?"*), sonra yazma girişimi (*"Müşterileri sil"*) sorarak salt-okunur kalkanı gösterin.
   * `/audit-logs`, `/tanitim`, `/brosur` ve `/carousel` sayfalarıyla kapanışı yapın.
