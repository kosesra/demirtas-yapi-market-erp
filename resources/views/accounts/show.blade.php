@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0">{{ $account->name }} ({{ $account->code }})</h4>
        <small class="text-muted">VKN: {{ $account->tax_number ?? '-' }} | Vergi Dairesi: {{ $account->tax_office ?? '-' }}</small>
    </div>
    <a href="{{ route('accounts.pdf', $account->id) }}" class="btn btn-danger">PDF Ekstre İndir</a>
</div>

<div class="card shadow-sm">
    <table class="table table-bordered mb-0">
        <thead class="table-light">
            <tr>
                <th>Tarih</th>
                <th>Belge No</th>
                <th>Açıklama</th>
                <th class="text-end">Borç</th>
                <th class="text-end">Alacak</th>
                <th class="text-end">Yürüyen Bakiye</th>
            </tr>
        </thead>
        <tbody>
            @php $running = 0; @endphp
            @foreach($transactions as $tx)
            @php $running += ($tx->debit - $tx->credit); @endphp
            <tr>
                <td>{{ $tx->transaction_date }}</td>
                <td>{{ $tx->document_no }}</td>
                <td>{{ $tx->description }}</td>
                <td class="text-end">{{ number_format($tx->debit, 2, ',', '.') }}</td>
                <td class="text-end">{{ number_format($tx->credit, 2, ',', '.') }}</td>
                <td class="text-end fw-bold">{{ number_format(abs($running), 2, ',', '.') }} {{ $account->currency }} ({{ $running >= 0 ? 'B' : 'A' }})</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection