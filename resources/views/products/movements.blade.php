@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0">Stok Hareket Geçmişi: {{ $product->code }} - {{ $product->name }}</h4>
        <small class="text-muted">
            Ana Birim: <strong>{{ $product->unit }}</strong>
            @if($unitService->formatRelation($product))
                | Dönüşüm: <strong>{{ $unitService->formatRelation($product) }}</strong>
            @endif
            | Kritik Stok: {{ $unitService->formatNumber((float)$product->critical_stock) }} {{ $product->unit }}
        </small>
    </div>
    <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">← Stok Listesine Dön</a>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Tarih</th>
                    <th>Depo</th>
                    <th>Hareket Tipi</th>
                    <th>Açıklama</th>
                    <th>Kullanıcı</th>
                    <th class="text-end">Miktar (Birimli)</th>
                    <th class="text-end">Depo Yürüyen Bakiye</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $runningByWh = [];
                    $typeLabels = [
                        'opening' => ['Açılış', 'bg-secondary'],
                        'purchase' => ['Alım Girişi', 'bg-success'],
                        'sale' => ['Satış Sevkiyatı', 'bg-danger'],
                        'transfer_in' => ['Transfer Giriş', 'bg-info text-dark'],
                        'transfer_out' => ['Transfer Çıkış', 'bg-warning text-dark'],
                        'adjustment' => ['Sayım Düzeltme', 'bg-primary'],
                    ];
                @endphp
                @forelse($movements as $m)
                @php
                    $runningByWh[$m->warehouse_id] = round(($runningByWh[$m->warehouse_id] ?? 0) + (float)$m->quantity, 3);
                    $badge = $typeLabels[$m->type] ?? [$m->type, 'bg-secondary'];
                @endphp
                <tr>
                    <td class="small">{{ \Carbon\Carbon::parse($m->movement_date)->format('d.m.Y H:i') }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $m->warehouse_name }}</span></td>
                    <td><span class="badge {{ $badge[1] }}">{{ $badge[0] }}</span></td>
                    <td class="small">{{ $m->description }}</td>
                    <td class="small text-muted">{{ $m->user_name ?? 'Sistem' }}</td>
                    <td class="text-end fw-bold {{ $m->quantity >= 0 ? 'text-success' : 'text-danger' }}">
                        {{ $m->quantity >= 0 ? '+' : '-' }}{{ $unitService->formatDualQuantity(abs((float)$m->quantity), $product) }}
                    </td>
                    <td class="text-end fw-semibold">
                        {{ $unitService->formatDualQuantity($runningByWh[$m->warehouse_id], $product) }}
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Bu ürün için henüz stok hareketi kaydedilmemiş.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
