<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Vetra ERP — Tek Sayfalık Kurumsal Ürün Broşürü</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        body { font-family: 'Segoe UI', system-ui, sans-serif; color: #1e293b; background: #f1f5f9; }
        .a4-sheet { max-width: 210mm; min-height: 277mm; margin: 16px auto; background: #fff; padding: 28px 32px; box-shadow: 0 10px 30px rgba(0,0,0,0.12); border-radius: 6px; }
        @media print {
            body { background: #fff; }
            .a4-sheet { margin: 0; padding: 0; box-shadow: none; width: 100%; max-width: 100%; }
            .no-print { display: none !important; }
        }
        .hero-box { background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #fff; border-radius: 12px; padding: 22px 26px; }
        .accent-badge { background: #d97706; color: #fff; font-weight: 700; font-size: 0.75rem; padding: 4px 10px; border-radius: 20px; }
        .mod-card { border: 1px solid #e2e8f0; border-left: 4px solid #d97706; border-radius: 8px; padding: 10px 14px; height: 100%; }
        .price-card { border: 1px solid #cbd5e1; border-radius: 8px; padding: 12px; text-align: center; }
        .price-card.featured { border: 2px solid #d97706; background: #fffbeb; }
    </style>
</head>
<body>
    <div class="container text-center mt-3 no-print d-flex justify-content-center gap-2">
        <a href="{{ route('brosur.pdf') }}" class="btn btn-dark fw-bold px-4 shadow-sm">
            <i class="bi bi-download me-2"></i>Tek Sayfa A4 PDF İndir
        </a>
        <button onclick="window.print()" class="btn btn-warning fw-bold px-4 shadow-sm">
            <i class="bi bi-printer-fill me-2"></i>Yazdır (Ctrl + P)
        </button>
    </div>

    <div class="a4-sheet">
        <!-- Üst Başlık ve Logo -->
        <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
            <img src="/vetra-logo.svg" alt="Vetra ERP" style="height: 52px;">
            <div class="text-end">
                <span class="accent-badge">YAPI MARKET &amp; HIRDAVAT TOPTANCILARINA ÖZEL</span>
                <div class="small text-muted mt-1">www.vetraerp.com | Sivas &amp; İç Anadolu Bölge Lansmanı</div>
            </div>
        </div>

        <!-- Değer Önerisi -->
        <div class="hero-box mb-3">
            <h4 class="fw-bold mb-2">Şantiyede İnternet Kesilse Bile Satışınız Durmaz, Riskli Cariye Mal Çıkmaz.</h4>
            <p class="small text-light opacity-75 mb-0">
                Vetra ERP; klasik ön muhasebe programlarının yetersiz kaldığı saha satışı, çoklu depo yönetimi, çift birim dönüşümü ve konkordato/risk blokajını tek platformda birleştiren yeni nesil ticari işletim sistemidir.
            </p>
        </div>

        <!-- 4 Temel Çözüm -->
        <h6 class="fw-bold text-uppercase text-secondary mb-2" style="letter-spacing: 0.5px;">Neden Yapı Marketler Vetra ERP'yi Seçiyor?</h6>
        <div class="row g-2 mb-3">
            <div class="col-6">
                <div class="mod-card">
                    <div class="fw-bold small mb-1"><i class="bi bi-wifi-off text-warning me-1"></i> Offline-First Android Saha Satışı</div>
                    <p class="small text-muted mb-0" style="font-size: 0.78rem;">Şantiye ve depolarda internet kopsa bile plasiyer sipariş girer; bağlantı geldiği an siparişler merkez onayına düşer.</p>
                </div>
            </div>
            <div class="col-6">
                <div class="mod-card">
                    <div class="fw-bold small mb-1"><i class="bi bi-shield-lock text-warning me-1"></i> Konkordato &amp; Risk Limiti Kalkanı</div>
                    <p class="small text-muted mb-0" style="font-size: 0.78rem;">Risk limitini aşan veya konkordato/kapalı hesap notu bulunan carilere yeni sipariş ve sevkiyatı sistem otomatik engeller.</p>
                </div>
            </div>
            <div class="col-6">
                <div class="mod-card">
                    <div class="fw-bold small mb-1"><i class="bi bi-boxes text-warning me-1"></i> Çoklu Depo &amp; Torba ↔ Kg Dönüşümü</div>
                    <p class="small text-muted mb-0" style="font-size: 0.78rem;">Merkez ve şantiye depolarını anlık yönetin; Torba/Kg, Ton/Kg ve Kova/Lt dönüşümleri ile UBL-TR e-Faturayı tek tıkla üretin.</p>
                </div>
            </div>
            <div class="col-6">
                <div class="mod-card">
                    <div class="fw-bold small mb-1"><i class="bi bi-robot text-warning me-1"></i> Vetra Zeka &amp; Akıllı Excel Göçü</div>
                    <p class="small text-muted mb-0" style="font-size: 0.78rem;">Eski Excel kayıtlarınızı 15 dakikada ücretsiz temizleyip aktarıyoruz. Vade yaşlandırma ve alacakları Vetra Zeka'ya Türkçe sorun.</p>
                </div>
            </div>
        </div>

        <!-- Pilot Referans -->
        <div class="alert alert-secondary py-2 px-3 mb-3 d-flex justify-content-between align-items-center">
            <div style="font-size: 0.8rem;">
                <strong><i class="bi bi-award-fill text-warning me-1"></i>Canlı Pilot Referans (Demirtaş Yapı Market — Sivas):</strong>
                498 stok kartı, 312 cari hesap ve 2 depo bakiyesi sıfır mizan farkıyla aktarıldı; 5 riskli cari otomatik bloke edildi.
            </div>
        </div>

        <!-- Paketler -->
        <h6 class="fw-bold text-uppercase text-secondary mb-2" style="letter-spacing: 0.5px;">Aylık Şeffaf Paketler (Yıllıkta %20 İndirim)</h6>
        <div class="row g-2 mb-3">
            <div class="col-4">
                <div class="price-card">
                    <div class="fw-bold small">Başlangıç (Tek Depo)</div>
                    <div class="fs-5 fw-bold text-dark my-1">790 ₺<span class="fs-6 fw-normal text-muted">/ay</span></div>
                    <div class="text-muted" style="font-size: 0.72rem;">3 Kullanıcı • 1 Depo • UBL-TR e-Fatura • Vade Yaşlandırma</div>
                </div>
            </div>
            <div class="col-4">
                <div class="price-card featured">
                    <span class="badge bg-warning text-dark" style="font-size: 0.65rem;">EN ÇOK TERCİH EDİLEN</span>
                    <div class="fw-bold small">Profesyonel Saha &amp; Depo</div>
                    <div class="fs-5 fw-bold text-dark my-1">1.390 ₺<span class="fs-6 fw-normal text-muted">/ay</span></div>
                    <div class="text-muted" style="font-size: 0.72rem;">10 Kullanıcı • Offline Android APK • Çoklu Depo • Risk Blokajı</div>
                </div>
            </div>
            <div class="col-4">
                <div class="price-card">
                    <div class="fw-bold small">Kurumsal &amp; Vetra Zeka</div>
                    <div class="fs-5 fw-bold text-dark my-1">2.490 ₺<span class="fs-6 fw-normal text-muted">/ay</span></div>
                    <div class="text-muted" style="font-size: 0.72rem;">Sınırsız Kullanıcı &amp; Depo • Vetra Zeka Asistanı • TCMB Kur</div>
                </div>
            </div>
        </div>

        <!-- Alt İletişim & Demo CTA -->
        <div class="border-top pt-2 d-flex justify-content-between align-items-center" style="font-size: 0.78rem;">
            <div>
                <strong>Ücretsiz Canlı Demo &amp; Excel Veri Aktarımı:</strong><br>
                <span class="text-muted">https://demirtas-yapi-market-erp-production.up.railway.app/tanitim</span>
            </div>
            <div class="text-end">
                <strong>Kurumsal Satış Ekibi</strong><br>
                <span class="text-muted">satis@vetraerp.com | Sivas Teknokent / Merkez</span>
            </div>
        </div>
    </div>
</body>
</html>
