@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0">Patron Karar Destek Paneli & AI Asistan</h3>
    <span class="badge bg-dark fs-6">30 Günlük Beklenen Nakit Girişi: ₺{{ number_format($cashFlowForecast['total_expected_30d'], 2, ',', '.') }}</span>
</div>

<!-- 1. GÜNLÜK / AYLIK SATIŞ & TAHSİLAT KARTLARI -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm bg-primary text-white">
            <div class="card-body">
                <div class="small opacity-75">Bugünkü Satış (Fatura)</div>
                <div class="fs-4 fw-bold">₺{{ number_format($metrics['daily_sales'], 2, ',', '.') }}</div>
                <small>Bu Ay: ₺{{ number_format($metrics['monthly_sales'], 2, ',', '.') }}</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm bg-success text-white">
            <div class="card-body">
                <div class="small opacity-75">Bugünkü Tahsilat</div>
                <div class="fs-4 fw-bold">₺{{ number_format($metrics['daily_collections'], 2, ',', '.') }}</div>
                <small>Bu Ay: ₺{{ number_format($metrics['monthly_collections'], 2, ',', '.') }}</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm bg-warning text-dark">
            <div class="card-body">
                <div class="small">30 Günlük Fatura Tahsilat Beklentisi</div>
                <div class="fs-4 fw-bold">₺{{ number_format($cashFlowForecast['expected_from_invoices'], 2, ',', '.') }}</div>
                <small>{{ $upcomingInvoices->count() }} adet açık vade</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm bg-info text-dark">
            <div class="card-body">
                <div class="small">30 Günlük Vadeli Çek Girişi</div>
                <div class="fs-4 fw-bold">₺{{ number_format($cashFlowForecast['expected_from_checks'], 2, ',', '.') }}</div>
                <small>{{ $upcomingChecks->count() }} adet portföy çeki</small>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- MODÜL 09: DOĞAL DİLLE YAPAY ZEKÂ ASİSTANI (SALT OKUNUR) -->
    <div class="col-md-6">
        <div class="card shadow-sm border-info h-100">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                <span class="fw-bold">Yapay Zekâ İş Zekâsı Asistanı</span>
                <span class="badge bg-info text-dark">Salt Okunur (Read-Only)</span>
            </div>
            <div class="card-body d-flex flex-column">
                <div id="ai-chat-box" class="bg-light border rounded p-3 mb-3 flex-grow-1" style="min-height: 220px; max-height: 300px; overflow-y: auto; white-space: pre-line;">
                    <div class="text-muted small">Merhaba Ahmet Bey! Veritabanına salt okunur bağlıyım. Bana işletmeyle ilgili soru sorabilirsiniz:
                    • "En borçlu 5 müşteri kim?"
                    • "Kritik stoktaki ürünler hangileri?"
                    • "Bugünkü satış ve ciro durumumuz nedir?"
                    • "Bloke edilmiş cariler hangileri?"</div>
                </div>
                <div class="input-group">
                    <input type="text" id="ai-question" class="form-control" placeholder="Sorunuzu yazın..." onkeypress="if(event.key==='Enter') sendAiQuestion()">
                    <button class="btn btn-info fw-bold" onclick="sendAiQuestion()">Sor</button>
                </div>
            </div>
        </div>
    </div>

    <!-- EN ÇOK KÂR GETİREN ÜRÜNLER -->
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-header fw-bold">En Çok Kâr Getiren Ürünler</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Ürün</th>
                            <th class="text-end">Birim Kâr</th>
                            <th class="text-end">Satılan</th>
                            <th class="text-end">Toplam Kâr</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($topProfitProducts as $tp)
                        <tr>
                            <td class="small">{{ $tp->name }}</td>
                            <td class="text-end">₺{{ number_format($tp->unit_profit, 2, ',', '.') }}</td>
                            <td class="text-end">{{ (float)$tp->sold_qty }}</td>
                            <td class="text-end fw-bold text-success">₺{{ number_format($tp->realized_profit, 2, ',', '.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
async function sendAiQuestion() {
    const input = document.getElementById('ai-question');
    const chatBox = document.getElementById('ai-chat-box');
    const question = input.value.trim();
    if (!question) return;

    chatBox.innerHTML += `\n\n<div class="fw-bold text-primary">Siz: ${question}</div>`;
    input.value = '';

    const response = await fetch("{{ route('patron.ai') }}", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ question })
    });

    const data = await response.json();
    chatBox.innerHTML += `<div class="mt-1 p-2 bg-white border rounded"><strong>AI Asistan:</strong>\n${data.answer}</div>`;
    chatBox.scrollTop = chatBox.scrollHeight;
}
</script>
@endsection