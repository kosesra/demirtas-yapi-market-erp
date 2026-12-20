@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0">İşlem Kayıtları (Audit Log)</h4>
        <small class="text-muted">Kim, neyi, ne zaman ekledi, değiştirdi, onayladı veya sevk etti?</small>
    </div>
</div>

<form class="row g-2 mb-3">
    <div class="col-md-3">
        <select name="user_id" class="form-select form-select-sm">
            <option value="">Tüm Kullanıcılar</option>
            @foreach($users as $u)
                <option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <select name="action" class="form-select form-select-sm">
            <option value="">Tüm İşlemler</option>
            @foreach($actions as $act)
                <option value="{{ $act }}" @selected(request('action') == $act)>{{ $act }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <select name="model_type" class="form-select form-select-sm">
            <option value="">Tüm Kayıt Türleri</option>
            @foreach($models as $m)
                <option value="{{ $m }}" @selected(request('model_type') == $m)>{{ $m }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <button class="btn btn-sm btn-primary w-100">Filtrele</button>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Tarih / Saat</th>
                    <th>Kullanıcı</th>
                    <th>İşlem</th>
                    <th>Kayıt</th>
                    <th>Detaylar (Eski → Yeni)</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                <tr>
                    <td class="small">{{ \Carbon\Carbon::parse($log->created_at)->format('d.m.Y H:i:s') }}</td>
                    <td class="small fw-semibold">{{ $log->user_name ?? 'Sistem / CLI' }}</td>
                    <td><span class="badge bg-secondary">{{ $log->action }}</span></td>
                    <td class="small">{{ $log->model_type }} @if($log->model_id)#{{ $log->model_id }}@endif</td>
                    <td class="small text-muted" style="max-width: 420px; word-break: break-word;">
                        @if($log->old_values)
                            <div><strong>Eski:</strong> <code>{{ $log->old_values }}</code></div>
                        @endif
                        @if($log->new_values)
                            <div><strong>Yeni:</strong> <code>{{ $log->new_values }}</code></div>
                        @endif
                    </td>
                    <td class="small text-muted">{{ $log->ip_address ?? '-' }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Henüz işlem kaydı bulunmuyor.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $logs->links('pagination::bootstrap-5') }}</div>
@endsection
