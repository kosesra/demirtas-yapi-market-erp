@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0">Alacak Yaşlandırma Raporu (Açık Müşteri Bakiyeleri)</h4>
        <small class="text-muted">FIFO mantığıyla açık alacakların vade dilimlerine göre dağılımı (TCMB EUR: {{ number_format($eurInfo['rate'], 4, ',', '.') }} ₺)</small>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-2">
        <div class="card border-0 shadow-sm"><div class="card-body py-2">
            <div class="small text-muted">Vadesi Gelmemiş</div>
            <div class="fw-bold text-primary">₺{{ number_format($totals['not_due'], 2, ',', '.') }}</div>
        </div></div>
    </div>
    <div class="col-md-2">
        <div class="card border-0 shadow-sm"><div class="card-body py-2">
            <div class="small text-muted">0–30 Gün</div>
            <div class="fw-bold">₺{{ number_format($totals['0_30'], 2, ',', '.') }}</div>
        </div></div>
    </div>
    <div class="col-md-2">
        <div class="card border-0 shadow-sm"><div class="card-body py-2">
            <div class="small text-muted">31–60 Gün</div>
            <div class="fw-bold">₺{{ number_format($totals['31_60'], 2, ',', '.') }}</div>
        </div></div>
    </div>
    <div class="col-md-2">
        <div class="card border-0 shadow-sm"><div class="card-body py-2">
            <div class="small text-muted">61–90 Gün</div>
            <div class="fw-bold text-warning">₺{{ number_format($totals['61_90'], 2, ',', '.') }}</div>
        </div></div>
    </div>
    <div class="col-md-2">
        <div class="card border-0 shadow-sm bg-danger text-white"><div class="card-body py-2">
            <div class="small opacity-75">90+ Gün Gecikmiş</div>
            <div class="fw-bold">₺{{ number_format($totals['90_plus'], 2, ',', '.') }}</div>
        </div></div>
    </div>
    <div class="col-md-2">
        <div class="card border-0 shadow-sm bg-dark text-white"><div class="card-body py-2">
            <div class="small opacity-75">Toplam Alacak</div>
            <div class="fw-bold">₺{{ number_format($totals['total'], 2, ',', '.') }}</div>
        </div></div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Cari Kodu</th>
                    <th>Müşteri Ünvanı</th>
                    <th class="text-end">Vadesi Gelmemiş</th>
                    <th class="text-end">0–30 Gün</th>
                    <th class="text-end">31–60 Gün</th>
                    <th class="text-end">61–90 Gün</th>
                    <th class="text-end text-warning">90+ Gün</th>
                    <th class="text-end">Toplam Alacak</th>
                </tr>
            </thead>
            <tbody>
                @forelse($report as $row)
                <tr>
                    <td>{{ $row['account']->code }}</td>
                    <td>
                        <a href="{{ route('accounts.show', $row['account']->id) }}" class="text-decoration-none fw-semibold">{{ $row['account']->name }}</a>
                        @if($row['account']->is_blocked) <span class="badge bg-danger">BLOKE</span> @endif
                    </td>
                    <td class="text-end text-primary">{{ number_format($row['buckets']['not_due'], 2, ',', '.') }} {{ $row['currency'] }}</td>
                    <td class="text-end">{{ number_format($row['buckets']['0_30'], 2, ',', '.') }} {{ $row['currency'] }}</td>
                    <td class="text-end">{{ number_format($row['buckets']['31_60'], 2, ',', '.') }} {{ $row['currency'] }}</td>
                    <td class="text-end">{{ number_format($row['buckets']['61_90'], 2, ',', '.') }} {{ $row['currency'] }}</td>
                    <td class="text-end fw-bold text-danger">{{ number_format($row['buckets']['90_plus'], 2, ',', '.') }} {{ $row['currency'] }}</td>
                    <td class="text-end fw-bold">{{ number_format($row['total'], 2, ',', '.') }} {{ $row['currency'] }}</td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-muted py-4">Açık müşteri alacağı bulunmuyor.</td></tr>
                @endforelse
            </tbody>
            <tfoot class="table-secondary fw-bold">
                <tr>
                    <td colspan="2">GENEL TOPLAM (TL)</td>
                    <td class="text-end">₺{{ number_format($totals['not_due'], 2, ',', '.') }}</td>
                    <td class="text-end">₺{{ number_format($totals['0_30'], 2, ',', '.') }}</td>
                    <td class="text-end">₺{{ number_format($totals['31_60'], 2, ',', '.') }}</td>
                    <td class="text-end">₺{{ number_format($totals['61_90'], 2, ',', '.') }}</td>
                    <td class="text-end text-danger">₺{{ number_format($totals['90_plus'], 2, ',', '.') }}</td>
                    <td class="text-end">₺{{ number_format($totals['total'], 2, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endsection
