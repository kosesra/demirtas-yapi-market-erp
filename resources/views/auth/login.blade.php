<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş Yap | Vetra ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark d-flex align-items-center min-vh-100">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card shadow">
                    <div class="card-body p-4">
                        @if($errors->any())
                            <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                        @endif

                        <div class="text-center mb-3">
                            <img src="/vetra-logo.svg" alt="Vetra ERP Logo" style="height: 68px; width: auto;" class="mb-2">
                        </div>

                        <form method="POST" action="{{ route('login.post') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label" for="email">E-posta Adresi</label>
                                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="ornek@firma.com" autocomplete="username" required autofocus>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="password">Parola</label>
                                <input id="password" type="password" name="password" class="form-control" placeholder="••••••••" autocomplete="current-password" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Giriş Yap</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
