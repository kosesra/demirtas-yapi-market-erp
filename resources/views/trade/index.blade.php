@extends('layouts.app')
@section('content')
<div id="networkStatusBanner" class="alert alert-success d-flex justify-content-between align-items-center py-2 mb-3">
    <span id="networkStatusText">🟢 Çevrimiçi — Siparişler anında sunucuya iletilir.</span>
    <span id="offlineQueueBadge" class="badge bg-warning text-dark d-none">Bekleyen Offline Sipariş: 0</span>
</div>
@if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
@if($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif

<div class="row g-4">
    <!-- 1. YENİ SİPARİŞ OLUŞTURMA -->
    @if(!auth()->user()->hasRole('depo'))
    <div class="col-md-7">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white fw-bold">1. Yeni Sipariş Oluştur (Satır & Genel İskonto + Risk Kontrolü)</div>
            <div class="card-body">
                <form method="POST" action="{{ route('orders.store') }}">
                    @csrf
                    <div class="row g-2 mb-3">
                        <div class="col-md-5">
                            <label class="form-label small">Müşteri</label>
                            <select name="account_id" class="form-select" required>
                                @foreach($customers as $c)
                                    <option value="{{ $c->id }}">{{ $c->name }} {{ $c->is_blocked ? '[BLOKE]' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Çıkış Deposu</label>
                            <select name="warehouse_id" class="form-select" required>
                                @foreach($warehouses as $w) <option value="{{ $w->id }}">{{ $w->name }}</option> @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Genel İskonto (%)</label>
                            <input type="number" step="0.01" name="general_discount_rate" value="0" class="form-control">
                        </div>
                    </div>

                    <div id="order-items">
                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <select name="items[0][product_id]" class="form-select" required>
                                    @foreach($products as $p)
                                        <option value="{{ $p->id }}">{{ $p->code }} - {{ $p->name }} (₺{{ $p->sale_price }} | %{{ $p->vat_rate }} KDV)</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3"><input type="number" step="0.01" name="items[0][quantity]" class="form-control" placeholder="Miktar" required></div>
                            <div class="col-md-3"><input type="number" step="0.01" name="items[0][discount_rate]" value="0" class="form-control" placeholder="Satır İsk. %"></div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary mb-3" onclick="addOrderLine()">+ Kalem Ekle</button>
                    <button type="submit" class="btn btn-primary w-100">Siparişi Kaydet</button>
                </form>
            </div>
        </div>
    </div>
    @endif

    <!-- 2. TAHSİLAT GİRİŞİ (NAKİT, HAVALE, KK, ÇEK VADESİ) -->
    @if(auth()->user()->hasRole('patron') || auth()->user()->hasRole('muhasebe'))
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-header bg-success text-white fw-bold">4. Tahsilat Girişi & Çek Vadesi</div>
            <div class="card-body">
                <form method="POST" action="{{ route('collections.store') }}">
                    @csrf
                    <div class="mb-2">
                        <select name="account_id" class="form-select" required>
                            @foreach($customers as $c) <option value="{{ $c->id }}">{{ $c->name }}</option> @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <select name="method" class="form-select" required>
                                <option value="cash">Nakit</option>
                                <option value="bank_transfer">Havale / EFT</option>
                                <option value="credit_card">Kredi Kartı</option>
                                <option value="check">Çek (Vadeli)</option>
                            </select>
                        </div>
                        <div class="col-md-6"><input type="number" step="0.01" name="amount" class="form-control" placeholder="Tutar (₺)" required></div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-md-6"><label class="small text-muted">İşlem Tarihi</label><input type="date" name="collection_date" value="{{ date('Y-m-d') }}" class="form-control" required></div>
                        <div class="col-md-6"><label class="small text-muted">Çek Vadesi (Çek ise)</label><input type="date" name="check_due_date" class="form-control"></div>
                    </div>
                    <input type="text" name="check_bank_no" class="form-control mb-2" placeholder="Çek No / Açıklama">
                    <button type="submit" class="btn btn-success w-100">Tahsilatı İşle</button>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>

<!-- SİPARİŞLER VE KISMİ SEVKİYAT -->
<div class="card shadow-sm mt-4">
    <div class="card-header fw-bold">2. Siparişler & Kısmi İrsaliye Sevkiyatı</div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Sipariş No</th>
                    <th>Müşteri</th>
                    <th>Depo</th>
                    <th>Genel Toplam</th>
                    <th>Durum</th>
                    <th>İşlem / Kısmi Sevk</th>
                </tr>
            </thead>
            <tbody>
                @foreach($orders as $o)
                <tr>
                    <td class="fw-bold">{{ $o->order_no }}</td>
                    <td>{{ $o->account_name }}</td>
                    <td>{{ $o->warehouse_name }}</td>
                    <td>₺{{ number_format($o->grand_total, 2, ',', '.') }}</td>
                    <td>
                        @if($o->status === 'pending_approval') <span class="badge bg-danger">Patron Onayı Bekliyor</span>
                        @elseif($o->status === 'approved') <span class="badge bg-primary">Onaylı</span>
                        @elseif($o->status === 'partially_shipped') <span class="badge bg-warning text-dark">Kısmi Sevk Edildi</span>
                        @else <span class="badge bg-success">Tamamlandı</span> @endif
                    </td>
                    <td>
                        @if($o->status === 'pending_approval' && auth()->user()->hasRole('patron'))
                            <form method="POST" action="{{ route('orders.approve', $o->id) }}">@csrf <button class="btn btn-sm btn-danger">Risk Limitini Onayla</button></form>
                        @elseif(in_array($o->status, ['approved', 'partially_shipped']) && (auth()->user()->hasRole('patron') || auth()->user()->hasRole('depo')))
                            <form method="POST" action="{{ route('orders.ship', $o->id) }}" class="d-flex flex-column gap-1">
                                @csrf
                                @php $oItems = DB::table('order_items')->join('products','order_items.product_id','=','products.id')->where('order_id',$o->id)->select('order_items.*','products.name')->get(); @endphp
                                @foreach($oItems as $oi)
                                    @if($oi->quantity > $oi->shipped_quantity)
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">{{ $oi->name }} (Kalan: {{ (float)($oi->quantity - $oi->shipped_quantity) }})</span>
                                        <input type="number" step="0.01" max="{{ $oi->quantity - $oi->shipped_quantity }}" name="ship_qty[{{ $oi->id }}]" value="{{ (float)($oi->quantity - $oi->shipped_quantity) }}" class="form-control">
                                    </div>
                                    @endif
                                @endforeach
                                <button class="btn btn-sm btn-warning">İrsaliye Kes & Sevk Et</button>
                            </form>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- İRSALİYELER VE FATURALAR (UBL-TR XML) -->
<div class="row g-4 mt-2">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header fw-bold">3. İrsaliyeler (Faturalaştırma)</div>
            <table class="table table-sm mb-0">
                <thead><tr><th>İrsaliye No</th><th>Sipariş</th><th>Müşteri</th><th>İşlem</th></tr></thead>
                <tbody>
                    @foreach($waybills as $w)
                    <tr>
                        <td>{{ $w->waybill_no }}</td>
                        <td>{{ $w->order_no }}</td>
                        <td>{{ $w->account_name }}</td>
                        <td>
                            @if(!$w->is_invoiced && (auth()->user()->hasRole('patron') || auth()->user()->hasRole('muhasebe')))
                                <form method="POST" action="{{ route('waybills.invoice', $w->id) }}">@csrf <button class="btn btn-xs btn-primary btn-sm">Fatura Kes</button></form>
                            @else
                                <span class="badge bg-success">Faturalandı</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header fw-bold">Kesilen Faturalar & GİB UBL-TR 1.2 XML</div>
            <table class="table table-sm mb-0">
                <thead><tr><th>Fatura No</th><th>Müşteri</th><th>Tutar</th><th>e-Fatura</th></tr></thead>
                <tbody>
                    @foreach($invoices as $inv)
                    <tr>
                        <td>{{ $inv->invoice_no }}</td>
                        <td>{{ $inv->account_name }}</td>
                        <td>₺{{ number_format($inv->grand_total, 2, ',', '.') }}</td>
                        <td><a href="{{ route('invoices.ubl', $inv->id) }}" class="btn btn-sm btn-outline-dark">UBL-TR XML İndir</a></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
let lineIdx = 1;
function addOrderLine() {
    const container = document.getElementById('order-items');
    const firstRow = container.children[0].cloneNode(true);
    firstRow.querySelectorAll('select, input').forEach(el => {
        el.name = el.name.replace('[0]', '[' + lineIdx + ']');
        if (el.tagName === 'INPUT') el.value = el.name.includes('discount') ? '0' : '';
    });
    container.appendChild(firstRow);
    lineIdx++;
}
</script>
<script>
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js').catch(() => {});
}

function generateUUID() {
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
        const r = Math.random() * 16 | 0;
        return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16);
    });
}

const QUEUE_KEY = 'demirtas_offline_orders_v1';
const getQueue = () => JSON.parse(localStorage.getItem(QUEUE_KEY) || '[]');
const saveQueue = (q) => {
    localStorage.setItem(QUEUE_KEY, JSON.stringify(q));
    const badge = document.getElementById('offlineQueueBadge');
    if (badge) {
        badge.classList.toggle('d-none', q.length === 0);
        badge.textContent = `Bekleyen Offline Sipariş: ${q.length}`;
    }
};

function updateNetworkUI() {
    const banner = document.getElementById('networkStatusBanner');
    const text = document.getElementById('networkStatusText');
    if (!banner || !text) return;

    if (navigator.onLine) {
        banner.className = 'alert alert-success d-flex justify-content-between align-items-center py-2 mb-3';
        text.textContent = '🟢 Çevrimiçi — Siparişler anında sunucuya iletilir.';
        syncOfflineOrders();
    } else {
        banner.className = 'alert alert-warning d-flex justify-content-between align-items-center py-2 mb-3';
        text.textContent = '🟠 Çevrimdışı Mod — Sipariş cihaz hafızasına kaydedilecek, internet gelince otomatik gönderilecek.';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    updateNetworkUI();
    saveQueue(getQueue());

    const orderForm = document.querySelector('form[action$="/orders"]');
    if (!orderForm) return;

    const uuidInput = document.createElement('input');
    uuidInput.type = 'hidden';
    uuidInput.name = 'client_uuid';
    uuidInput.value = generateUUID();
    orderForm.appendChild(uuidInput);

    orderForm.addEventListener('submit', function(e) {
        if (!navigator.onLine) {
            e.preventDefault();
            const formData = new FormData(orderForm);
            const payload = { items: [] };

            formData.forEach((value, key) => {
                const match = key.match(/^items\[(\d+)\]\[(\w+)\]$/);
                if (match) {
                    const idx = parseInt(match[1], 10);
                    if (!payload.items[idx]) payload.items[idx] = {};
                    payload.items[idx][match[2]] = value;
                } else {
                    payload[key] = value;
                }
            });
            payload.items = payload.items.filter(Boolean);

            const q = getQueue();
            q.push(payload);
            saveQueue(q);

            alert('İnternet yok! Siparişiniz cihaz hafızasına güvenle kaydedildi. İnternet bağlandığında otomatik merkeze iletilecektir.');
            orderForm.reset();
            uuidInput.value = generateUUID();
        }
    });
});

async function syncOfflineOrders() {
    const q = getQueue();
    if (q.length === 0 || !navigator.onLine) return;

    const remaining = [];
    for (const item of q) {
        try {
            const res = await fetch('{{ route("orders.store") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': item._token
                },
                body: JSON.stringify(item)
            });
            if (!res.ok) remaining.push(item);
        } catch {
            remaining.push(item);
        }
    }

    saveQueue(remaining);
    if (remaining.length === 0) {
        alert('✅ Bekleyen çevrimdışı siparişler başarıyla sunucuya aktarıldı!');
        window.location.reload();
    }
}

window.addEventListener('online', updateNetworkUI);
window.addEventListener('offline', updateNetworkUI);
</script>
@endsection