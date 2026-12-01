<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Giriş Yap | Vetra ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark d-flex align-items-center min-vh-100">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card shadow">
                    <div class="card-body p-4">
                        <h4 class="text-center fw-bold mb-1">Vetra ERP</h4>
                        <p class="text-center text-muted small mb-4">Ön Muhasebe, Stok ve Saha Satış Sistemi</p>

                        @if($errors->any())
                            <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                        @endif

                        <div class="text-center mb-3"><img src="{{ asset('images/vetra-logo.svg') }}" alt="Vetra ERP Logo" style="height: 56px; width: auto;"></div>
<form method="POST" action="{{ route('login.post') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label">E-posta Adresi</label>
                                <input type="email" name="email" value="{{ old('email', 'patron@demirtas.test') }}" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Parola</label>
                                <input type="password" name="password" value="12345678" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Giriş Yap</button>
                        </form>

                        <hr>
                        <div class="small text-muted">
                            <strong>Test Kullanıcıları (Parola: 12345678):</strong><br>
                            • patron@demirtas.test (Patron)<br>
                            • muhasebe@demirtas.test (Muhasebe)<br>
                            • depo@demirtas.test (Depo Sorumlusu)<br>
                            • satisci@demirtas.test (Saha Satışçısı)
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

