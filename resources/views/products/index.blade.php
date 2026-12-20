@extends('layouts.app')
@section('content')
@if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
@if($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="mb-0">Stok ve Depo Yönetimi</h4>
        <small class="text-muted">Tüm miktarlar ürünün ana birimi ve (varsa) ikincil birim karşılığıyla birlikte gösterilir.</small>
    </div>
    <form class="d-flex flex-wrap gap-2 align-items-center">
        <input type="text" name="search" value="{{ request('search') }}" class="form-control" style="width: 220px;" placeholder="Ürün, Kod, Barkod...">
        <input type="date" name="date" value="{{ $asOfDate }}" class="form-control" style="width: 165px;" title="Geriye Dönük Tarihsel Stok Durumu">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="critical_only" value="1" id="critOnly" @checked(request()->boolean('critical_only'))>
            <label class="form-check-label small" for="critOnly">Sadece Kritik</label>
        </div>
        <button class="btn btn-primary">Sorgula</button>
    </form>
</div>

@if(auth()->user()->hasRole('patron') || auth()->user()->hasRole('depo'))
<div class="row g-3 mb-4">
    <!-- DEPOLAR ARASI TRANSFER -->
    <div class="col-lg-6">
        <div class="card shadow-sm border-primary h-100">
            <div class="card-header bg-primary text-white fw-bold">Depolar Arası Stok Transferi (Birim Dönüşümlü)</div>
            <div class="card-body">
                <form method="POST" action="{{ route('products.transfer') }}" class="row g-2" id="transferForm">
                    @csrf
                    <div class="col-12">
                        <label class="form-label small fw-semibold mb-1">Ürün</label>
                        <select name="product_id" id="trProduct" class="form-select form-select-sm" required>
                            <option value="">Ürün Seçiniz...</option>
                            @foreach($allProducts as $p)
                                <option value="{{ $p->id }}">{{ $p->code }} - {{ $p->name }} [{{ $p->unit }}@if($p->unit_relation) | {{ $p->unit_relation }}@endif]</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Çıkış Deposu</label>
                        <select name="from_warehouse_id" id="trFromWh" class="form-select form-select-sm" required>
                            @foreach($warehouses as $w) <option value="{{ $w->id }}">{{ $w->name }}</option> @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Giriş Deposu</label>
                        <select name="to_warehouse_id" class="form-select form-select-sm" required>
                            @foreach($warehouses as $w) <option value="{{ $w->id }}" @selected($w->code === 'OSB')>{{ $w->name }}</option> @endforeach
                        </select>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold mb-1">Miktar &amp; Birim</label>
                        <div class="input-group input-group-sm">
                            <input type="number" step="0.001" min="0.001" name="quantity" id="trQty" class="form-control" placeholder="Örn: 50" required>
                            <select name="unit" id="trUnit" class="form-select" style="max-width: 110px;"></select>
                        </div>
                    </div>
                    <div class="col-md-5 d-flex align-items-end">
                        <button class="btn btn-success btn-sm w-100 fw-semibold">Transfer Yap</button>
                    </div>
                    <div class="col-12">
                        <small id="trHelper" class="text-primary d-block">Ürün seçtiğinizde kaynak depo stoğu ve birim dönüşümü burada görünür.</small>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- STOK GİRİŞİ / SAYIM DÜZELTMESİ -->
    <div class="col-lg-6">
        <div class="card shadow-sm border-success h-100">
            <div class="card-header bg-success text-white fw-bold">Mal Alım Girişi / Sayım Düzeltmesi (Örn: Ton Al → Kg Stokla)</div>
            <div class="card-body">
                <form method="POST" action="{{ route('products.adjust') }}" class="row g-2" id="adjustForm">
                    @csrf
                    <div class="col-12">
                        <label class="form-label small fw-semibold mb-1">Ürün</label>
                        <select name="product_id" id="adjProduct" class="form-select form-select-sm" required>
                            <option value="">Ürün Seçiniz...</option>
                            @foreach($allProducts as $p)
                                <option value="{{ $p->id }}">{{ $p->code }} - {{ $p->name }} [{{ $p->unit }}@if($p->unit_relation) | {{ $p->unit_relation }}@endif]</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Depo</label>
                        <select name="warehouse_id" id="adjWh" class="form-select form-select-sm" required>
                            @foreach($warehouses as $w) <option value="{{ $w->id }}">{{ $w->name }}</option> @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Hareket Tipi</label>
                        <select name="type" class="form-select form-select-sm" required>
                            <option value="purchase">Mal Alım Girişi (+)</option>
                            <option value="adjustment_in">Sayım Fazlası Girişi (+)</option>
                            <option value="adjustment_out">Sayım Eksiği / Fire Çıkışı (-)</option>
                        </select>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold mb-1">Miktar &amp; Birim</label>
                        <div class="input-group input-group-sm">
                            <input type="number" step="0.001" min="0.001" name="quantity" id="adjQty" class="form-control" placeholder="Örn: 5" required>
                            <select name="unit" id="adjUnit" class="form-select" style="max-width: 110px;"></select>
                        </div>
                    </div>
                    <div class="col-md-5 d-flex align-items-end">
                        <button class="btn btn-dark btn-sm w-100 fw-semibold">Hareketi Kaydet</button>
                    </div>
                    <div class="col-12">
                        <small id="adjHelper" class="text-primary d-block">Örn: İnşaat demiri için "5 Ton" seçerseniz stoğa otomatik "+5.000 Kg" olarak işlenir.</small>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- YENİ ÜRÜN EKLEME (AÇILIR PANEL) -->
<div class="mb-3">
    <button class="btn btn-sm btn-outline-dark" type="button" data-bs-toggle="collapse" data-bs-target="#newProductCollapse">+ Yeni Ürün Kartı Ekle</button>
    <div class="collapse mt-2" id="newProductCollapse">
        <div class="card card-body shadow-sm">
            <form method="POST" action="{{ route('products.store') }}" class="row g-2">
                @csrf
                <div class="col-md-2"><input type="text" name="code" class="form-control form-control-sm" placeholder="Stok Kodu *" required></div>
                <div class="col-md-3"><input type="text" name="name" class="form-control form-control-sm" placeholder="Ürün Adı *" required></div>
                <div class="col-md-2"><input type="text" name="category" class="form-control form-control-sm" placeholder="Kategori"></div>
                <div class="col-md-2">
                    <select name="unit" class="form-select form-select-sm" required>
                        <option value="Adet">Ana Birim: Adet</option>
                        <option value="Torba">Ana Birim: Torba</option>
                        <option value="Kg">Ana Birim: Kg</option>
                        <option value="Ton">Ana Birim: Ton</option>
                        <option value="Kova">Ana Birim: Kova</option>
                        <option value="Kutu">Ana Birim: Kutu</option>
                        <option value="Metre">Ana Birim: Metre</option>
                        <option value="m²">Ana Birim: m²</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <div class="input-group input-group-sm">
                        <input type="text" name="sub_unit" class="form-control" placeholder="Alt Birim (Kg/Ton)">
                        <input type="number" step="0.01" name="conversion_rate" class="form-control" placeholder="Çarpan (50)">
                        <select name="conversion_direction" class="form-select">
                            <option value="base_to_sub">1 Ana = N Alt</option>
                            <option value="sub_to_base">1 Alt = N Ana</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-2"><input type="number" step="0.01" name="purchase_price" class="form-control form-control-sm" placeholder="Alış Fiyatı (₺) *" required></div>
                <div class="col-md-2"><input type="number" step="0.01" name="sale_price" class="form-control form-control-sm" placeholder="Satış Fiyatı (₺) *" required></div>
                <div class="col-md-2">
                    <select name="vat_rate" class="form-select form-select-sm" required>
                        <option value="20">%20 KDV</option>
                        <option value="10">%10 KDV</option>
                        <option value="1">%1 KDV</option>
                    </select>
                </div>
                <div class="col-md-2"><input type="number" step="0.01" name="critical_stock" value="0" class="form-control form-control-sm" placeholder="Kritik Stok"></div>
                <div class="col-md-2"><input type="text" name="barcode" class="form-control form-control-sm" placeholder="Barkod"></div>
                <div class="col-md-2"><button class="btn btn-primary btn-sm w-100">Ürünü Kaydet</button></div>
            </form>
        </div>
    </div>
</div>
@endif

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Stok Kodu</th>
                    <th>Ürün Adı</th>
                    <th>Birim &amp; Dönüşüm</th>
                    <th class="text-end">Satış Fiyatı</th>
                    <th>KDV</th>
                    <th class="text-end">Merkez Depo</th>
                    <th class="text-end">OSB Depo</th>
                    <th class="text-end">Toplam ({{ $asOfDate }})</th>
                    <th>Geçmiş</th>
                </tr>
            </thead>
            <tbody>
                @foreach($products as $p)
                @php
                    $merkez = (float) $p->merkez_stock;
                    $osb = (float) $p->osb_stock;
                    $total = round($merkez + $osb, 3);
                    $relation = $unitService->formatRelation($p);
                    $isCritical = $p->critical_stock > 0 && $total <= $p->critical_stock;
                @endphp
                <tr class="{{ !$p->is_active ? 'table-secondary text-muted' : ($isCritical ? 'table-warning' : '') }}">
                    <td class="fw-semibold">{{ $p->code }}</td>
                    <td>
                        {{ $p->name }}
                        @if(!$p->is_active)
                            <span class="badge bg-dark ms-1">PASİF / SATIŞTAN KALKTI</span>
                        @endif
                        @if($isCritical)
                            <span class="badge bg-danger ms-1">Kritik Stok (Min: {{ $unitService->formatNumber((float)$p->critical_stock) }} {{ $p->unit }})</span>
                        @endif
                    </td>
                    <td>
                        <span class="badge bg-secondary">{{ $p->unit }}</span>
                        @if($relation)
                            <small class="text-muted d-block">{{ $relation }}</small>
                        @endif
                    </td>
                    <td class="text-end small">₺{{ number_format($p->sale_price, 2, ',', '.') }} / {{ $p->unit }}</td>
                    <td>%{{ $p->vat_rate }}</td>
                    <td class="text-end">{{ $unitService->formatDualQuantity($merkez, $p) }}</td>
                    <td class="text-end">{{ $unitService->formatDualQuantity($osb, $p) }}</td>
                    <td class="text-end fw-bold text-primary">{{ $unitService->formatDualQuantity($total, $p) }}</td>
                    <td>
                        <a href="{{ route('products.movements', $p->id) }}" class="btn btn-sm btn-outline-secondary">Hareketler</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $products->links('pagination::bootstrap-5') }}</div>

@php
    $allProductsMap = $allProducts->keyBy('id')->map(fn ($p) => [
        'unit' => $p->unit,
        'sub_unit' => $p->sub_unit,
        'conversion_rate' => (float) $p->conversion_rate,
        'conversion_direction' => $p->conversion_direction ?? 'base_to_sub',
        'unit_relation' => $p->unit_relation,
        'stocks' => $p->warehouse_stocks,
    ]);
@endphp

<script>
const STOCK_PRODUCTS = @json($allProductsMap);

function fmtQ(n) {
    const num = Number(n || 0);
    if (Math.abs(num - Math.round(num)) < 0.0005) return Math.round(num).toLocaleString('tr-TR');
    return num.toLocaleString('tr-TR', { maximumFractionDigits: 3 });
}
function calcBase(qty, unit, meta) {
    if (!meta || !unit || unit === meta.unit) return qty;
    if (meta.sub_unit && unit === meta.sub_unit && meta.conversion_rate > 0) {
        return meta.conversion_direction === 'sub_to_base' ? qty * meta.conversion_rate : qty / meta.conversion_rate;
    }
    return qty;
}
function calcSec(baseQty, meta) {
    if (!meta || !meta.sub_unit || !meta.conversion_rate) return null;
    return meta.conversion_direction === 'sub_to_base' ? baseQty / meta.conversion_rate : baseQty * meta.conversion_rate;
}

function wireUnitForm(prodId, whId, qtyId, unitId, helperId) {
    const prodEl = document.getElementById(prodId);
    const whEl = document.getElementById(whId);
    const qtyEl = document.getElementById(qtyId);
    const unitEl = document.getElementById(unitId);
    const helperEl = document.getElementById(helperId);
    if (!prodEl || !unitEl || !helperEl) return;

    function fillUnits() {
        const meta = STOCK_PRODUCTS[prodEl.value];
        unitEl.innerHTML = '';
        if (!meta) return;
        const o1 = document.createElement('option');
        o1.value = meta.unit;
        o1.textContent = meta.unit;
        unitEl.appendChild(o1);
        if (meta.sub_unit) {
            const o2 = document.createElement('option');
            o2.value = meta.sub_unit;
            o2.textContent = meta.sub_unit;
            unitEl.appendChild(o2);
        }
        updateHelper();
    }

    function updateHelper() {
        const meta = STOCK_PRODUCTS[prodEl.value];
        if (!meta) return;
        const avail = Number((meta.stocks && meta.stocks[whEl.value]) || 0);
        const availSec = calcSec(avail, meta);
        let msg = `Seçili Depo Mevcut: ${fmtQ(avail)} ${meta.unit}` + (availSec !== null ? ` (${fmtQ(availSec)} ${meta.sub_unit})` : '');
        if (meta.unit_relation) msg += ` | ${meta.unit_relation}`;
        const qty = parseFloat(qtyEl.value || 0);
        if (qty > 0) {
            const base = calcBase(qty, unitEl.value, meta);
            if (unitEl.value !== meta.unit) {
                msg += ` ➜ İşlenecek: ${fmtQ(qty)} ${unitEl.value} = ${fmtQ(base)} ${meta.unit}`;
            } else if (meta.sub_unit) {
                msg += ` ➜ Karşılığı: ${fmtQ(calcSec(base, meta))} ${meta.sub_unit}`;
            }
        }
        helperEl.textContent = msg;
    }

    prodEl.addEventListener('change', fillUnits);
    whEl?.addEventListener('change', updateHelper);
    qtyEl?.addEventListener('input', updateHelper);
    unitEl.addEventListener('change', updateHelper);
}

wireUnitForm('trProduct', 'trFromWh', 'trQty', 'trUnit', 'trHelper');
wireUnitForm('adjProduct', 'adjWh', 'adjQty', 'adjUnit', 'adjHelper');
</script>
@endsection
