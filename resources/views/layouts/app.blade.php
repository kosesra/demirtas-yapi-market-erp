<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demirtaş Yapı Market | Ön Muhasebe & ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold" href="{{ route('dashboard') }}">Demirtaş Yapı Market</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
    <span class="navbar-toggler-icon"></span>
</button>
            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('dashboard') }}">Ana Panel</a>
                    </li>
                    @if(!auth()->user()->hasRole('depo'))
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('accounts.index') }}">Cari Hesaplar</a>
                    </li>
                    @endif
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('products.index') }}">Stok & Depolar</a>
                    </li>
                    @if(auth()->user()->hasRole('patron') || auth()->user()->hasRole('muhasebe'))
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('accounts.aging') }}">Yaşlandırma</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('import.report') }}">Aktarım Raporu</a>
                    </li>
                    <li class="nav-item"><a class="nav-link fw-bold text-warning" href="{{ route('trade.index') }}">Sipariş & Fatura</a></li>
                    @if(auth()->user()->hasRole('patron'))
<li class="nav-item"><a class="nav-link fw-bold text-info" href="{{ route('patron.index') }}">Patron Paneli & AI</a></li>
@endif
                    @endif
                </ul>
                <div class="d-flex align-items-center text-white gap-3">
                    <span class="badge bg-warning text-dark">{{ auth()->user()->role->display_name }}</span>
                    <span>{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-light">Çıkış</button>
                    </form>
                </div>
            </div>
        </div>
    </nav>

    <div class="container pb-5">
        @yield('content')
    </div>
</body>
</html>