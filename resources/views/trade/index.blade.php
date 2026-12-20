@extends('layouts.app')
@section('content')
<div id="networkStatusBanner" class="alert alert-success d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 mb-3">
    <span id="networkStatusText">🟢 Çevrimiçi — Siparişler anında sunucuya iletilir.</span>
    <div class="d-flex align-items-center gap-2">
        <span id="offlineQueueBadge" class="badge bg-warning text-dark d-none">Bekleyen Offline Sipariş: 0</span>
        <button type="button" id="syncNowBtn" class="btn btn-sm btn-outline-dark d-none" onclick="syncOfflineOrders()">Şimdi Gönder</button>
    </div>
</div>
@if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
@if($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif

<div class="row g-4">
    <!-- 1. YENİ SİPARİŞ OLUŞTURMA -->
    @if(!auth()->user()->hasRole('depo'))
    <div class="col-lg-{{ (auth()->user()->hasRole('patron') || auth()->user()->hasRole('muhasebe')) ? '7' : '12' }}">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                <span class="fw-bold">1. Yeni Sipariş Oluştur (Birim Dönüşümlü + Risk & İskonto Hesaplı)</span>
                <span class="badge bg-warning text-dark">Canlı Hesaplama</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('orders.store') }}" id="newOrderForm">
                    @csrf
                    <div class="row g-2 mb-2">
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Müşteri</label>
                            <select name="account_id" id="orderCustomerSelect" class="form-select" required>
                                @foreach($customers as $c)
                                    <option value="{{ $c->id }}"
                                        data-balance="{{ $c->current_balance }}"
                                        data-limit="{{ $c->risk_limit ?? '' }}"
                                        data-unlimited="{{ $c->is_unlimited_risk ? '1' : '0' }}"
                                        data-blocked="{{ $c->is_blocked ? '1' : '0' }}"
                                        data-currency="{{ $c->currency }}"
                                        data-notes="{{ $c->notes ?? '' }}">
                                        {{ $c->code }} - {{ $c->name }} {{ $c->is_blocked ? '[BLOKE]' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Çıkış Deposu</label>
                            <select name="warehouse_id" id="orderWarehouseSelect" class="form-select" required>
                                @foreach($warehouses as $w)
                                    <option value="{{ $w->id }}">{{ $w->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Genel İskonto (%)</label>
                            <input type="number" step="0.01" min="0" max="100" name="general_discount_rate" id="generalDiscountInput" value="0" class="form-control">
                        </div>
                    </div>

                    <!-- Müşteri Canlı Bakiye & Risk Durumu Kartı -->
                    <div id="customerRiskCard" class="alert alert-light border py-2 px-3 mb-3 small"></div>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-bold text-uppercase text-secondary">Sipariş Kalemleri</span>
                        <span class="small text-muted">Miktarı ana birim veya ikincil birimle (Torba/Kg, Ton/Kg) girebilirsiniz.</span>
                    </div>

                    <div id="order-items">
                        <div class="order-line border rounded p-2 mb-2 bg-light" data-line-index="0">
                            <div class="row g-2 align-items-end">
                                <div class="col-md-5">
                                    <label class="form-label small mb-1">Ürün</label>
                                    <select name="items[0][product_id]" class="form-select form-select-sm product-select" required>
                                        @foreach($products as $p)
                                            <option value="{{ $p->id }}">
                                                {{ $p->code }} - {{ $p->name }} (₺{{ number_format($p->sale_price, 2, ',', '.') }}/{{ $p->unit }} | %{{ $p->vat_rate }} KDV)
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small mb-1">Miktar ve Birim</label>
                                    <div class="input-group input-group-sm">
                                        <input type="number" step="0.001" min="0.001" name="items[0][quantity]" class="form-control qty-input" placeholder="Miktar" required>
                                        <select name="items[0][unit]" class="form-select unit-select" style="max-width: 95px;"></select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small mb-1">Satır İsk. (%)</label>
                                    <input type="number" step="0.01" min="0" max="100" name="items[0][discount_rate]" value="0" class="form-control form-control-sm disc-input">
                                </div>
                                <div class="col-md-2 text-end">
                                    <div class="small text-muted">Satır Toplam</div>
                                    <div class="fw-bold text-dark line-total-display">₺0,00</div>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-1 pt-1 border-top">
                                <small class="text-primary line-unit-helper"></small>
                                <button type="button" class="btn btn-link btn-sm text-danger p-0 remove-line-btn d-none">Satırı Sil</button>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="addOrderLine()">+ Kalem Ekle</button>
                        <div class="text-end small">
                            <span class="me-3">Ara Toplam: <strong id="liveSubtotal">₺0,00</strong></span>
                            <span class="me-3 text-danger">İskonto: <strong id="liveDiscount">₺0,00</strong></span>
                            <span class="me-3">KDV: <strong id="liveVat">₺0,00</strong></span>
                            <span class="fs-6 text-primary">Genel Toplam: <strong id="liveGrandTotal">₺0,00</strong></span>
                        </div>
                    </div>

                    <button type="submit" id="submitOrderBtn" class="btn btn-primary w-100 fw-semibold">Siparişi Kaydet</button>
                </form>
            </div>
        </div>
    </div>
    @endif

    <!-- 2. TAHSİLAT GİRİŞİ (NAKİT, HAVALE, KK, ÇEK VADESİ) -->
    @if(auth()->user()->hasRole('patron') || auth()->user()->hasRole('muhasebe'))
    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-header bg-success text-white fw-bold">4. Tahsilat Girişi & Çek Vadesi</div>
            <div class="card-body">
                <form method="POST" action="{{ route('collections.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Müşteri</label>
                        <select name="account_id" class="form-select" required>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}">
                                    {{ $c->code }} - {{ $c->name }} (Bakiye: {{ number_format($c->current_balance, 2, ',', '.') }} {{ $c->currency }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Tahsilat Yöntemi</label>
                            <select name="method" id="collectionMethodSelect" class="form-select" required>
                                <option value="cash">Nakit</option>
                                <option value="bank_transfer">Havale / EFT</option>
                                <option value="credit_card">Kredi Kartı</option>
                                <option value="check">Çek (Vadeli)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Tutar (₺)</label>
                            <input type="number" step="0.01" min="0.01" name="amount" class="form-control" placeholder="0,00" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <label class="small text-muted">İşlem Tarihi</label>
                            <input type="date" name="collection_date" value="{{ date('Y-m-d') }}" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="small text-muted">Çek Vadesi <span id="checkDueReq" class="text-danger d-none">*</span></label>
                            <input type="date" name="check_due_date" id="checkDueDateInput" class="form-control">
                        </div>
                    </div>
                    <input type="text" name="check_bank_no" class="form-control mb-2" placeholder="Çek No / Banka / Referans">
                    <input type="text" name="description" class="form-control mb-3" placeholder="Açıklama (Opsiyonel)">
                    <button type="submit" class="btn btn-success w-100 fw-semibold">Tahsilatı İşle</button>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>

<!-- SİPARİŞLER VE KISMİ SEVKİYAT -->
<div class="card shadow-sm mt-4">
    <div class="card-header fw-bold d-flex justify-content-between align-items-center">
        <span>2. Siparişler & Kısmi İrsaliye Sevkiyatı</span>
        <span class="small text-muted">Tüm miktarlar ürünün ana ve ikincil birimiyle gösterilir</span>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Sipariş No</th>
                    <th>Müşteri & Depo</th>
                    <th>Kalemler (Birimli)</th>
                    <th class="text-end">Genel Toplam</th>
                    <th>Durum</th>
                    <th style="min-width: 280px;">İşlem / Kısmi Sevk</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $o)
                @php $oItems = $orderItemsByOrder->get($o->id, collect()); @endphp
                <tr>
                    <td class="fw-bold">
                        {{ $o->order_no }}
                        <div class="small text-muted fw-normal">{{ \Carbon\Carbon::parse($o->created_at)->format('d.m.Y H:i') }}</div>
                    </td>
                    <td>
                        <div class="fw-semibold">{{ $o->account_name }}</div>
                        <small class="text-muted">{{ $o->warehouse_name }} @if($o->creator_name) • {{ $o->creator_name }} @endif</small>
                    </td>
                    <td class="small">
                        @foreach($oItems as $oi)
                            @php
                                $pMeta = (object)[
                                    'unit' => $oi->unit,
                                    'sub_unit' => $oi->sub_unit,
                                    'conversion_rate' => $oi->conversion_rate,
                                    'conversion_direction' => $oi->conversion_direction,
                                ];
                            @endphp
                            <div class="mb-1">
                                <strong>{{ $oi->product_name }}:</strong>
                                {{ $unitService->formatDualQuantity((float)$oi->quantity, $pMeta) }}
                                @if($oi->shipped_quantity > 0)
                                    <span class="badge bg-info text-dark">Sevk: {{ $unitService->formatNumber((float)$oi->shipped_quantity) }} {{ $oi->unit }}</span>
                                @endif
                            </div>
                        @endforeach
                    </td>
                    <td class="text-end fw-bold">
                        ₺{{ number_format($o->grand_total, 2, ',', '.') }}
                        @if($o->general_discount_rate > 0)
                            <div class="small text-muted fw-normal">Genel İsk: %{{ (float)$o->general_discount_rate }}</div>
                        @endif
                    </td>
                    <td>
                        @if($o->status === 'pending_approval') <span class="badge bg-danger">Patron Onayı Bekliyor</span>
                        @elseif($o->status === 'approved') <span class="badge bg-primary">Onaylı</span>
                        @elseif($o->status === 'partially_shipped') <span class="badge bg-warning text-dark">Kısmi Sevk Edildi</span>
                        @elseif($o->status === 'rejected')
                            <span class="badge bg-secondary">Reddedildi</span>
                            @if($o->rejection_reason) <div class="small text-danger mt-1">{{ $o->rejection_reason }}</div> @endif
                        @else <span class="badge bg-success">Tamamlandı</span> @endif
                    </td>
                    <td>
                        @if($o->status === 'pending_approval' && auth()->user()->hasRole('patron'))
                            <div class="d-flex flex-column gap-1">
                                <form method="POST" action="{{ route('orders.approve', $o->id) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-success w-100">Risk Limitini Onayla</button>
                                </form>
                                <form method="POST" action="{{ route('orders.reject', $o->id) }}" class="d-flex gap-1">
                                    @csrf
                                    <input type="text" name="rejection_reason" class="form-control form-control-sm" placeholder="Red sebebi (opsiyonel)">
                                    <button class="btn btn-sm btn-outline-danger">Reddet</button>
                                </form>
                            </div>
                        @elseif(in_array($o->status, ['approved', 'partially_shipped']) && (auth()->user()->hasRole('patron') || auth()->user()->hasRole('depo')))
                            <form method="POST" action="{{ route('orders.ship', $o->id) }}" class="d-flex flex-column gap-1">
                                @csrf
                                @foreach($oItems as $oi)
                                    @php $rem = round((float)$oi->quantity - (float)$oi->shipped_quantity, 3); @endphp
                                    @if($rem > 0.0005)
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text text-truncate" style="max-width: 170px;" title="{{ $oi->product_name }}">
                                            {{ $oi->product_name }} (Kalan: {{ $unitService->formatNumber($rem) }} {{ $oi->unit }})
                                        </span>
                                        <input type="number" step="0.001" min="0" name="ship_qty[{{ $oi->id }}]" value="{{ $rem }}" class="form-control">
                                        <select name="ship_unit[{{ $oi->id }}]" class="form-select" style="max-width: 82px;">
                                            <option value="{{ $oi->unit }}">{{ $oi->unit }}</option>
                                            @if($oi->sub_unit)
                                                <option value="{{ $oi->sub_unit }}">{{ $oi->sub_unit }}</option>
                                            @endif
                                        </select>
                                    </div>
                                    @endif
                                @endforeach
                                <button class="btn btn-sm btn-warning fw-semibold">İrsaliye Kes & Sevk Et</button>
                            </form>
                        @else
                            <span class="text-muted small">-</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted py-3">Henüz sipariş kaydı bulunmuyor.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- İRSALİYELER VE FATURALAR (UBL-TR XML) -->
<div class="row g-4 mt-2">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header fw-bold">3. İrsaliyeler (Faturalaştırma)</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>İrsaliye No</th><th>Sipariş</th><th>Müşteri</th><th>Tarih</th><th>İşlem</th></tr></thead>
                    <tbody>
                        @forelse($waybills as $w)
                        <tr>
                            <td class="fw-semibold">{{ $w->waybill_no }}</td>
                            <td>{{ $w->order_no }}</td>
                            <td>{{ $w->account_name }}</td>
                            <td class="small">{{ $w->shipment_date }}</td>
                            <td>
                                @if(!$w->is_invoiced && (auth()->user()->hasRole('patron') || auth()->user()->hasRole('muhasebe')))
                                    <form method="POST" action="{{ route('waybills.invoice', $w->id) }}">@csrf <button class="btn btn-primary btn-sm">Fatura Kes</button></form>
                                @elseif(!$w->is_invoiced)
                                    <span class="badge bg-secondary">Fatura Bekliyor</span>
                                @else
                                    <span class="badge bg-success">Faturalandı</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">Henüz irsaliye yok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if(!auth()->user()->hasRole('depo'))
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header fw-bold">Kesilen Faturalar & GİB UBL-TR 1.2 XML</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Fatura No</th><th>Müşteri</th><th>Vade</th><th class="text-end">Tutar</th><th>e-Fatura</th></tr></thead>
                    <tbody>
                        @forelse($invoices as $inv)
                        <tr>
                            <td class="fw-semibold">{{ $inv->invoice_no }}</td>
                            <td>{{ $inv->account_name }}</td>
                            <td class="small">{{ $inv->due_date }}</td>
                            <td class="text-end fw-bold">₺{{ number_format($inv->grand_total, 2, ',', '.') }}</td>
                            <td>
                                @if(auth()->user()->hasRole('patron') || auth()->user()->hasRole('muhasebe'))
                                    <a href="{{ route('invoices.ubl', $inv->id) }}" class="btn btn-sm btn-outline-dark">UBL-TR XML</a>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">Henüz fatura kesilmedi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
</div>

<!-- TAHSİLATLAR & ÇEK VADE TAKİBİ -->
@if(auth()->user()->hasRole('patron') || auth()->user()->hasRole('muhasebe'))
<div class="card shadow-sm mt-4">
    <div class="card-header fw-bold">5. Tahsilat Geçmişi & Çek Vade Takibi</div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Makbuz No</th>
                    <th>Müşteri</th>
                    <th>Yöntem</th>
                    <th>İşlem Tarihi</th>
                    <th>Çek Vadesi</th>
                    <th>Referans / Açıklama</th>
                    <th class="text-end">Tutar</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $methodMap = ['cash' => 'Nakit', 'bank_transfer' => 'Havale / EFT', 'credit_card' => 'Kredi Kartı', 'check' => 'Çek'];
                @endphp
                @forelse($collections as $col)
                <tr>
                    <td class="fw-semibold">{{ $col->receipt_no }}</td>
                    <td>{{ $col->account_name }}</td>
                    <td>
                        <span class="badge {{ $col->method === 'check' ? 'bg-warning text-dark' : 'bg-secondary' }}">
                            {{ $methodMap[$col->method] ?? $col->method }}
                        </span>
                    </td>
                    <td>{{ $col->collection_date }}</td>
                    <td>
                        @if($col->method === 'check' && $col->check_due_date)
                            @php $isPast = $col->check_due_date < date('Y-m-d'); @endphp
                            <span class="badge {{ $isPast ? 'bg-danger' : 'bg-info text-dark' }}">
                                {{ $col->check_due_date }} {{ $isPast ? '(Vadesi Geldi/Geçti)' : '(Portföyde)' }}
                            </span>
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </td>
                    <td class="small">{{ trim(($col->check_bank_no ?? '') . ' ' . ($col->description ?? '')) ?: '-' }}</td>
                    <td class="text-end fw-bold text-success">₺{{ number_format($col->amount, 2, ',', '.') }}</td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-3">Henüz tahsilat kaydı bulunmuyor.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif

@php
    $productsMap = $products->keyBy('id')->map(fn ($p) => [
        'id' => $p->id,
        'name' => $p->name,
        'unit' => $p->unit,
        'sub_unit' => $p->sub_unit,
        'conversion_rate' => (float) $p->conversion_rate,
        'conversion_direction' => $p->conversion_direction ?? 'base_to_sub',
        'unit_relation' => $p->unit_relation,
        'sale_price' => (float) $p->sale_price,
        'vat_rate' => (int) $p->vat_rate,
        'stocks' => $p->warehouse_stocks,
    ]);
@endphp

<script>
const PRODUCTS_META = @json($productsMap);

function fmtTr(num, decimals = 2) {
    return Number(num || 0).toLocaleString('tr-TR', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
}
function fmtQty(num) {
    const n = Number(num || 0);
    if (Math.abs(n - Math.round(n)) < 0.0005) return Math.round(n).toLocaleString('tr-TR');
    return n.toLocaleString('tr-TR', { minimumFractionDigits: 0, maximumFractionDigits: 3 });
}

function toBaseQty(qty, unit, meta) {
    if (!meta || !unit || unit === meta.unit) return qty;
    if (meta.sub_unit && unit === meta.sub_unit && meta.conversion_rate > 0) {
        return meta.conversion_direction === 'sub_to_base'
            ? qty * meta.conversion_rate
            : qty / meta.conversion_rate;
    }
    return qty;
}

function toSecondaryQty(baseQty, meta) {
    if (!meta || !meta.sub_unit || !meta.conversion_rate) return null;
    return meta.conversion_direction === 'sub_to_base'
        ? baseQty / meta.conversion_rate
        : baseQty * meta.conversion_rate;
}

function populateLineUnits(lineEl) {
    const prodSel = lineEl.querySelector('.product-select');
    const unitSel = lineEl.querySelector('.unit-select');
    if (!prodSel || !unitSel) return;
    const meta = PRODUCTS_META[prodSel.value];
    if (!meta) return;

    const prevUnit = unitSel.value;
    unitSel.innerHTML = '';
    const optBase = document.createElement('option');
    optBase.value = meta.unit;
    optBase.textContent = meta.unit;
    unitSel.appendChild(optBase);

    if (meta.sub_unit) {
        const optSub = document.createElement('option');
        optSub.value = meta.sub_unit;
        optSub.textContent = meta.sub_unit;
        unitSel.appendChild(optSub);
    }

    if (prevUnit && (prevUnit === meta.unit || prevUnit === meta.sub_unit)) {
        unitSel.value = prevUnit;
    }
}

function recalcOrder() {
    const whId = document.getElementById('orderWarehouseSelect')?.value || '';
    const genDisc = Math.max(0, Math.min(100, parseFloat(document.getElementById('generalDiscountInput')?.value || 0)));
    let subtotal = 0, discountTotal = 0, taxableTotal = 0, vatTotal = 0;

    document.querySelectorAll('#order-items .order-line').forEach(lineEl => {
        const prodId = lineEl.querySelector('.product-select')?.value;
        const meta = PRODUCTS_META[prodId];
        if (!meta) return;

        const qty = parseFloat(lineEl.querySelector('.qty-input')?.value || 0);
        const selectedUnit = lineEl.querySelector('.unit-select')?.value || meta.unit;
        const lineDisc = Math.max(0, Math.min(100, parseFloat(lineEl.querySelector('.disc-input')?.value || 0)));

        const baseQty = toBaseQty(qty, selectedUnit, meta);
        const gross = +(baseQty * meta.sale_price).toFixed(2);
        const lDiscAmt = +(gross * (lineDisc / 100)).toFixed(2);
        const afterLine = +(gross - lDiscAmt).toFixed(2);
        const gDiscAmt = +(afterLine * (genDisc / 100)).toFixed(2);
        const taxable = +(afterLine - gDiscAmt).toFixed(2);
        const vat = +(taxable * (meta.vat_rate / 100)).toFixed(2);
        const lineTotal = +(taxable + vat).toFixed(2);

        subtotal += gross;
        discountTotal += (lDiscAmt + gDiscAmt);
        taxableTotal += taxable;
        vatTotal += vat;

        const totalDisp = lineEl.querySelector('.line-total-display');
        if (totalDisp) totalDisp.textContent = '₺' + fmtTr(lineTotal);

        const helper = lineEl.querySelector('.line-unit-helper');
        if (helper) {
            const avail = Number((meta.stocks && meta.stocks[whId]) || 0);
            const availSec = toSecondaryQty(avail, meta);
            const stockText = `Depo Stok: ${fmtQty(avail)} ${meta.unit}` + (availSec !== null ? ` (${fmtQty(availSec)} ${meta.sub_unit})` : '');
            const relText = meta.unit_relation ? ` | ${meta.unit_relation}` : '';
            let convText = '';
            if (qty > 0) {
                if (selectedUnit !== meta.unit) {
                    convText = ` ➜ Girilen: ${fmtQty(qty)} ${selectedUnit} = ${fmtQty(baseQty)} ${meta.unit}`;
                } else if (meta.sub_unit) {
                    const sec = toSecondaryQty(baseQty, meta);
                    convText = ` ➜ ${fmtQty(baseQty)} ${meta.unit} = ${fmtQty(sec)} ${meta.sub_unit}`;
                }
            }
            helper.textContent = stockText + relText + convText;
            helper.className = (qty > 0 && baseQty > avail) ? 'text-danger fw-semibold line-unit-helper' : 'text-primary line-unit-helper';
        }
    });

    const grand = +(taxableTotal + vatTotal).toFixed(2);
    const set = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
    set('liveSubtotal', '₺' + fmtTr(subtotal));
    set('liveDiscount', '₺' + fmtTr(discountTotal));
    set('liveVat', '₺' + fmtTr(vatTotal));
    set('liveGrandTotal', '₺' + fmtTr(grand));

    updateCustomerRiskBanner(grand);
}

function updateCustomerRiskBanner(orderGrandTotal = 0) {
    const sel = document.getElementById('orderCustomerSelect');
    const card = document.getElementById('customerRiskCard');
    const submitBtn = document.getElementById('submitOrderBtn');
    if (!sel || !card) return;

    const opt = sel.options[sel.selectedIndex];
    if (!opt) return;

    const balance = parseFloat(opt.dataset.balance || '0');
    const limit = opt.dataset.limit !== '' ? parseFloat(opt.dataset.limit) : null;
    const unlimited = opt.dataset.unlimited === '1';
    const blocked = opt.dataset.blocked === '1';
    const currency = opt.dataset.currency || 'TRY';
    const notes = opt.dataset.notes || '';

    card.textContent = '';
    const projected = balance + orderGrandTotal;

    if (blocked) {
        card.className = 'alert alert-danger py-2 px-3 mb-3 small fw-semibold';
        card.textContent = `⛔ BU CARİ BLOKE EDİLMİŞTİR (${notes || 'Konkordato / Kapalı Hesap'}). Mevcut Bakiye: ${fmtTr(balance)} ${currency}. Yeni sipariş açılamaz!`;
        if (submitBtn) submitBtn.disabled = true;
        return;
    }

    if (submitBtn) submitBtn.disabled = false;

    if (!unlimited && limit !== null && projected > limit) {
        card.className = 'alert alert-warning py-2 px-3 mb-3 small';
        card.textContent = `⚠️ RİSK LİMİTİ AŞIMI — Mevcut Bakiye: ${fmtTr(balance)} ${currency} | Risk Limiti: ${fmtTr(limit)} ${currency} | Sipariş Sonrası: ${fmtTr(projected)} ${currency}. Bu sipariş PATRON ONAYINA düşecektir.`;
    } else {
        card.className = 'alert alert-info py-2 px-3 mb-3 small';
        const limitText = unlimited ? 'Limitsiz' : (limit !== null ? fmtTr(limit) + ' ' + currency : 'Belirtilmemiş');
        const remainText = (!unlimited && limit !== null) ? ` | Kalan Limit: ${fmtTr(Math.max(0, limit - projected))} ${currency}` : '';
        card.textContent = `Mevcut Bakiye: ${fmtTr(balance)} ${currency} | Risk Limiti: ${limitText}${remainText}`;
    }
}

let lineIdx = 1;
function addOrderLine() {
    const container = document.getElementById('order-items');
    const firstRow = container.children[0].cloneNode(true);
    firstRow.dataset.lineIndex = lineIdx;
    firstRow.querySelectorAll('select, input').forEach(el => {
        el.name = el.name.replace(/\[\d+\]/, '[' + lineIdx + ']');
        if (el.classList.contains('qty-input')) el.value = '';
        if (el.classList.contains('disc-input')) el.value = '0';
    });
    const rmBtn = firstRow.querySelector('.remove-line-btn');
    if (rmBtn) {
        rmBtn.classList.remove('d-none');
        rmBtn.onclick = () => { firstRow.remove(); recalcOrder(); };
    }
    container.appendChild(firstRow);
    bindLineEvents(firstRow);
    populateLineUnits(firstRow);
    recalcOrder();
    lineIdx++;
}

function bindLineEvents(lineEl) {
    lineEl.querySelector('.product-select')?.addEventListener('change', () => {
        populateLineUnits(lineEl);
        recalcOrder();
    });
    lineEl.querySelector('.unit-select')?.addEventListener('change', recalcOrder);
    lineEl.querySelector('.qty-input')?.addEventListener('input', recalcOrder);
    lineEl.querySelector('.disc-input')?.addEventListener('input', recalcOrder);
}

// Çek seçildiğinde vade zorunlu göstergesi
document.getElementById('collectionMethodSelect')?.addEventListener('change', function () {
    const isCheck = this.value === 'check';
    const dueInput = document.getElementById('checkDueDateInput');
    const reqStar = document.getElementById('checkDueReq');
    if (dueInput) dueInput.required = isCheck;
    if (reqStar) reqStar.classList.toggle('d-none', !isCheck);
});

if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js').catch(() => {});
}

function generateUUID() {
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
        const r = Math.random() * 16 | 0;
        return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16);
    });
}

const QUEUE_KEY = 'demirtas_offline_orders_v2';
let isSyncingOffline = false;
let offlineRetryTimer = null;

const getQueue = () => {
    try { return JSON.parse(localStorage.getItem(QUEUE_KEY) || '[]'); } catch { return []; }
};

const saveQueue = (q) => {
    localStorage.setItem(QUEUE_KEY, JSON.stringify(q));
    const badge = document.getElementById('offlineQueueBadge');
    const syncBtn = document.getElementById('syncNowBtn');
    if (badge) {
        badge.classList.toggle('d-none', q.length === 0);
        badge.textContent = `Bekleyen Offline Sipariş: ${q.length}`;
    }
    if (syncBtn) {
        syncBtn.classList.toggle('d-none', q.length === 0 || !navigator.onLine);
    }
    scheduleOfflineRetry();
};

function scheduleOfflineRetry() {
    if (offlineRetryTimer) {
        clearInterval(offlineRetryTimer);
        offlineRetryTimer = null;
    }
    if (navigator.onLine && getQueue().length > 0) {
        offlineRetryTimer = setInterval(() => {
            if (navigator.onLine && getQueue().length > 0) {
                syncOfflineOrders();
            } else if (getQueue().length === 0 && offlineRetryTimer) {
                clearInterval(offlineRetryTimer);
                offlineRetryTimer = null;
            }
        }, 5000);
    }
}

function resetOrderFormClean(orderForm, uuidInput) {
    const container = document.getElementById('order-items');
    if (container) {
        while (container.children.length > 1) {
            container.removeChild(container.lastElementChild);
        }
    }
    orderForm.reset();
    uuidInput.value = generateUUID();
    document.querySelectorAll('#order-items .order-line').forEach(lineEl => populateLineUnits(lineEl));
    recalcOrder();
}

function updateNetworkUI() {
    const banner = document.getElementById('networkStatusBanner');
    const text = document.getElementById('networkStatusText');
    const syncBtn = document.getElementById('syncNowBtn');
    if (!banner || !text) return;

    if (navigator.onLine) {
        banner.className = 'alert alert-success d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 mb-3';
        text.textContent = '🟢 Çevrimiçi — Siparişler anında sunucuya iletilir.';
        if (syncBtn) syncBtn.classList.toggle('d-none', getQueue().length === 0);
        setTimeout(syncOfflineOrders, 600);
        scheduleOfflineRetry();
    } else {
        banner.className = 'alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 mb-3';
        text.textContent = '🟠 Çevrimdışı Mod — Sipariş cihaz hafızasına kaydedilecek, internet gelince otomatik gönderilecek.';
        if (syncBtn) syncBtn.classList.add('d-none');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('#order-items .order-line').forEach(lineEl => {
        bindLineEvents(lineEl);
        populateLineUnits(lineEl);
    });
    document.getElementById('orderCustomerSelect')?.addEventListener('change', () => recalcOrder());
    document.getElementById('orderWarehouseSelect')?.addEventListener('change', () => recalcOrder());
    document.getElementById('generalDiscountInput')?.addEventListener('input', () => recalcOrder());
    recalcOrder();

    saveQueue(getQueue());
    updateNetworkUI();

    const orderForm = document.getElementById('newOrderForm');
    if (!orderForm) return;

    const uuidInput = document.createElement('input');
    uuidInput.type = 'hidden';
    uuidInput.name = 'client_uuid';
    uuidInput.value = generateUUID();
    orderForm.appendChild(uuidInput);

    function extractOrderPayload() {
        const formData = new FormData(orderForm);
        const payload = { items: [] };
        formData.forEach((value, key) => {
            if (key === '_token') return;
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
        return payload;
    }

    function enqueueOrder(payload, message) {
        const q = getQueue();
        q.push(payload);
        saveQueue(q);
        alert(message);
        resetOrderFormClean(orderForm, uuidInput);
    }

    orderForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        if (!orderForm.checkValidity()) {
            orderForm.reportValidity();
            return;
        }

        const payload = extractOrderPayload();

        if (!navigator.onLine) {
            enqueueOrder(
                payload,
                'İnternet yok! Siparişiniz cihaz hafızasına güvenle kaydedildi. İnternet bağlandığında otomatik merkeze iletilecektir.'
            );
            return;
        }

        const submitBtn = document.getElementById('submitOrderBtn');
        if (submitBtn) submitBtn.disabled = true;

        try {
            const res = await fetch(orderForm.action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(payload)
            });

            if (res.status === 419) {
                enqueueOrder(
                    payload,
                    'Oturum doğrulama anahtarı yenileniyor. Siparişiniz kaybolmaması için kuyruğa alındı; sayfa yenilendikten sonra otomatik gönderilecek.'
                );
                window.location.reload();
                return;
            }

            const data = await res.json().catch(() => ({}));
            if (res.ok) {
                alert(data.message || 'Sipariş başarıyla oluşturuldu.');
                window.location.reload();
                return;
            }

            const errMsg = data.message || (data.errors ? Object.values(data.errors).flat()[0] : 'Sipariş kaydedilemedi.');
            alert('Hata: ' + errMsg);
        } catch {
            enqueueOrder(
                payload,
                'Sunucuya ulaşılamadı! Siparişiniz kaybolmaması için çevrimdışı kuyruğa kaydedildi, bağlantı gelince otomatik gönderilecektir.'
            );
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    });
});

async function syncOfflineOrders() {
    if (isSyncingOffline) return;
    const q = getQueue();
    if (q.length === 0 || !navigator.onLine) return;

    isSyncingOffline = true;
    const syncBtn = document.getElementById('syncNowBtn');
    if (syncBtn) {
        syncBtn.disabled = true;
        syncBtn.textContent = 'Gönderiliyor...';
    }

    const remaining = [];
    let syncedCount = 0;
    const rejectedMessages = [];
    let csrfExpired = false;

    try {
        for (const item of q) {
            try {
                const res = await fetch('{{ route("orders.store") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(item)
                });
                if (res.ok) {
                    syncedCount++;
                } else if (res.status === 422) {
                    const data = await res.json().catch(() => ({}));
                    const msg = data.message || (data.errors ? Object.values(data.errors).flat()[0] : 'Doğrulama hatası');
                    rejectedMessages.push(msg);
                } else if (res.status === 419) {
                    csrfExpired = true;
                    remaining.push(item);
                } else {
                    remaining.push(item);
                }
            } catch {
                remaining.push(item);
            }
        }

        saveQueue(remaining);

        if (csrfExpired) {
            window.location.reload();
            return;
        }

        if (syncedCount > 0 && rejectedMessages.length > 0) {
            alert(`✅ ${syncedCount} çevrimdışı sipariş sunucuya aktarıldı, ancak ${rejectedMessages.length} sipariş reddedildi:\n• ${rejectedMessages.join('\n• ')}`);
            window.location.reload();
        } else if (syncedCount > 0) {
            alert(`✅ ${syncedCount} çevrimdışı sipariş başarıyla sunucuya aktarıldı!`);
            window.location.reload();
        } else if (rejectedMessages.length > 0) {
            alert(`⚠️ Çevrimdışı sipariş reddedildi:\n• ${rejectedMessages.join('\n• ')}`);
        }
    } finally {
        isSyncingOffline = false;
        if (syncBtn) {
            syncBtn.disabled = false;
            syncBtn.textContent = 'Şimdi Gönder';
        }
    }
}

window.addEventListener('online', updateNetworkUI);
window.addEventListener('offline', updateNetworkUI);
</script>
@endsection
