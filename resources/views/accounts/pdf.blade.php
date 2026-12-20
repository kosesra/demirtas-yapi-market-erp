<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #ccc; padding: 6px; text-align: left; }
        th { background: #f2f2f2; }
        .right { text-align: right; }
        .box { background: #f8fafc; border: 1px solid #cbd5e1; padding: 8px; margin-top: 10px; }
    </style>
</head>
<body>
    <h2>Vetra ERP — DEMİRTAŞ YAPI MARKET CARİ HESAP EKSTRESİ</h2>
    <p><strong>Cari Ünvanı:</strong> {{ $account->name }} ({{ $account->code }})<br>
    <strong>VKN / Daire:</strong> {{ $account->tax_number ?? '-' }} / {{ $account->tax_office ?? '-' }}<br>
    <strong>Düzenleme Tarihi:</strong> {{ now()->format('d.m.Y H:i') }} | <strong>TCMB EUR:</strong> {{ number_format($eurInfo['rate'], 4, ',', '.') }} ₺ ({{ $eurInfo['date'] }})</p>

    @if(!empty($fxSummary))
    <div class="box">
        <strong>Dövizli Cari Özeti (EUR):</strong>
        Net Bakiye: {{ number_format(abs($fxSummary['net_eur']), 2, ',', '.') }} EUR ({{ $fxSummary['net_eur'] >= 0 ? 'B' : 'A' }}) |
        Güncel TL Karşılığı: {{ number_format(abs($fxSummary['current_try']), 2, ',', '.') }} ₺ |
        Kur Farkı: {{ $fxSummary['fx_diff'] >= 0 ? '+' : '' }}{{ number_format($fxSummary['fx_diff'], 2, ',', '.') }} ₺
    </div>
    @endif

    <table>
        <thead>
            <tr>
                <th>Tarih</th>
                <th>Vade</th>
                <th>Belge No</th>
                <th>Açıklama</th>
                <th class="right">Borç</th>
                <th class="right">Alacak</th>
                <th class="right">Bakiye</th>
            </tr>
        </thead>
        <tbody>
            @php $running = 0; @endphp
            @foreach($transactions as $tx)
            @php $running = round($running + ((float)$tx->debit - (float)$tx->credit), 2); @endphp
            <tr>
                <td>{{ $tx->transaction_date }}</td>
                <td>{{ $tx->due_date ?? '-' }}</td>
                <td>{{ $tx->document_no }}</td>
                <td>{{ $tx->description }}</td>
                <td class="right">{{ number_format($tx->debit, 2, ',', '.') }}</td>
                <td class="right">{{ number_format($tx->credit, 2, ',', '.') }}</td>
                <td class="right">{{ number_format(abs($running), 2, ',', '.') }} {{ $account->currency }} ({{ $running >= 0 ? 'B' : 'A' }})</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
