<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PatronAiController;
use App\Http\Controllers\ProductStockController;
use App\Http\Controllers\TradeController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Modül 01, 07 & 09: Patron Analitik Paneli, Salt Okunur AI Asistan ve İşlem Günlüğü (Sadece Patron)
    Route::middleware('role:patron')->group(function () {
        Route::get('/patron-panel', [PatronAiController::class, 'index'])->name('patron.index');
        Route::post('/patron-panel/ask-ai', [PatronAiController::class, 'askAi'])->name('patron.ai');
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit.index');
    });

    // Modül 02: Cari Hesaplar (Patron, Muhasebe ve Satışçı görebilir; ekleme/güncelleme/ödeme sadece Patron & Muhasebe)
    Route::middleware('role:patron,muhasebe,satisci')->group(function () {
        Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
        Route::get('/accounts/{id}', [AccountController::class, 'show'])->name('accounts.show');
        Route::get('/accounts/{id}/pdf', [AccountController::class, 'exportPdf'])->name('accounts.pdf');
    });

    Route::middleware('role:patron,muhasebe')->group(function () {
        Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store');
        Route::put('/accounts/{id}', [AccountController::class, 'update'])->name('accounts.update');
        Route::post('/accounts/{id}/payment', [AccountController::class, 'storePayment'])->name('accounts.payment');
        Route::get('/aging-report', [AccountController::class, 'agingReport'])->name('accounts.aging');
        Route::get('/import-report', [DashboardController::class, 'importReport'])->name('import.report');
        Route::get('/aktarim-raporu', [DashboardController::class, 'importReport']);
    });

    // Modül 03: Stok ve Depolar (Tüm roller görebilir; ürün/transfer/düzeltme sadece Patron ve Depo)
    Route::get('/products', [ProductStockController::class, 'index'])->name('products.index');
    Route::get('/products/{id}/movements', [ProductStockController::class, 'movements'])->name('products.movements');
    Route::middleware('role:patron,depo')->group(function () {
        Route::post('/products', [ProductStockController::class, 'store'])->name('products.store');
        Route::post('/products/transfer', [ProductStockController::class, 'transfer'])->name('products.transfer');
        Route::post('/products/adjust', [ProductStockController::class, 'adjust'])->name('products.adjust');
    });

    // Modül 04 & 05: Ticari Akış: Sipariş -> İrsaliye -> Fatura -> Tahsilat & UBL-TR XML
    Route::get('/trade', [TradeController::class, 'index'])->name('trade.index');
    Route::post('/orders', [TradeController::class, 'storeOrder'])
        ->middleware('role:patron,muhasebe,satisci')->name('orders.store');
    Route::post('/orders/{id}/approve', [TradeController::class, 'approveOrder'])
        ->middleware('role:patron')->name('orders.approve');
    Route::post('/orders/{id}/reject', [TradeController::class, 'rejectOrder'])
        ->middleware('role:patron')->name('orders.reject');
    Route::post('/orders/{id}/ship', [TradeController::class, 'shipOrder'])
        ->middleware('role:patron,depo')->name('orders.ship');
    Route::post('/waybills/{id}/invoice', [TradeController::class, 'createInvoiceFromWaybill'])
        ->middleware('role:patron,muhasebe')->name('waybills.invoice');
    Route::get('/invoices/{id}/ubl-xml', [TradeController::class, 'downloadUblXml'])
        ->middleware('role:patron,muhasebe')->name('invoices.ubl');
    Route::post('/collections', [TradeController::class, 'storeCollection'])
        ->middleware('role:patron,muhasebe')->name('collections.store');
});

// Pazarlama & Tanıtım Rotaları
Route::view('/tanitim', 'landing')->name('landing');
Route::post('/demo-talep', [DashboardController::class, 'storeDemoRequest'])->name('demo.store');
Route::view('/brosur', 'brosur')->name('brosur');
Route::get('/brosur/pdf', function () {
    $pdfPath = base_path('docs/pazarlama/Vetra_ERP_Brosur_A4.pdf');
    if (file_exists($pdfPath)) {
        return response()->download($pdfPath, 'Vetra_ERP_Brosur_A4.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }
    abort(404);
})->name('brosur.pdf');
Route::view('/carousel', 'carousel')->name('carousel');
Route::get('/carousel/pdf', function () {
    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('carousel', ['isPdf' => true])
        ->setPaper([0, 0, 510.24, 637.80]); // 180mm x 225mm (4:5 LinkedIn Carousel)
    return $pdf->download('Vetra_ERP_LinkedIn_Carousel.pdf');
})->name('carousel.pdf');

Route::get('/vetra-logo.svg', function () {
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 360 90" width="360" height="90"><defs><linearGradient id="amberGrad" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" stop-color="#f59e0b"/><stop offset="100%" stop-color="#b45309"/></linearGradient></defs><rect x="6" y="10" width="70" height="70" rx="16" fill="#0f172a"/><path d="M23 28 L41 64 L59 28" fill="none" stroke="url(#amberGrad)" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="41" cy="26" r="4.5" fill="#fbbf24"/><text x="92" y="54" font-family="Segoe UI, Arial, sans-serif" font-weight="800" font-size="38" fill="#0f172a" letter-spacing="-0.5">VETRA</text><rect x="228" y="25" width="66" height="32" rx="6" fill="#d97706"/><text x="261" y="47" font-family="Segoe UI, Arial, sans-serif" font-weight="700" font-size="19" fill="#ffffff" text-anchor="middle">ERP</text><text x="93" y="74" font-family="Segoe UI, Arial, sans-serif" font-weight="600" font-size="11.5" fill="#64748b" letter-spacing="1.2">SAHA &amp; DEPO İŞLETİM SİSTEMİ</text></svg>';
    return response($svg, 200)->header('Content-Type', 'image/svg+xml');
});

Route::get('/vetra-icon.svg', function () {
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" width="512" height="512"><defs><linearGradient id="g" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" stop-color="#f59e0b"/><stop offset="100%" stop-color="#b45309"/></linearGradient></defs><rect width="512" height="512" rx="96" fill="#0f172a"/><path d="M136 156 L256 384 L376 156" fill="none" stroke="url(#g)" stroke-width="52" stroke-linecap="round" stroke-linejoin="round"/><circle cx="256" cy="142" r="26" fill="#fbbf24"/></svg>';
    return response($svg, 200)->header('Content-Type', 'image/svg+xml');
});
