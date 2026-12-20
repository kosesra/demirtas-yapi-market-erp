<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Vetra ERP — 8 Sayfalık LinkedIn Carousel Sunumu</title>
    <style>
        @page { size: 180mm 225mm; margin: 0; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 0;
            font-family: DejaVu Sans, 'Segoe UI', Arial, sans-serif;
            background: #e2e8f0;
            color: #0f172a;
        }
        .toolbar {
            text-align: center;
            padding: 14px;
            background: #0f172a;
            color: #fff;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        .toolbar a, .toolbar button {
            display: inline-block;
            background: #d97706;
            color: #fff;
            border: none;
            padding: 9px 18px;
            border-radius: 6px;
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
            text-decoration: none;
            margin: 0 6px;
        }
        .slide {
            width: 180mm;
            height: 225mm;
            margin: 16px auto;
            padding: 18mm 16mm;
            background: #ffffff;
            position: relative;
            page-break-after: always;
            overflow: hidden;
            border-top: 8px solid #d97706;
        }
        .slide:last-child { page-break-after: auto; }
        .slide.dark {
            background: #0f172a;
            color: #ffffff;
            border-top: 8px solid #f59e0b;
        }
        .badge {
            display: inline-block;
            background: #fef3c7;
            color: #92400e;
            font-size: 11px;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 20px;
            letter-spacing: 0.6px;
            text-transform: uppercase;
        }
        .dark .badge {
            background: #d97706;
            color: #ffffff;
        }
        h1 { font-size: 28px; line-height: 1.25; margin: 18px 0 14px; }
        h2 { font-size: 23px; line-height: 1.28; margin: 14px 0 12px; }
        p { font-size: 13.5px; line-height: 1.55; color: #334155; margin: 0 0 12px; }
        .dark p { color: #cbd5e1; }
        .box {
            background: #f8fafc;
            border-left: 5px solid #d97706;
            padding: 12px 14px;
            margin: 14px 0;
            border-radius: 4px;
        }
        .dark .box {
            background: #1e293b;
            border-left-color: #f59e0b;
        }
        .stat-table { width: 100%; border-collapse: separate; border-spacing: 8px; margin: 12px -8px; }
        .stat-cell {
            background: #f1f5f9;
            padding: 12px;
            border-radius: 8px;
            text-align: center;
            width: 33.3%;
        }
        .dark .stat-cell { background: #1e293b; }
        .stat-num { font-size: 22px; font-weight: 800; color: #d97706; display: block; }
        .stat-lbl { font-size: 10.5px; color: #475569; margin-top: 4px; display: block; }
        .dark .stat-lbl { color: #cbd5e1; }
        ul { padding-left: 18px; margin: 10px 0; }
        li { font-size: 13px; line-height: 1.55; margin-bottom: 8px; color: #1e293b; }
        .dark li { color: #e2e8f0; }
        .footer {
            position: absolute;
            bottom: 12mm;
            left: 16mm;
            right: 16mm;
            border-top: 1px solid #cbd5e1;
            padding-top: 8px;
            font-size: 10.5px;
            color: #64748b;
        }
        .dark .footer { border-top-color: #334155; color: #94a3b8; }
        .footer-right { float: right; font-weight: 700; color: #d97706; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none !important; }
            .slide { margin: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    @if(empty($isPdf))
    <div class="toolbar">
        <span>Vetra ERP — 8 Sayfalık LinkedIn PDF Carousel</span>
        <a href="{{ route('carousel.pdf') }}">PDF İndir (LinkedIn'e Hazır)</a>
        <button onclick="window.print()">Yazdır / PDF Kaydet</button>
    </div>
    @endif

    <!-- SLAYT 1: KAPAK -->
    <div class="slide dark">
        <span class="badge">VETRA ERP • YAPI MARKET &amp; HIRDAVAT TOPTANCILARI</span>
        <h1>Bir Yapı Market Toptancısının 5 Gizli Kâr Kaçağı</h1>
        <p style="font-size: 15px;">Merkez + OSB deposu ve sahada plasiyer ekibi olan yapı marketler her ay cirolarının %4–8'ini görünmeyen operasyon hatalarında kaybediyor.</p>
        <div class="box">
            <strong style="color:#fbbf24; font-size: 13px;">Sivas Pilot Referansı — Demirtaş Yapı Market</strong>
            <p style="margin-top:6px; margin-bottom:0; font-size:12.5px;">Eski Excel dosyalarından aktarılan <strong>312 cari hesap</strong> ve <strong>498 ürün kartı</strong> ile 2 depo nasıl tek ekranda kontrol altına alındı? Kaydırın →</p>
        </div>
        <table class="stat-table" style="margin-top: 22px;">
            <tr>
                <td class="stat-cell"><span class="stat-num">312</span><span class="stat-lbl">Cari Hesap</span></td>
                <td class="stat-cell"><span class="stat-num">498</span><span class="stat-lbl">Stok Kartı</span></td>
                <td class="stat-cell"><span class="stat-num">5</span><span class="stat-lbl">Otomatik Bloke Cari</span></td>
            </tr>
        </table>
        <div class="footer">Vetra ERP — Saha &amp; Depo İşletim Sistemi <span class="footer-right">01 / 08</span></div>
    </div>

    <!-- SLAYT 2: KAÇAK #1 -->
    <div class="slide">
        <span class="badge">KÂR KAÇAĞI #01 • SAHA SATIŞ</span>
        <h2>WhatsApp'ta Kaybolan veya Çift Girilen Siparişler</h2>
        <p>Şantiyede ve bodrum depolarda internet çekmediğinde plasiyerler siparişi WhatsApp'tan yazar; bazıları unutulur, bazıları iki kez sevk edilir.</p>
        <div class="box">
            <strong>Vetra ERP Çözümü — Offline-First Expo Mobil Uygulaması</strong>
            <ul>
                <li>İnternet kesilse bile plasiyer müşteri bakiyesini ve risk limitini görerek sipariş girer.</li>
                <li>Her sipariş cihazda benzersiz <strong>UUID</strong> ile kuyruklanır; bağlantı geldiğinde otomatik merkeze aktarılır ve <strong>asla iki kez oluşmaz</strong>.</li>
                <li>Kısmi sevkiyat desteği: 100 torbanın 60'ı bugün, 40'ı yarın sevk edilip irsaliyeden tek tıkla faturalanır.</li>
            </ul>
        </div>
        <div class="footer">Vetra ERP — Offline-First Saha Satış <span class="footer-right">02 / 08</span></div>
    </div>

    <!-- SLAYT 3: KAÇAK #2 -->
    <div class="slide">
        <span class="badge">KÂR KAÇAĞI #02 • RİSK &amp; KONKORDATO</span>
        <h2>Borcunu Ödemeyen veya Konkordatodaki Müşteriye Mal Çıkması</h2>
        <p>Excel'de kalan risk limitleri sahada kontrol edilmez; tek bir tahsil edilemeyen sevkiyat tüm ayın kârını siler.</p>
        <div class="box">
            <strong>Vetra ERP Çözümü — Sistem Seviyesinde Risk Kalkanı</strong>
            <ul>
                <li><strong>Otomatik Blokaj:</strong> Notunda konkordato veya kapalı hesap bulunan 5 cariye satış ve sevkiyat tamamen kilitlenir.</li>
                <li><strong>Patron Onayı Akışı:</strong> Mevcut bakiye + yeni sipariş risk limitini aşarsa sipariş <strong>Patron Onayına</strong> düşer; onaylanmadan depo sevk edemez.</li>
                <li><strong>İşlem Kaydı (Audit Log):</strong> Kim, hangi siparişi ne zaman onayladı veya reddetti saniyesine kadar kayıt altındadır.</li>
            </ul>
        </div>
        <div class="footer">Vetra ERP — Cari Risk Kalkanı <span class="footer-right">03 / 08</span></div>
    </div>

    <!-- SLAYT 4: KAÇAK #3 -->
    <div class="slide">
        <span class="badge">KÂR KAÇAĞI #03 • DEPO &amp; BİRİM HATALARI</span>
        <h2>50 Ton mu, 50 Torba mı, 50 Kg mı? Tutmayan Depo Sayımları</h2>
        <p>İnşaat demiri ton alınıp kilo satılır, çimento 50 kg torbayla gider, seramik kutu/m² çalışır. Tek birimli programlar depo sayımını her ay bozar.</p>
        <div class="box">
            <strong>Vetra ERP Çözümü — Çift Yönlü Birim Dönüşüm Motoru</strong>
            <ul>
                <li><strong>Açık Birim Seçici:</strong> Sipariş, transfer ve mal alımında kullanıcı birimi seçer; sistem anlık çevirir (<code>2 Ton = 2.000 Kg</code>, <code>500 Kg = 10 Torba</code>).</li>
                <li><strong>Çoklu Depo (Merkez &amp; OSB):</strong> Depolar arası transfer, kritik stok uyarısı ve her ürün için geriye dönük tarihsel stok sorgulama.</li>
                <li><strong>Stok Hareket Ekstresi:</strong> Hangi gün, hangi depoda, hangi irsaliyeyle kaç birim çıktığı şeffafça izlenir.</li>
            </ul>
        </div>
        <div class="footer">Vetra ERP — Çoklu Depo &amp; Birim Motoru <span class="footer-right">04 / 08</span></div>
    </div>

    <!-- SLAYT 5: KAÇAK #4 -->
    <div class="slide">
        <span class="badge">KÂR KAÇAĞI #04 • ALACAK &amp; DÖVİZ</span>
        <h2>Geciken Tahsilatlar ve Elle Hesaplanan Euro Kur Farkı</h2>
        <p>Kimin vadesinin 90 günü geçtiğini ve Euro tedarikçiye güncel TL borcunuzun ne kadar arttığını akşam kapanışında tek ekranda görememek nakit krizi yaratır.</p>
        <div class="box">
            <strong>Vetra ERP Çözümü — FIFO Yaşlandırma &amp; TCMB Kur Farkı</strong>
            <ul>
                <li><strong>FIFO Vade Yaşlandırma:</strong> Açık alacaklar Vadesi Gelmemiş, 0–30, 31–60, 61–90 ve 90+ gün dilimlerinde tek tıkla raporlanır.</li>
                <li><strong>TCMB Otomatik EUR Kuru:</strong> Euro tedarikçilerin güncel TL karşılığı ve kur farkı TCMB günlük XML servisinden otomatik hesaplanır.</li>
                <li><strong>Çek Vade &amp; 30G Nakit Akışı:</strong> Yalnızca gerçekten açık faturalar ve portföy çeklerinden 30 günlük kasa giriş tahmini üretilir.</li>
            </ul>
        </div>
        <div class="footer">Vetra ERP — Finans &amp; Nakit Akışı <span class="footer-right">05 / 08</span></div>
    </div>

    <!-- SLAYT 6: KAÇAK #5 -->
    <div class="slide">
        <span class="badge">KÂR KAÇAĞI #05 • VERİ GÖÇÜ &amp; e-FATURA</span>
        <h2>"Excel'den Geçemeyiz" Korkusu ve Karmaşık KDV/İskonto Hesabı</h2>
        <p>Yıllardır biriken bozuk barkodlar, eski %18 KDV oranları, KDV dahil karışmış fiyatlar ve çoklu KDV'li (%1, %10, %20) faturalar geçişi erteler.</p>
        <div class="box">
            <strong>Vetra ERP Çözümü — Akıllı Excel Göçü &amp; GİB UBL-TR 1.2</strong>
            <ul>
                <li><strong>15 Dakikada Ücretsiz Veri Göçü:</strong> Bozuk birimler, eski %18 KDV'ler, KDV dahil fiyatlar ve mükerrer kodlar otomatik temizlenip satır bazlı raporlanır.</li>
                <li><strong>Kuruş Mutabakatlı Fatura:</strong> Satır iskontosu + fatura altı genel iskonto tüm KDV oranlarına oransal dağıtılır; kuruş kayması olmaz.</li>
                <li><strong>GİB UBL-TR 1.2 XML:</strong> Çoklu KDV <code>TaxSubtotal</code> kırılımı ve UN/ECE birim kodlarıyla standart XML çıktısı üretilir.</li>
            </ul>
        </div>
        <div class="footer">Vetra ERP — Veri Göçü &amp; e-Dönüşüm <span class="footer-right">06 / 08</span></div>
    </div>

    <!-- SLAYT 7: PATRON AI -->
    <div class="slide dark">
        <span class="badge">PATRON KARAR DESTEK • SALT-OKUNUR AI</span>
        <h2>Akşam Kapanışında Veritabanınıza Türkçe Soru Sorun</h2>
        <p>Rapor filtreleriyle uğraşmadan, işletmenizin güncel verisini saniyeler içinde öğrenin.</p>
        <div class="box">
            <p style="color:#fbbf24; font-weight:700; margin-bottom:6px;">Patron Sorusu:</p>
            <p style="margin-bottom:10px;">"Bu ay en çok borcu olan 5 müşteri kim? Geçen haftaya göre çimento satışı ne durumda?"</p>
            <p style="color:#34d399; font-weight:700; margin-bottom:4px;">Vetra Patron AI (Read-Only Güvenli):</p>
            <p style="margin-bottom:0; font-size:12.5px;">Canlı veritabanından anlık borç sıralamasını, 90+ gün gecikmeleri, haftalık çimento tonaj/torba kıyasını ve 30 günlük nakit girişini raporlar — <strong>asla kayıt silemez veya değiştiremez</strong>.</p>
        </div>
        <div class="footer">Vetra ERP — Patron Paneli &amp; AI Asistan <span class="footer-right">07 / 08</span></div>
    </div>

    <!-- SLAYT 8: CTA & PAKETLER -->
    <div class="slide dark">
        <span class="badge">SİVAS &amp; İÇ ANADOLU LANSMAN TEKLİFİ</span>
        <h1>Kendi Excel Listenizle 15 Dakikada Canlı Demo</h1>
        <p>Hiçbir kurulum riski almadan mevcut ürün ve cari listenizi temizleyip size özel canlı ortamı hazırlayalım.</p>
        <table class="stat-table">
            <tr>
                <td class="stat-cell"><span class="stat-num">790 ₺</span><span class="stat-lbl">Başlangıç / ay<br>1 Depo • 3 Kullanıcı</span></td>
                <td class="stat-cell" style="border: 2px solid #f59e0b;"><span class="stat-num">1.390 ₺</span><span class="stat-lbl">Profesyonel / ay<br>Offline Mobil • Çoklu Depo</span></td>
                <td class="stat-cell"><span class="stat-num">2.490 ₺</span><span class="stat-lbl">Kurumsal / ay<br>Sınırsız + Patron AI</span></td>
            </tr>
        </table>
        <div class="box" style="margin-top: 22px; text-align:center;">
            <strong style="color:#fbbf24; font-size:15px;">Ücretsiz Demo &amp; Veri Aktarımı İçin:</strong>
            <p style="margin:8px 0 0; font-size:12.5px; color:#fff;">https://demirtas-yapi-market-erp-production.up.railway.app/tanitim</p>
            <p style="margin:4px 0 0; font-size:11.5px;">satis@vetraerp.com • Sivas Merkez &amp; OSB</p>
        </div>
        <div class="footer">Vetra ERP — Yapı Market Ticari İşletim Sistemi <span class="footer-right">08 / 08</span></div>
    </div>
</body>
</html>
