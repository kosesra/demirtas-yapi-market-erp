@extends('layouts.app')
@section('content')
@if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
@if($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="mb-0">
            {{ $account->name }} ({{ $account->code }})
            @if($account->is_blocked) <span class="badge bg-danger">BLOKE</span> @endif
            @if($account->currency === 'EUR') <span class="badge bg-info text-dark">EUR CARİ</span> @endif
        </h4>
        <small class="text-muted">VKN/TCKN: {{ $account->tax_number ?? '-' }} | Vergi Dairesi: {{ $account->tax_office ?? '-' }} | Tel: {{ $account->phone ?? '-' }}</small>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('accounts.index') }}" class="btn btn-outline-secondary">← Cari Listesi</a>
        <a href="{{ route('accounts.pdf', $account->id) }}" class="btn btn-danger">PDF Ekstre İndir</a>
    </div>
</div>

@if($fxSummary)
<div class="alert alert-info shadow-sm mb-3">
    <div class="row g-2 align-items-center">
        <div class="col-md-3">
            <div class="small text-muted">Net Döviz Bakiye</div>
            <div class="fs-5 fw-bold">{{ number_format(abs($fxSummary['net_eur']), 2, ',', '.') }} EUR ({{ $fxSummary['net_eur'] >= 0 ? 'B' : 'A' }})</div>
        </div>
        <div class="col-md-3">
            <div class="small text-muted">TCMB Güncel Kur ({{ $eurInfo['date'] }})</div>
            <div class="fs-5 fw-bold">{{ number_format($fxSummary['live_rate'], 4, ',', '.') }} ₺</div>
        </div>
        <div class="col-md-3">
            <div class="small text-muted">Güncel TL Karşılığı</div>
            <div class="fs-5 fw-bold">₺{{ number_format(abs($fxSummary['current_try']), 2, ',', '.') }}</div>
        </div>
        <div class="col-md-3">
            <div class="small text-muted">Otomatik Kur Farkı (TL)</div>
            <div class="fs-5 fw-bold {{ $fxSummary['fx_diff'] < 0 ? 'text-danger' : 'text-success' }}">
                {{ $fxSummary['fx_diff'] >= 0 ? '+' : '' }}₺{{ number_format($fxSummary['fx_diff'], 2, ',', '.') }}
            </div>
        </div>
    </div>
</div>
@endif

@if(auth()->user()->hasRole('patron') || auth()->user()->hasRole('muhasebe'))
<div class="row g-3 mb-3">
    <div class="col-md-7">
        <div class="card shadow-sm h-100">
            <div class="card-header small fw-bold">Risk Limiti &amp; Blokaj Yönetimi</div>
            <div class="card-body py-2">
                <form method="POST" action="{{ route('accounts.update', $account->id) }}" class="row g-2 align-items-center">
                    @csrf
                    @method('PUT')
                    <div class="col-md-3">
                        <input type="number" step="0.01" name="risk_limit" value="{{ $account->risk_limit }}" class="form-control form-control-sm" placeholder="Risk Limiti (₺)">
                    </div>
                    <div class="col-md-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_unlimited_risk" value="1" id="unlimEdit" @checked($account->is_unlimited_risk)>
                            <label class="form-check-label small" for="unlimEdit">Limitsiz</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_blocked" value="1" id="blkEdit" @checked($account->is_blocked)>
                            <label class="form-check-label small text-danger fw-bold" for="blkEdit">Bloke</label>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <input type="text" name="notes" value="{{ $account->notes }}" class="form-control form-control-sm" placeholder="Not / Blokaj sebebi">
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-sm btn-primary w-100">Güncelle</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if($account->type === 'supplier')
    <div class="col-md-5">
        <div class="card shadow-sm h-100">
            <div class="card-header small fw-bold bg-light">Tedarikçi Ödemesi İşle ({{ $account->currency }})</div>
            <div class="card-body py-2">
                <form method="POST" action="{{ route('accounts.payment', $account->id) }}" class="row g-2 align-items-center">
                    @csrf
                    <div class="col-md-4"><input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm" placeholder="Tutar ({{ $account->currency }})" required></div>
                    <div class="col-md-4"><input type="date" name="transaction_date" value="{{ date('Y-m-d') }}" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><button class="btn btn-sm btn-success w-100">Ödeme Kaydet</button></div>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>
@endif

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-bordered table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Tarih</th>
                    <th>Vade</th>
                    <th>Belge No</th>
                    <th>Açıklama</th>
                    @if($account->currency === 'EUR') <th class="text-end">İşlem Kuru</th> @endif
                    <th class="text-end">Borç</th>
                    <th class="text-end">Alacak</th>
                    <th class="text-end">Yürüyen Bakiye</th>
                </tr>
            </thead>
            <tbody>
                @php $running = 0; @endphp
                @foreach($transactions as $tx)
                @php $running = round($running + ((float)$tx->debit - (float)$tx->credit), 2); @endphp
                <tr>
                    <td>{{ $tx->transaction_date }}</td>
                    <td class="small text-muted">{{ $tx->due_date ?? '-' }}</td>
                    <td class="fw-semibold">{{ $tx->document_no }}</td>
                    <td>{{ $tx->description }}</td>
                    @if($account->currency === 'EUR') <td class="text-end small">{{ number_format((float)$tx->exchange_rate, 4, ',', '.') }} ₺</td> @endif
                    <td class="text-end">{{ number_format($tx->debit, 2, ',', '.') }}</td>
                    <td class="text-end">{{ number_format($tx->credit, 2, ',', '.') }}</td>
                    <td class="text-end fw-bold">{{ number_format(abs($running), 2, ',', '.') }} {{ $account->currency }} ({{ $running >= 0 ? 'B' : 'A' }})</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
