<?php

use App\Http\Controllers\Api\MobileApiController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [MobileApiController::class, 'login']);

Route::middleware('api.token')->group(function () {
    Route::post('/auth/logout', [MobileApiController::class, 'logout']);
    Route::get('/bootstrap', [MobileApiController::class, 'bootstrap']);
    Route::get('/dashboard', [MobileApiController::class, 'dashboard']);

    // Cari Hesaplar
    Route::middleware('role:patron,muhasebe,satisci')->group(function () {
        Route::get('/accounts/{id}', [MobileApiController::class, 'accountShow']);
    });
    Route::middleware('role:patron,muhasebe')->group(function () {
        Route::post('/accounts/{id}/payment', [MobileApiController::class, 'storeAccountPayment']);
        Route::get('/aging', [MobileApiController::class, 'aging']);
        Route::get('/import-report', [MobileApiController::class, 'importReport']);
    });

    // Stok & Depolar
    Route::get('/products/{id}/movements', [MobileApiController::class, 'productMovements']);
    Route::middleware('role:patron,depo')->group(function () {
        Route::post('/products/transfer', [MobileApiController::class, 'transferStock']);
        Route::post('/products/adjust', [MobileApiController::class, 'adjustStock']);
    });

    // Sipariş -> İrsaliye -> Fatura -> Tahsilat & UBL-TR XML
    Route::get('/trade', [MobileApiController::class, 'trade']);
    Route::get('/orders', [MobileApiController::class, 'orders']);
    Route::post('/orders', [MobileApiController::class, 'storeOrder'])
        ->middleware('role:patron,muhasebe,satisci');
    Route::post('/orders/{id}/approve', [MobileApiController::class, 'approveOrder'])
        ->middleware('role:patron');
    Route::post('/orders/{id}/reject', [MobileApiController::class, 'rejectOrder'])
        ->middleware('role:patron');
    Route::post('/orders/{id}/ship', [MobileApiController::class, 'shipOrder'])
        ->middleware('role:patron,depo');
    Route::post('/waybills/{id}/invoice', [MobileApiController::class, 'createInvoice'])
        ->middleware('role:patron,muhasebe');
    Route::get('/invoices/{id}/ubl-xml', [MobileApiController::class, 'invoiceUblXml'])
        ->middleware('role:patron,muhasebe');
    Route::post('/collections', [MobileApiController::class, 'storeCollection'])
        ->middleware('role:patron,muhasebe');

    // Patron Paneli, Vetra Zeka & İşlem Kayıtları
    Route::middleware('role:patron')->group(function () {
        Route::get('/patron', [MobileApiController::class, 'patron']);
        Route::post('/patron/ask-ai', [MobileApiController::class, 'askAi']);
        Route::get('/audit-logs', [MobileApiController::class, 'auditLogs']);
    });
});
