@extends('layouts.app')
@section('content')
<h4 class="mb-3">Alacak Yaşlandırma Raporu (Açık Müşteri Bakiyeleri)</h4>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Cari Kodu</th>
                    <th>Müşteri Ünvanı</th>
                    <th class="text-end">0-30 Gün</th>
                    <th class="text-end">31-60 Gün</th>
                    <th class="text-end">61-90 Gün</th>
                    <th class="text-end text-warning">90+ Gün</th>
                    <th class="text-end">Toplam Alacak</th>
                </tr>
            </thead>
            <tbody>
                @foreach($report as $row)
                <tr>
                    <td>{{ $row['account']->code }}</td>
                    <td>{{ $row['account']->name }}</td>
                    <td class="text-end">{{ number_format($row['buckets']['0_30'], 2, ',', '.') }} ₺</td>
                    <td class="text-end">{{ number_format($row['buckets']['31_60'], 2, ',', '.') }} ₺</td>
                    <td class="text-end">{{ number_format($row['buckets']['61_90'], 2, ',', '.') }} ₺</td>
                    <td class="text-end fw-bold text-danger">{{ number_format($row['buckets']['90_plus'], 2, ',', '.') }} ₺</td>
                    <td class="text-end fw-bold">{{ number_format($row['total'], 2, ',', '.') }} ₺</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection