<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Vetra ERP — 8 Sayfalık LinkedIn Carousel Sunumu</title>
    <style>
        @page {
            size: 510.24pt 637.80pt;
            margin: 0;
        }
        html, body {
            margin: 0;
            padding: 0;
            font-family: DejaVu Sans, 'Segoe UI', Arial, sans-serif;
            color: #0f172a;
            background: {{ !empty($isPdf) ? '#ffffff' : '#cbd5e1' }};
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
            width: {{ !empty($isPdf) ? '510.24pt' : '180mm' }};
            height: {{ !empty($isPdf) ? '636pt' : '225mm' }};
            margin: {{ !empty($isPdf) ? '0' : '20px auto' }};
            padding: 0;
            background: #ffffff;
            position: relative;
            overflow: hidden;
            page-break-inside: avoid;
        }
        .slide-break {
            page-break-before: always;
        }
        .slide.dark {
            background: #0f172a;
            color: #ffffff;
        }
        .top-bar {
            width: 100%;
            height: 8pt;
            background: #d97706;
        }
        .dark .top-bar {
            background: #f59e0b;
        }
        .slide-inner {
            padding: 30pt 34pt 0 34pt;
        }
        .badge {
            display: inline-block;
            background: #fef3c7;
            color: #92400e;
            font-size: 9.5pt;
            font-weight: 700;
            padding: 4pt 10pt;
            border-radius: 14pt;
            letter-spacing: 0.4pt;
            text-transform: uppercase;
        }
        .dark .badge {
            background: #d97706;
            color: #ffffff;
        }
        h1 {
            font-size: 24pt;
            line-height: 1.22;
            margin: 16pt 0 12pt 0;
            color: #0f172a;
        }
        .dark h1 {
            color: #ffffff;
        }
        h2 {
            font-size: 20pt;
            line-height: 1.24;
            margin: 14pt 0 10pt 0;
            color: #0f172a;
        }
        .dark h2 {
            color: #ffffff;
        }
        p {
            font-size: 11.5pt;
            line-height: 1.5;
            color: #334155;
            margin: 0 0 10pt 0;
        }
        .dark p {
            color: #cbd5e1;
        }
        .box {
            background: #f8fafc;
            border-left: 4pt solid #d97706;
            padding: 12pt 14pt;
            margin: 14pt 0;
        }
        .dark .box {
            background: #1e293b;
            border-left-color: #f59e0b;
        }
        .box-title {
            font-size: 11.5pt;
            font-weight: 700;
            color: #0f172a;
            margin: 0 0 8pt 0;
        }
        .dark .box-title {
            color: #fbbf24;
        }
        .stat-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6pt;
            margin: 14pt -6pt 0 -6pt;
        }
        .stat-cell {
            background: #f1f5f9;
            padding: 11pt 6pt;
            text-align: center;
            width: 33.33%;
            vertical-align: top;
        }
        .dark .stat-cell {
            background: #1e293b;
        }
        .stat-cell.featured {
            border: 2pt solid #f59e0b;
        }
        .stat-num {
            font-size: 19pt;
            font-weight: 700;
            color: #d97706;
            display: block;
            margin-bottom: 3pt;
        }
        .dark .stat-num {
            color: #fbbf24;
        }
        .stat-lbl {
            font-size: 9pt;
            line-height: 1.35;
            color: #475569;
            display: block;
        }
        .dark .stat-lbl {
            color: #cbd5e1;
        }
        ul {
            margin: 6pt 0 0 0;
            padding-left: 16pt;
        }
        li {
            font-size: 10.8pt;
            line-height: 1.48;
            margin-bottom: 8pt;
            color: #1e293b;
        }
        .dark li {
            color: #e2e8f0;
        }
        code {
            font-family: DejaVu Sans Mono, monospace;
            font-size: 9.5pt;
            background: #e2e8f0;
            color: #0f172a;
            padding: 1pt 4pt;
        }
        .footer {
            position: absolute;
            bottom: 24pt;
            left: 34pt;
            right: 34pt;
            border-top: 1pt solid #cbd5e1;
            padding-top: 8pt;
            font-size: 9.5pt;
            color: #64748b;
        }
        .dark .footer {
            border-top-color: #334155;
            color: #94a3b8;
        }
        .footer-table {
            width: 100%;
            border-collapse: collapse;
        }
        .footer-right {
            text-align: right;
            font-weight: 700;
            color: #d97706;
        }
        .dark .footer-right {
            color: #fbbf24;
        }
        @media print {
            body { background: #fff; }
            .toolbar { display: none !important; }
            .slide { margin: 0; width: 100%; height: 224mm; }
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
        <div class="top-bar"></div>
        <div class="slide-inner">
            <span class="badge">VETRA ERP • YAPI MARKET &amp; HIRDAVAT TOPTANCILARI</span>
            <h1>Bir Yapı Market Toptancısının 5 Gizli Kâr Kaçağı</h1>
            <p style="font-size: 12.5pt;">Merkez + OSB deposu ve sahada plasiyer ekibi olan yapı marketler her ay cirolarının %4–8'ini görünmeyen operasyon hatalarında kaybediyor.</p>
            <div class="box">
                <div class="box-title">Sivas Pilot Referansı — Demirtaş Yapı Market</div>
                <p style="margin-bottom:0; font-size:10.8pt;">Eski Excel dosyalarından aktarılan <strong>312 cari hesap</strong> ve <strong>498 ürün kartı</strong> ile 2 depo tek ekranda nasıl kontrol altına alındı? Kaydırın →</p>
            </div>
            <table class="stat-table">
                <tr>
                    <td class="stat-cell"><span class="stat-num">312</span><span class="stat-lbl">Cari Hesap<br>(273 Müşteri, 39 Ted.)</span></td>
                    <td class="stat-cell"><span class="stat-num">498</span><span class="stat-lbl">Stok Kartı<br>(Merkez &amp; OSB Depo)</span></td>
                    <td class="stat-cell"><span class="stat-num">5</span><span class="stat-lbl">Konkordato / Kapalı<br>Otomatik Blokaj</span></td>
                </tr>
            </table>
        </div>
        <div class="footer">
            <table class="footer-table"><tr><td>Vetra ERP — Saha &amp; Depo İşletim Sistemi</td><td class="footer-right">01 / 08</td></tr></table>
        </div>
    </div>

    <!-- SLAYT 2: KAÇAK #1 -->
    <div class="slide slide-break">
        <div class="top-bar"></div>
        <div class="slide-inner">
            <span class="badge">KÂR KAÇAĞI #01 • SAHA SATIŞ</span>
            <h2>WhatsApp'ta Kaybolan veya Çift Girilen Siparişler</h2>
            <p>Şantiyede ve bodrum depolarda internet çekmediğinde plasiyerler siparişi WhatsApp'tan yazar; bazıları unutulur, bazıları iki kez sevk edilir.</p>
            <div class="box">
                <div class="box-title">Vetra ERP Çözümü — Offline-First Expo Mobil Uygulaması</div>
                <ul>
                    <li>İnternet kesilse bile plasiyer müşteri bakiyesini ve risk limitini görerek sahadan sipariş girer.</li>
                    <li>Her sipariş cihazda benzersiz <strong>UUID</strong> ile kuyruklanır; bağlantı geldiğinde otomatik merkeze aktarılır ve <strong>asla iki kez oluşmaz</strong>.</li>
                    <li><strong>Kısmi sevkiyat desteği:</strong> 100 torbalık siparişin 60'ı bugün, 40'ı yarın sevk edilir; irsaliyeden tek tıkla faturaya dönüşür.</li>
                </ul>
            </div>
        </div>
        <div class="footer">
            <table class="footer-table"><tr><td>Vetra ERP — Offline-First Saha Satış</td><td class="footer-right">02 / 08</td></tr></table>
        </div>
    </div>

    <!-- SLAYT 3: KAÇAK #2 -->
    <div class="slide slide-break">
        <div class="top-bar"></div>
        <div class="slide-inner">
            <span class="badge">KÂR KAÇAĞI #02 • RİSK &amp; KONKORDATO</span>
            <h2>Borcunu Ödemeyen veya Konkordatodaki Müşteriye Mal Çıkması</h2>
            <p>Excel'de kalan risk limitleri sahada kontrol edilmez; tek bir tahsil edilemeyen sevkiyat tüm ayın kârını siler.</p>
            <div class="box">
                <div class="box-title">Vetra ERP Çözümü — Sistem Seviyesinde Risk Kalkanı</div>
                <ul>
                    <li><strong>Otomatik Blokaj:</strong> Notunda konkordato veya kapalı hesap bulunan 5 cariye satış ve sevkiyat tamamen kilitlenir.</li>
                    <li><strong>Patron Onay / Red Akışı:</strong> Mevcut bakiye + yeni sipariş risk limitini aşarsa sipariş <strong>Patron Onayına</strong> düşer; onaylanmadan depo sevk edemez.</li>
                    <li><strong>İşlem Kaydı (Audit Log):</strong> Kim, hangi siparişi ne zaman onayladı veya reddetti saniyesine kadar kayıt altındadır.</li>
                </ul>
            </div>
        </div>
        <div class="footer">
            <table class="footer-table"><tr><td>Vetra ERP — Cari Risk Kalkanı</td><td class="footer-right">03 / 08</td></tr></table>
        </div>
    </div>

    <!-- SLAYT 4: KAÇAK #3 -->
    <div class="slide slide-break">
        <div class="top-bar"></div>
        <div class="slide-inner">
            <span class="badge">KÂR KAÇAĞI #03 • DEPO &amp; BİRİM HATALARI</span>
            <h2>50 Ton mu, 50 Torba mı, 50 Kg mı? Tutmayan Depo Sayımları</h2>
            <p>İnşaat demiri ton alınıp kilo satılır, çimento 50 kg torbayla gider, seramik kutu/m² çalışır. Tek birimli yazılımlar depo sayımını her ay bozar.</p>
            <div class="box">
                <div class="box-title">Vetra ERP Çözümü — Çift Yönlü Birim Dönüşüm Motoru</div>
                <ul>
                    <li><strong>Açık Birim Seçici:</strong> Sipariş, transfer ve mal alımında kullanıcı birimi seçer; sistem anlık çevirir (<code>2 Ton = 2.000 Kg</code>, <code>500 Kg = 10 Torba</code>).</li>
                    <li><strong>Çoklu Depo (Merkez &amp; OSB):</strong> Depolar arası transfer, kritik stok uyarısı ve geriye dönük tarihsel stok sorgulama.</li>
                    <li><strong>Stok Hareket Ekstresi:</strong> Hangi gün, hangi depoda, hangi irsaliyeyle kaç birim çıktığı şeffafça izlenir.</li>
                </ul>
            </div>
        </div>
        <div class="footer">
            <table class="footer-table"><tr><td>Vetra ERP — Çoklu Depo &amp; Birim Motoru</td><td class="footer-right">04 / 08</td></tr></table>
        </div>
    </div>

    <!-- SLAYT 5: KAÇAK #4 -->
    <div class="slide slide-break">
        <div class="top-bar"></div>
        <div class="slide-inner">
            <span class="badge">KÂR KAÇAĞI #04 • ALACAK &amp; DÖVİZ</span>
            <h2>Geciken Tahsilatlar ve Elle Hesaplanan Euro Kur Farkı</h2>
            <p>Kimin vadesinin 90 günü geçtiğini ve Euro tedarikçiye güncel TL borcunuzun ne kadar arttığını akşam kapanışında görememek nakit krizi yaratır.</p>
            <div class="box">
                <div class="box-title">Vetra ERP Çözümü — FIFO Yaşlandırma &amp; TCMB Kur Farkı</div>
                <ul>
                    <li><strong>FIFO Vade Yaşlandırma:</strong> Açık alacaklar Vadesi Gelmemiş, 0–30, 31–60, 61–90 ve 90+ gün dilimlerinde tek tıkla raporlanır.</li>
                    <li><strong>TCMB Otomatik EUR Kuru:</strong> Euro tedarikçilerin güncel TL karşılığı ve kur farkı TCMB günlük XML servisinden otomatik hesaplanır.</li>
                    <li><strong>Çek Vade &amp; 30G Nakit Akışı:</strong> Yalnızca gerçekten açık faturalar ve portföy çeklerinden 30 günlük kasa giriş tahmini üretilir.</li>
                </ul>
            </div>
        </div>
        <div class="footer">
            <table class="footer-table"><tr><td>Vetra ERP — Finans &amp; Nakit Akışı</td><td class="footer-right">05 / 08</td></tr></table>
        </div>
    </div>

    <!-- SLAYT 6: KAÇAK #5 -->
    <div class="slide slide-break">
        <div class="top-bar"></div>
        <div class="slide-inner">
            <span class="badge">KÂR KAÇAĞI #05 • VERİ GÖÇÜ &amp; e-FATURA</span>
            <h2>"Excel'den Geçemeyiz" Korkusu ve Karmaşık KDV/İskonto</h2>
            <p>Yıllardır biriken bozuk barkodlar, eski %18 KDV oranları, KDV dahil karışmış fiyatlar ve çoklu KDV'li (%1, %10, %20) faturalar geçişi erteler.</p>
            <div class="box">
                <div class="box-title">Vetra ERP Çözümü — Akıllı Excel Göçü &amp; GİB UBL-TR 1.2</div>
                <ul>
                    <li><strong>15 Dakikada Ücretsiz Veri Göçü:</strong> Bozuk birimler, eski %18 KDV'ler, KDV dahil fiyatlar ve hatalı VKN/tarihler otomatik temizlenip raporlanır.</li>
                    <li><strong>Kuruş Mutabakatlı Fatura:</strong> Satır iskontosu + genel iskonto farklı KDV oranlarına oransal dağıtılır; kuruş kayması olmaz.</li>
                    <li><strong>GİB UBL-TR 1.2 XML:</strong> Çoklu KDV <code>TaxSubtotal</code> kırılımı ve UN/ECE birim kodlarıyla standart XML çıktısı üretilir.</li>
                </ul>
            </div>
        </div>
        <div class="footer">
            <table class="footer-table"><tr><td>Vetra ERP — Veri Göçü &amp; e-Dönüşüm</td><td class="footer-right">06 / 08</td></tr></table>
        </div>
    </div>

    <!-- SLAYT 7: PATRON AI -->
    <div class="slide dark slide-break">
        <div class="top-bar"></div>
        <div class="slide-inner">
            <span class="badge">PATRON KARAR DESTEK • SALT-OKUNUR AI</span>
            <h2>Akşam Kapanışında Veritabanınıza Türkçe Soru Sorun</h2>
            <p>Rapor filtreleriyle uğraşmadan, işletmenizin güncel durumunu saniyeler içinde öğrenin.</p>
            <div class="box">
                <div class="box-title">Patron Sorusu:</div>
                <p style="margin-bottom:12pt; color:#ffffff;">"Bu ay en çok borcu olan 5 müşteri kim? Geçen haftaya göre çimento satışı ne durumda?"</p>
                <div class="box-title" style="color:#34d399;">Vetra Patron AI (Read-Only Güvenli):</div>
                <p style="margin-bottom:0; font-size:10.8pt;">Canlı veritabanından anlık borç sıralamasını, 90+ gün gecikmeleri, haftalık çimento satış kıyasını ve 30 günlük nakit girişini raporlar — <strong>hiçbir koşulda kayıt silemez veya değiştiremez</strong>.</p>
            </div>
            <table class="stat-table">
                <tr>
                    <td class="stat-cell"><span class="stat-num">%100</span><span class="stat-lbl">Salt-Okunur Güvenlik<br>(Write/Delete Engelli)</span></td>
                    <td class="stat-cell"><span class="stat-num">30 Gün</span><span class="stat-lbl">Çek + Açık Fatura<br>Nakit Akışı Tahmini</span></td>
                    <td class="stat-cell"><span class="stat-num">Anlık</span><span class="stat-lbl">Ürün Bazında Net<br>İskontolu Kârlılık</span></td>
                </tr>
            </table>
        </div>
        <div class="footer">
            <table class="footer-table"><tr><td>Vetra ERP — Patron Paneli &amp; AI Asistan</td><td class="footer-right">07 / 08</td></tr></table>
        </div>
    </div>

    <!-- SLAYT 8: CTA & PAKETLER -->
    <div class="slide dark slide-break">
        <div class="top-bar"></div>
        <div class="slide-inner">
            <span class="badge">SİVAS &amp; İÇ ANADOLU LANSMAN TEKLİFİ</span>
            <h1>Kendi Excel Listenizle 15 Dakikada Canlı Demo</h1>
            <p>Hiçbir kurulum riski almadan mevcut ürün ve cari listenizi temizleyip size özel canlı ortamı hazırlayalım.</p>
            <table class="stat-table">
                <tr>
                    <td class="stat-cell"><span class="stat-num">790 ₺</span><span class="stat-lbl"><strong>Başlangıç / ay</strong><br>1 Depo • 3 Kullanıcı<br>UBL-TR e-Fatura</span></td>
                    <td class="stat-cell featured"><span class="stat-num">1.390 ₺</span><span class="stat-lbl"><strong>Profesyonel / ay</strong><br>Offline Mobil APK<br>Çoklu Depo &amp; Risk</span></td>
                    <td class="stat-cell"><span class="stat-num">2.490 ₺</span><span class="stat-lbl"><strong>Kurumsal / ay</strong><br>Sınırsız Şube<br>+ Patron AI</span></td>
                </tr>
            </table>
            <div class="box" style="margin-top: 20pt; text-align:center;">
                <div class="box-title" style="font-size:13pt; margin-bottom:6pt;">Ücretsiz Demo &amp; Veri Aktarımı Talebi</div>
                <p style="margin:0 0 4pt 0; font-size:10pt; color:#ffffff;">https://demirtas-yapi-market-erp-production.up.railway.app/tanitim</p>
                <p style="margin:0; font-size:10pt; color:#cbd5e1;">satis@vetraerp.com • Sivas Merkez &amp; OSB • Yıllıkta %20 İndirim</p>
            </div>
        </div>
        <div class="footer">
            <table class="footer-table"><tr><td>Vetra ERP — Yapı Market Ticari İşletim Sistemi</td><td class="footer-right">08 / 08</td></tr></table>
        </div>
    </div>
</body>
</html>
