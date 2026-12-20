@extends('layouts.app')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="mb-0">Patron Karar Destek Paneli &amp; Vetra Zeka</h3>
        <small class="text-muted">TCMB EUR: {{ number_format($eurInfo['rate'], 4, ',', '.') }} ₺ ({{ $eurInfo['date'] }})</small>
    </div>
    <span class="badge bg-dark fs-6">30 Günlük Beklenen Nakit Girişi: ₺{{ number_format($cashFlowForecast['total_expected_30d'], 2, ',', '.') }}</span>
</div>

<!-- 1. GÜNLÜK / AYLIK SATIŞ, TAHSİLAT, VADESİ GEÇEN ALACAK & 30G NAKİT AKIŞI -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm bg-primary text-white h-100">
            <div class="card-body">
                <div class="small opacity-75">Bugünkü Satış (Fatura)</div>
                <div class="fs-4 fw-bold">₺{{ number_format($metrics['daily_sales'], 2, ',', '.') }}</div>
                <small>Bu Ay: ₺{{ number_format($metrics['monthly_sales'], 2, ',', '.') }}</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm bg-success text-white h-100">
            <div class="card-body">
                <div class="small opacity-75">Bugünkü Tahsilat</div>
                <div class="fs-4 fw-bold">₺{{ number_format($metrics['daily_collections'], 2, ',', '.') }}</div>
                <small>Bu Ay: ₺{{ number_format($metrics['monthly_collections'], 2, ',', '.') }}</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm bg-danger text-white h-100">
            <div class="card-body">
                <div class="small opacity-75">Vadesi Geçmiş Alacaklar</div>
                <div class="fs-4 fw-bold">₺{{ number_format($overdueSummary['overdue_total'], 2, ',', '.') }}</div>
                <small>90+ Gün Kritik: ₺{{ number_format($overdueSummary['over_90_total'], 2, ',', '.') }}</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm bg-warning text-dark h-100">
            <div class="card-body">
                <div class="small">30 Günlük Nakit Akışı Tahmini</div>
                <div class="fs-4 fw-bold">₺{{ number_format($cashFlowForecast['total_expected_30d'], 2, ',', '.') }}</div>
                <small>Açık Fatura: ₺{{ number_format($cashFlowForecast['expected_from_invoices'], 2, ',', '.') }} | Çek: ₺{{ number_format($cashFlowForecast['expected_from_checks'], 2, ',', '.') }}</small>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- MODÜL 09: DOĞAL DİLLE YAPAY ZEKÂ ASİSTANI (SALT OKUNUR, XSS GÜVENLİ) -->
    <div class="col-lg-6">
        <div class="card shadow-sm border-info h-100">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                <span class="fw-bold">Vetra Zeka</span>
                <span class="badge bg-info text-dark">
                    {{ $hasGeminiKey ? 'Gemini LLM • Salt Okunur' : 'Canlı Analiz • Salt Okunur' }}
                </span>
            </div>
            <div class="card-body d-flex flex-column">
                <div id="ai-chat-box" class="bg-light border rounded p-3 mb-2 flex-grow-1" style="min-height: 230px; max-height: 320px; overflow-y: auto; white-space: pre-line;">
                    <div class="text-muted small">Merhaba Ahmet Bey! Ben Vetra Zeka. Veritabanına yalnızca salt okunur (read-only) erişiyorum. Aşağıdaki hızlı sorulardan birini seçebilir veya kendi sorunuzu yazabilirsiniz.</div>
                </div>
                <div class="d-flex flex-wrap gap-1 mb-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm py-0" onclick="quickAsk('Bu ay en çok borcu olan 5 müşteri kim?')">En borçlu 5 müşteri</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm py-0" onclick="quickAsk('Geçen haftaya göre çimento satışı ne durumda?')">Çimento haftalık</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm py-0" onclick="quickAsk('Kritik stoktaki ürünler hangileri?')">Kritik stoklar</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm py-0" onclick="quickAsk('Euro tedarikçi bakiyeleri ve TCMB kuru nedir?')">Euro / TCMB</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm py-0" onclick="quickAsk('Önümüzdeki 30 gün nakit akışı ve çek durumu nedir?')">30G Nakit Akışı</button>
                </div>
                <div class="input-group">
                    <input type="text" id="ai-question" class="form-control" placeholder="Doğal dilde sorunuzu yazın..." onkeypress="if(event.key==='Enter') sendAiQuestion()">
                    <button class="btn btn-info fw-bold" id="aiSendBtn" onclick="sendAiQuestion()">Sor</button>
                </div>
            </div>
        </div>
    </div>

    <!-- EN ÇOK KÂR GETİREN ÜRÜNLER (GERÇEKLEŞEN FATURALI & İSKONTOLU) -->
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header fw-bold d-flex justify-content-between">
                <span>Ürün Bazında Kârlılık (Net İskontolu)</span>
                <a href="{{ route('accounts.aging') }}" class="small text-decoration-none">Yaşlandırma Raporu →</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Ürün</th>
                            <th class="text-end">Birim Kâr</th>
                            <th class="text-end">Faturalanan</th>
                            <th class="text-end">Gerçekleşen Kâr</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($topProfitProducts as $tp)
                        <tr>
                            <td class="small">{{ $tp->name }}</td>
                            <td class="text-end">₺{{ number_format($tp->unit_profit, 2, ',', '.') }}/{{ $tp->unit }}</td>
                            <td class="text-end">{{ (float)$tp->sold_qty }} {{ $tp->unit }}</td>
                            <td class="text-end fw-bold text-success">₺{{ number_format($tp->realized_profit, 2, ',', '.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- VADESİ GEÇEN EN BÜYÜK ALACAKLAR VE 30G ÇEK/FATURA LİSTESİ -->
<div class="row g-4 mt-1">
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header fw-bold text-danger">Vadesi Geçmiş En Yüksek Alacaklar (İlk 5)</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Müşteri</th><th class="text-end">90+ Gün</th><th class="text-end">Vadesi Geçen</th></tr></thead>
                    <tbody>
                        @forelse($overdueSummary['top_overdue'] as $ov)
                        <tr>
                            <td><a href="{{ route('accounts.show', $ov['account']->id) }}" class="text-decoration-none">{{ $ov['account']->name }}</a></td>
                            <td class="text-end text-danger fw-semibold">₺{{ number_format($ov['buckets']['90_plus'], 2, ',', '.') }}</td>
                            <td class="text-end fw-bold">₺{{ number_format($ov['overdue_total'], 2, ',', '.') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center text-muted py-3">Vadesi geçmiş alacak bulunmuyor.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header fw-bold">Önümüzdeki 30 Gün: Açık Faturalar &amp; Portföy Çekleri</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Vade Tarihi</th><th>Tür / Belge</th><th>Müşteri</th><th class="text-end">Beklenen Tutar</th></tr></thead>
                    <tbody>
                        @foreach($upcomingInvoices as $inv)
                        <tr>
                            <td>{{ $inv->due_date }}</td>
                            <td><span class="badge bg-primary">Açık Fatura</span> {{ $inv->invoice_no }}</td>
                            <td class="small">{{ $inv->account_name }}</td>
                            <td class="text-end fw-semibold">₺{{ number_format($inv->open_amount, 2, ',', '.') }}</td>
                        </tr>
                        @endforeach
                        @foreach($upcomingChecks as $chk)
                        <tr>
                            <td>{{ $chk->check_due_date }}</td>
                            <td><span class="badge bg-warning text-dark">Çek</span> {{ $chk->receipt_no }}</td>
                            <td class="small">{{ $chk->account_name }}</td>
                            <td class="text-end fw-semibold">₺{{ number_format($chk->amount, 2, ',', '.') }}</td>
                        </tr>
                        @endforeach
                        @if($upcomingInvoices->isEmpty() && $upcomingChecks->isEmpty())
                        <tr><td colspan="4" class="text-center text-muted py-3">Önümüzdeki 30 gün içinde vadesi gelen açık fatura veya çek bulunmuyor.</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function quickAsk(text) {
    const input = document.getElementById('ai-question');
    if (input) {
        input.value = text;
        sendAiQuestion();
    }
}

function appendChatMessage(label, body, className) {
    const chatBox = document.getElementById('ai-chat-box');
    const wrapper = document.createElement('div');
    wrapper.className = className;

    const strong = document.createElement('strong');
    strong.textContent = label + ' ';
    wrapper.appendChild(strong);

    const span = document.createElement('span');
    span.textContent = body;
    wrapper.appendChild(span);

    chatBox.appendChild(wrapper);
    chatBox.scrollTop = chatBox.scrollHeight;
}

async function sendAiQuestion() {
    const input = document.getElementById('ai-question');
    const btn = document.getElementById('aiSendBtn');
    const question = input.value.trim();
    if (!question) return;

    appendChatMessage('Siz:', question, 'mt-2 fw-semibold text-primary');
    input.value = '';
    if (btn) btn.disabled = true;

    try {
        const response = await fetch("{{ route('patron.ai') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ question })
        });
        const data = await response.json();
        appendChatMessage('Vetra Zeka:\n', data.answer || 'Yanıt alınamadı.', 'mt-1 p-2 bg-white border rounded small');
    } catch {
        appendChatMessage('Sistem:', 'Bağlantı hatası oluştu, lütfen tekrar deneyin.', 'mt-1 p-2 bg-danger-subtle border rounded small');
    } finally {
        if (btn) btn.disabled = false;
    }
}
</script>
@endsection
