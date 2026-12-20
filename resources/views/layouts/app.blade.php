<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vetra ERP | Demirtaş Yapı Market</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4 shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ route('dashboard') }}">
                <img src="/vetra-icon.svg" alt="Vetra ERP" width="26" height="26" class="rounded">
                <span>Vetra ERP</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active fw-semibold' : '' }}" href="{{ route('dashboard') }}">Ana Panel</a>
                    </li>
                    @if(!auth()->user()->hasRole('depo'))
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('accounts.*') && !request()->routeIs('accounts.aging') ? 'active fw-semibold' : '' }}" href="{{ route('accounts.index') }}">Cari Hesaplar</a>
                    </li>
                    @endif
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('products.*') ? 'active fw-semibold' : '' }}" href="{{ route('products.index') }}">Stok &amp; Depolar</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-bold text-warning {{ request()->routeIs('trade.*') ? 'active' : '' }}" href="{{ route('trade.index') }}">
                            @if(auth()->user()->hasRole('depo'))
                                Sevkiyat &amp; İrsaliye
                            @elseif(auth()->user()->hasRole('satisci'))
                                Saha Sipariş
                            @else
                                Sipariş &amp; Fatura
                            @endif
                        </a>
                    </li>
                    @if(auth()->user()->hasRole('patron') || auth()->user()->hasRole('muhasebe'))
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('accounts.aging') ? 'active fw-semibold' : '' }}" href="{{ route('accounts.aging') }}">Yaşlandırma</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('import.report') ? 'active fw-semibold' : '' }}" href="{{ route('import.report') }}">Aktarım Raporu</a>
                    </li>
                    @endif
                    @if(auth()->user()->hasRole('patron'))
                    <li class="nav-item">
                        <a class="nav-link fw-bold text-info {{ request()->routeIs('patron.*') ? 'active' : '' }}" href="{{ route('patron.index') }}">Patron Paneli &amp; Vetra Zeka</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('audit.*') ? 'active fw-semibold' : '' }}" href="{{ route('audit.index') }}">İşlem Kayıtları</a>
                    </li>
                    @endif
                </ul>
                <div class="d-flex align-items-center text-white gap-2">
                    <span class="badge bg-warning text-dark">{{ auth()->user()->role->display_name }}</span>
                    <span class="small d-none d-md-inline">{{ auth()->user()->name }}</span>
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
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
