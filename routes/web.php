<?php

use App\Http\Controllers\PatronAiController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductStockController;
use App\Http\Controllers\TradeController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    // Modül 07 & 09: Patron Analitik Paneli ve Salt Okunur AI Asistan (Sadece Patron)
    Route::middleware('role:patron')->group(function () {
        Route::get('/patron-panel', [PatronAiController::class, 'index'])->name('patron.index');
        Route::post('/patron-panel/ask-ai', [PatronAiController::class, 'askAi'])->name('patron.ai');
    });
    // Cari Hesaplar (Patron, Muhasebe ve Satışçı görebilir)
    Route::middleware('role:patron,muhasebe,satisci')->group(function () {
        Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
        Route::get('/accounts/{id}', [AccountController::class, 'show'])->name('accounts.show');
        Route::get('/accounts/{id}/pdf', [AccountController::class, 'exportPdf'])->name('accounts.pdf');
    });

    // Yaşlandırma ve Aktarım Raporu (Sadece Patron ve Muhasebe)
    Route::middleware('role:patron,muhasebe')->group(function () {
        Route::get('/aging-report', [AccountController::class, 'agingReport'])->name('accounts.aging');
        Route::get('/import-report', [DashboardController::class, 'importReport'])->name('import.report');
    });

    // Stok ve Depolar (Tüm roller görebilir; transfer sadece Patron ve Depo)
    Route::get('/products', [ProductStockController::class, 'index'])->name('products.index');
    Route::post('/products/transfer', [ProductStockController::class, 'transfer'])
        ->middleware('role:patron,depo')
        ->name('products.transfer');

    // Ticari Akış: Sipariş -> İrsaliye -> Fatura -> Tahsilat & UBL-TR XML
    Route::get('/trade', [TradeController::class, 'index'])->name('trade.index');
    Route::post('/orders', [TradeController::class, 'storeOrder'])
        ->middleware('role:patron,muhasebe,satisci')->name('orders.store');
    Route::post('/orders/{id}/approve', [TradeController::class, 'approveOrder'])
        ->middleware('role:patron')->name('orders.approve');
    Route::post('/orders/{id}/ship', [TradeController::class, 'shipOrder'])
        ->middleware('role:patron,depo')->name('orders.ship');
    Route::post('/waybills/{id}/invoice', [TradeController::class, 'createInvoiceFromWaybill'])
        ->middleware('role:patron,muhasebe')->name('waybills.invoice');
    Route::get('/invoices/{id}/ubl-xml', [TradeController::class, 'downloadUblXml'])
        ->middleware('role:patron,muhasebe')->name('invoices.ubl');
    Route::post('/collections', [TradeController::class, 'storeCollection'])
        ->middleware('role:patron,muhasebe')->name('collections.store');
});
Route::view('/tanitim', 'landing')->name('landing');
