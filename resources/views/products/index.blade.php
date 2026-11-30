@extends('layouts.app')
@section('content')
@if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
@if($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Stok ve Depo Yönetimi</h4>
    <form class="d-flex gap-2">
        <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Ürün, Kod, Barkod...">
        <input type="date" name="date" value="{{ $asOfDate }}" class="form-control" title="Tarihsel Stok Durumu">
        <button class="btn btn-primary">Sorgula</button>
    </form>
</div>

@if(auth()->user()->hasRole('patron') || auth()->user()->hasRole('depo'))
<div class="card shadow-sm mb-4 border-primary">
    <div class="card-header bg-primary text-white fw-bold">Depolar Arası Stok Transferi</div>
    <div class="card-body">
        <form method="POST" action="{{ route('products.transfer') }}" class="row g-2">
            @csrf
            <div class="col-md-4">
                <select name="product_id" class="form-select" required>
                    <option value="">Ürün Seçiniz...</option>
                    @foreach($products as $p)
                        <option value="{{ $p->id }}">{{ $p->code }} - {{ $p->name }} ({{ $p->unit }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="from_warehouse_id" class="form-select" required>
                    @foreach($warehouses as $w) <option value="{{ $w->id }}">Çıkış: {{ $w->name }}</option> @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="to_warehouse_id" class="form-select" required>
                    @foreach($warehouses as $w) <option value="{{ $w->id }}" @selected($w->code=='OSB')>Giriş: {{ $w->name }}</option> @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <input type="number" step="0.01" name="quantity" class="form-control" placeholder="Miktar" required>
            </div>
            <div class="col-md-2">
                <button class="btn btn-success w-100">Transfer Yap</button>
            </div>
        </form>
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
                    <th>Birim & Dönüşüm</th>
                    <th>KDV</th>
                    <th class="text-end">Merkez Depo</th>
                    <th class="text-end">OSB Depo</th>
                    <th class="text-end">Toplam ({{ $asOfDate }})</th>
                </tr>
            </thead>
            <tbody>
                @foreach($products as $p)
                @php $total = $p->merkez_stock + $p->osb_stock; @endphp
                <tr class="{{ $total <= $p->critical_stock && $p->critical_stock > 0 ? 'table-warning' : '' }}">
                    <td>{{ $p->code }}</td>
                    <td>
                        {{ $p->name }}
                        @if($total <= $p->critical_stock && $p->critical_stock > 0)
                            <span class="badge bg-danger">Kritik Stok (Min: {{ (float)$p->critical_stock }})</span>
                        @endif
                    </td>
                    <td>
                        {{ $p->unit }}
                        @if($p->sub_unit)
                            <small class="text-muted d-block">1 {{ $p->unit }} = {{ (float)$p->conversion_rate }} {{ $p->sub_unit }}</small>
                        @endif
                    </td>
                    <td>%{{ $p->vat_rate }}</td>
                    <td class="text-end">{{ (float)$p->merkez_stock }} {{ $p->unit }}</td>
                    <td class="text-end">{{ (float)$p->osb_stock }} {{ $p->unit }}</td>
                    <td class="text-end fw-bold">
                        {{ (float)$total }} {{ $p->unit }}
                        @if($p->sub_unit)
                            <small class="text-primary d-block">({{ number_format($total * $p->conversion_rate, 2, ',', '.') }} {{ $p->sub_unit }})</small>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $products->links('pagination::bootstrap-5') }}</div>
@endsection