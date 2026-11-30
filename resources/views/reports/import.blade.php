@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0">Eski Veri Aktarım Raporu</h4>
        <small class="text-muted">Oturum Kodu: {{ $latestBatch }}</small>
    </div>
    <div class="d-flex gap-2">
        <span class="badge bg-success fs-6">Sorunsuz: {{ $counts['imported'] }}</span>
        <span class="badge bg-warning text-dark fs-6">Düzeltilerek Aktarılan: {{ $counts['corrected'] }}</span>
        <span class="badge bg-danger fs-6">Atlanan: {{ $counts['skipped'] }}</span>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Sayfa</th>
                    <th>Satır No</th>
                    <th>Kayıt Adı / Ünvan</th>
                    <th>Durum</th>
                    <th>Açıklama / Gerekçe</th>
                </tr>
            </thead>
            <tbody>
                @foreach($logs as $log)
                <tr>
                    <td><span class="badge bg-secondary">{{ $log->sheet_name }}</span></td>
                    <td>#{{ $log->row_number }}</td>
                    <td class="fw-semibold">{{ $log->record_identifier }}</td>
                    <td>
                        @if($log->status === 'imported')
                            <span class="badge bg-success">Aktarıldı</span>
                        @elseif($log->status === 'corrected')
                            <span class="badge bg-warning text-dark">Düzeltildi</span>
                        @else
                            <span class="badge bg-danger">Atlandı</span>
                        @endif
                    </td>
                    <td class="small">{{ $log->reason }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection