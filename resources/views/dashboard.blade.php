@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3>Hoş Geldiniz, {{ auth()->user()->name }}</h3>
    <span class="text-muted">Rol: <strong>{{ auth()->user()->role->display_name }}</strong></span>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Toplam Müşteri</div>
                <div class="fs-3 fw-bold">{{ $summary['customer_count'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Toplam Tedarikçi</div>
                <div class="fs-3 fw-bold">{{ $summary['supplier_count'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Kayıtlı Ürün Çeşidi</div>
                <div class="fs-3 fw-bold">{{ $summary['product_count'] }}</div>
            </div>
        </div>
    </div>
    @if(auth()->user()->hasRole('patron') || auth()->user()->hasRole('muhasebe'))
    <div class="col-md-3">
        <div class="card border-0 shadow-sm bg-primary text-white">
            <div class="card-body">
                <div class="small opacity-75">Güncel Müşteri Alacakları (TL)</div>
                <div class="fs-4 fw-bold">₺{{ number_format($summary['total_receivable_try'], 2, ',', '.') }}</div>
            </div>
        </div>
    </div>
    @else
    <div class="col-md-3">
        <div class="card border-0 shadow-sm bg-warning text-dark">
            <div class="card-body">
                <div class="small">Kritik Stok Altındaki Ürün</div>
                <div class="fs-3 fw-bold">{{ $summary['critical_stock_count'] }}</div>
            </div>
        </div>
    </div>
    @endif
</div>

@if($summary['pending_approvals'] > 0 && auth()->user()->hasRole('patron'))
<div class="alert alert-danger d-flex justify-content-between align-items-center">
    <div><strong>Risk Limiti Onayı Bekliyor:</strong> <strong>{{ $summary['pending_approvals'] }}</strong> adet sipariş Patron onayınızı bekliyor.</div>
    <a href="{{ route('trade.index') }}" class="btn btn-sm btn-danger">Siparişleri İncele</a>
</div>
@endif

@if($summary['critical_stock_count'] > 0)
<div class="alert alert-info d-flex justify-content-between align-items-center">
    <div><strong>Kritik Stok Uyarısı:</strong> <strong>{{ $summary['critical_stock_count'] }}</strong> ürün kritik stok seviyesinin altında.</div>
    <a href="{{ route('products.index', ['critical_only' => 1]) }}" class="btn btn-sm btn-outline-primary">Kritik Ürünleri Gör</a>
</div>
@endif

@if($summary['blocked_count'] > 0)
<div class="alert alert-warning">
    <strong>Dikkat:</strong> <strong>{{ $summary['blocked_count'] }}</strong> cari hesap (Konkordato / Kapalı hesap notu nedeniyle) satışa bloke edilmiştir.
</div>
@endif
@endsection
