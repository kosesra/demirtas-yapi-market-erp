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
                <div class="small opacity-75">Açılış Alacak Toplamı (TL)</div>
                <div class="fs-4 fw-bold">₺{{ number_format($summary['total_receivable_try'], 2, ',', '.') }}</div>
            </div>
        </div>
    </div>
    @endif
</div>

@if($summary['blocked_count'] > 0)
<div class="alert alert-warning">
    <strong>Dikkat:</strong> Eski kayıtlardan aktarılan <strong>{{ $summary['blocked_count'] }}</strong> cari hesap (Konkordato / Kapalı hesap notu nedeniyle) satışa bloke edilmiştir.
</div>
@endif
@endsection