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
    </style>
</head>
<body>
    <h2>DEMİRTAŞ YAPI MARKET - CARİ HESAP EKSTRESİ</h2>
    <p><strong>Cari Ünvanı:</strong> {{ $account->name }} ({{ $account->code }})<br>
    <strong>VKN / Daire:</strong> {{ $account->tax_number ?? '-' }} / {{ $account->tax_office ?? '-' }}<br>
    <strong>Düzenleme Tarihi:</strong> {{ now()->format('d.m.Y H:i') }} | <strong>TCMB EUR:</strong> {{ number_format($eurInfo['rate'], 4, ',', '.') }} ₺</p>

    <table>
        <thead>
            <tr>
                <th>Tarih</th>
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
            @php $running += ($tx->debit - $tx->credit); @endphp
            <tr>
                <td>{{ $tx->transaction_date }}</td>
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