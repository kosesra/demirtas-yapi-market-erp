@extends('layouts.app')
@section('content')
@if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
@if($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0">Cari Hesaplar</h4>
    <div class="d-flex align-items-center gap-2">
        <div class="badge bg-info text-dark p-2">
            TCMB EUR Kuru: <strong>{{ number_format($eurInfo['rate'], 4, ',', '.') }} ₺</strong> ({{ $eurInfo['date'] }} — {{ $eurInfo['source'] }})
        </div>
        @if(auth()->user()->hasRole('patron') || auth()->user()->hasRole('muhasebe'))
        <button class="btn btn-sm btn-dark" type="button" data-bs-toggle="collapse" data-bs-target="#newAccountCollapse">+ Yeni Cari Kart</button>
        @endif
    </div>
</div>

@if(auth()->user()->hasRole('patron') || auth()->user()->hasRole('muhasebe'))
<div class="collapse mb-3" id="newAccountCollapse">
    <div class="card card-body shadow-sm">
        <form method="POST" action="{{ route('accounts.store') }}" class="row g-2">
            @csrf
            <div class="col-md-2"><input type="text" name="code" class="form-control form-control-sm" placeholder="Cari Kodu *" required></div>
            <div class="col-md-3"><input type="text" name="name" class="form-control form-control-sm" placeholder="Ünvan *" required></div>
            <div class="col-md-2">
                <select name="type" class="form-select form-select-sm" required>
                    <option value="customer">Müşteri</option>
                    <option value="supplier">Tedarikçi</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="currency" class="form-select form-select-sm" required>
                    <option value="TRY">TRY (₺)</option>
                    <option value="EUR">EUR (€)</option>
                </select>
            </div>
            <div class="col-md-3"><input type="text" name="tax_number" class="form-control form-control-sm" placeholder="VKN / TCKN"></div>
            <div class="col-md-2"><input type="text" name="tax_office" class="form-control form-control-sm" placeholder="Vergi Dairesi"></div>
            <div class="col-md-2"><input type="text" name="phone" class="form-control form-control-sm" placeholder="Telefon"></div>
            <div class="col-md-2"><input type="text" name="city" class="form-control form-control-sm" placeholder="İl"></div>
            <div class="col-md-2"><input type="number" step="0.01" name="risk_limit" class="form-control form-control-sm" placeholder="Risk Limiti (₺)"></div>
            <div class="col-md-2 d-flex align-items-center">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_unlimited_risk" value="1" id="newUnlim">
                    <label class="form-check-label small" for="newUnlim">Limitsiz</label>
                </div>
            </div>
            <div class="col-md-2"><button class="btn btn-primary btn-sm w-100">Cariyi Kaydet</button></div>
        </form>
    </div>
</div>
@endif

<form class="row g-2 mb-3">
    <div class="col-md-4"><input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Ünvan veya Cari Kodu ara..."></div>
    <div class="col-md-3">
        <select name="type" class="form-select">
            <option value="">Tüm Tipler</option>
            <option value="customer" @selected(request('type')=='customer')>Müşteriler</option>
            <option value="supplier" @selected(request('type')=='supplier')>Tedarikçiler</option>
        </select>
    </div>
    <div class="col-md-3">
        <select name="currency" class="form-select">
            <option value="">Tüm Dövizler</option>
            <option value="TRY" @selected(request('currency')=='TRY')>TRY (₺)</option>
            <option value="EUR" @selected(request('currency')=='EUR')>EUR (€)</option>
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
                @php
                    $bal = (float) $acc->current_balance;
                    $isEur = ($acc->currency ?? 'TRY') === 'EUR';
                @endphp
                <tr class="{{ $acc->is_blocked ? 'table-danger' : '' }}">
                    <td class="fw-semibold">{{ $acc->code }}</td>
                    <td>
                        {{ $acc->name }}
                        @if($acc->is_blocked) <span class="badge bg-danger ms-1">BLOKE</span> @endif
                        @if($isEur) <span class="badge bg-info text-dark ms-1">EUR</span> @endif
                    </td>
                    <td>{{ $acc->type === 'customer' ? 'Müşteri' : 'Tedarikçi' }}</td>
                    <td>{{ $acc->is_unlimited_risk ? 'Limitsiz' : ($acc->risk_limit ? number_format($acc->risk_limit, 2, ',', '.').' ₺' : '-') }}</td>
                    <td class="text-end fw-bold {{ $bal > 0 ? 'text-danger' : 'text-success' }}">
                        {{ number_format(abs($bal), 2, ',', '.') }} {{ $acc->currency }}
                        <small>({{ $bal >= 0 ? 'B' : 'A' }})</small>
                        @if($isEur && abs($bal) > 0)
                            <div class="small text-muted fw-normal">≈ ₺{{ number_format(abs($bal) * (float)$eurInfo['rate'], 2, ',', '.') }}</div>
                        @endif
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
