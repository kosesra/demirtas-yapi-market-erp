@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Cari Hesaplar</h4>
    <div class="badge bg-info text-dark p-2">
        TCMB EUR Kuru: <strong>{{ number_format($eurInfo['rate'], 4, ',', '.') }} ₺</strong> ({{ $eurInfo['date'] }})
    </div>
</div>

<form class="row g-2 mb-3">
    <div class="col-md-5"><input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Ünvan veya Cari Kodu ara..."></div>
    <div class="col-md-3">
        <select name="type" class="form-select">
            <option value="">Tüm Tipler</option>
            <option value="customer" @selected(request('type')=='customer')>Müşteriler</option>
            <option value="supplier" @selected(request('type')=='supplier')>Tedarikçiler</option>
        </select>
    </div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Filtrele</button></div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Cari Kodu</th>
                    <th>Ünvan</th>
                    <th>Tip</th>
                    <th>Risk Limiti</th>
                    <th class="text-end">Güncel Bakiye</th>
                    <th>İşlem</th>
                </tr>
            </thead>
            <tbody>
                @foreach($accounts as $acc)
                <tr class="{{ $acc->is_blocked ? 'table-danger' : '' }}">
                    <td>{{ $acc->code }}</td>
                    <td>
                        {{ $acc->name }}
                        @if($acc->is_blocked) <span class="badge bg-danger">BLOKE</span> @endif
                    </td>
                    <td>{{ $acc->type === 'customer' ? 'Müşteri' : 'Tedarikçi' }}</td>
                    <td>{{ $acc->is_unlimited_risk ? 'Limitsiz' : ($acc->risk_limit ? number_format($acc->risk_limit, 2, ',', '.').' ₺' : '-') }}</td>
                    <td class="text-end fw-bold {{ $acc->current_balance > 0 ? 'text-danger' : 'text-success' }}">
                        {{ number_format(abs($acc->current_balance), 2, ',', '.') }} {{ $acc->currency }}
                        <small>({{ $acc->current_balance >= 0 ? 'B' : 'A' }})</small>
                    </td>
                    <td>
                        <a href="{{ route('accounts.show', $acc->id) }}" class="btn btn-sm btn-outline-primary">Ekstre</a>
                        <a href="{{ route('accounts.pdf', $acc->id) }}" class="btn btn-sm btn-outline-danger">PDF</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $accounts->links('pagination::bootstrap-5') }}</div>
@endsection