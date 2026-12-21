<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\PatronAiController;
use App\Http\Controllers\ProductStockController;
use App\Http\Controllers\TradeController;
use App\Models\User;
use App\Services\AgingReportService;
use App\Services\AuditLogService;
use App\Services\OrderCalculationService;
use App\Services\TcmbCurrencyService;
use App\Services\UnitConversionService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MobileApiController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'device_name' => 'nullable|string|max:100',
        ]);

        $user = User::with('role')->where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'E-posta veya parola hatalı.'], 401);
        }

        if (!$user->is_active) {
            return response()->json(['message' => 'Hesabınız aktif değil.'], 403);
        }

        $plainToken = Str::random(64);
        DB::table('api_tokens')->insert([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $plainToken),
            'device_name' => $data['device_name'] ?? 'expo-mobile',
            'expires_at' => now()->addDays(30),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AuditLogService::record('api_login', 'User', $user->id, null, [
            'device' => $data['device_name'] ?? 'expo-mobile',
        ], $user->id);

        return response()->json([
            'token' => $plainToken,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role?->name,
                'role_display' => $user->role?->display_name,
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $bearer = $request->bearerToken();
        if ($bearer) {
            DB::table('api_tokens')->where('token_hash', hash('sha256', $bearer))->delete();
        }
        AuditLogService::record('api_logout', 'User', Auth::id());

        return response()->json(['message' => 'Çıkış yapıldı.']);
    }

    /**
     * Çevrimdışı çalışma + hızlı navigasyon için müşteri, tedarikçi, ürün ve depo kataloğunu döndürür.
     */
    public function bootstrap(UnitConversionService $unitService, TcmbCurrencyService $tcmb)
    {
        $balances = DB::table('account_transactions')
            ->select('account_id', DB::raw('COALESCE(SUM(debit - credit), 0) as balance'))
            ->groupBy('account_id')
            ->pluck('balance', 'account_id');

        $allAccounts = DB::table('accounts')
            ->orderBy('name')
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'code' => $c->code,
                'name' => $c->name,
                'type' => $c->type,
                'city' => $c->city,
                'phone' => $c->phone,
                'tax_number' => $c->tax_number,
                'currency' => $c->currency ?? 'TRY',
                'current_balance' => round((float) ($balances[$c->id] ?? 0), 2),
                'risk_limit' => $c->risk_limit !== null ? (float) $c->risk_limit : null,
                'is_unlimited_risk' => (bool) $c->is_unlimited_risk,
                'is_blocked' => (bool) $c->is_blocked,
                'notes' => $c->notes,
            ]);

        $customers = $allAccounts->where('type', 'customer')->values();
        $suppliers = $allAccounts->where('type', 'supplier')->values();

        $warehouses = DB::table('warehouses')->orderBy('id')->get(['id', 'code', 'name']);

        $stockByProduct = DB::table('stock_movements')
            ->select('product_id', 'warehouse_id', DB::raw('COALESCE(SUM(quantity), 0) as qty'))
            ->groupBy('product_id', 'warehouse_id')
            ->get()
            ->groupBy('product_id');

        $products = DB::table('products')
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(function ($p) use ($stockByProduct, $unitService) {
                $stocks = [];
                $totalStock = 0.0;
                foreach ($stockByProduct->get($p->id, collect()) as $row) {
                    $q = round((float) $row->qty, 3);
                    $stocks[(string) $row->warehouse_id] = $q;
                    $totalStock += $q;
                }

                return [
                    'id' => $p->id,
                    'code' => $p->code,
                    'name' => $p->name,
                    'category' => $p->category,
                    'unit' => $p->unit,
                    'sub_unit' => $p->sub_unit,
                    'conversion_rate' => (float) $p->conversion_rate,
                    'conversion_direction' => $p->conversion_direction ?? 'base_to_sub',
                    'unit_relation' => $unitService->formatRelation($p),
                    'purchase_price' => (float) $p->purchase_price,
                    'sale_price' => (float) $p->sale_price,
                    'vat_rate' => (int) $p->vat_rate,
                    'critical_stock' => (float) $p->critical_stock,
                    'total_stock' => round($totalStock, 3),
                    'warehouse_stocks' => $stocks,
                ];
            });

        return response()->json([
            'synced_at' => now()->toIso8601String(),
            'tcmb_eur' => $tcmb->getEuroRate(),
            'warehouses' => $warehouses,
            'customers' => $customers,
            'suppliers' => $suppliers,
            'accounts' => $allAccounts->values(),
            'products' => $products,
        ]);
    }

    public function dashboard(TcmbCurrencyService $tcmb)
    {
        $totalAccounts = DB::table('accounts')->count();
        $blockedAccounts = DB::table('accounts')->where('is_blocked', true)->count();
        $totalProducts = DB::table('products')->where('is_active', true)->count();
        $pendingOrders = DB::table('orders')->where('status', 'pending_approval')->count();

        $totalReceivables = (float) DB::table('accounts')
            ->join('account_transactions', 'accounts.id', '=', 'account_transactions.account_id')
            ->where('accounts.type', 'customer')
            ->where('accounts.currency', 'TRY')
            ->selectRaw('accounts.id, SUM(account_transactions.debit - account_transactions.credit) as bal')
            ->groupBy('accounts.id')
            ->get()
            ->filter(fn ($r) => (float) $r->bal > 0)
            ->sum('bal');

        $criticalStockCount = DB::table('products')
            ->leftJoin('stock_movements', 'products.id', '=', 'stock_movements.product_id')
            ->where('products.is_active', true)
            ->select('products.id', 'products.critical_stock', DB::raw('COALESCE(SUM(stock_movements.quantity), 0) as total_stock'))
            ->groupBy('products.id', 'products.critical_stock')
            ->havingRaw('COALESCE(SUM(stock_movements.quantity), 0) <= products.critical_stock')
            ->get()
            ->count();

        $recentOrders = DB::table('orders')
            ->join('accounts', 'orders.account_id', '=', 'accounts.id')
            ->join('warehouses', 'orders.warehouse_id', '=', 'warehouses.id')
            ->select('orders.id', 'orders.order_no', 'orders.status', 'orders.grand_total', 'orders.created_at', 'accounts.name as account_name', 'warehouses.name as warehouse_name')
            ->orderByDesc('orders.id')
            ->limit(8)
            ->get();

        return response()->json([
            'stats' => [
                'total_accounts' => $totalAccounts,
                'blocked_accounts' => $blockedAccounts,
                'total_products' => $totalProducts,
                'critical_stock_count' => $criticalStockCount,
                'total_receivables' => round($totalReceivables, 2),
                'pending_orders' => $pendingOrders,
            ],
            'tcmb_eur' => $tcmb->getEuroRate(),
            'recent_orders' => $recentOrders,
        ]);
    }

    public function accountShow(int $id, TcmbCurrencyService $tcmb)
    {
        $account = DB::table('accounts')->where('id', $id)->first();
        if (!$account) {
            return response()->json(['message' => 'Cari hesap bulunamadı.'], 404);
        }

        $transactions = DB::table('account_transactions')
            ->where('account_id', $id)
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $eurInfo = $tcmb->getEuroRate();
        $running = 0.0;
        $historicalTry = 0.0;
        $ledger = $transactions->map(function ($tx) use (&$running, &$historicalTry) {
            $net = (float) $tx->debit - (float) $tx->credit;
            $running = round($running + $net, 2);
            $historicalTry = round($historicalTry + ($net * (float) ($tx->exchange_rate ?: 1)), 2);

            return [
                'id' => $tx->id,
                'type' => $tx->type,
                'document_no' => $tx->document_no,
                'transaction_date' => $tx->transaction_date,
                'due_date' => $tx->due_date,
                'debit' => (float) $tx->debit,
                'credit' => (float) $tx->credit,
                'running_balance' => $running,
                'currency' => $tx->currency,
                'exchange_rate' => (float) ($tx->exchange_rate ?: 1),
                'description' => $tx->description,
            ];
        });

        $fxSummary = null;
        if ($account->currency === 'EUR') {
            $currentTry = round($running * (float) $eurInfo['rate'], 2);
            $fxSummary = [
                'balance_eur' => $running,
                'historical_try' => $historicalTry,
                'current_try' => $currentTry,
                'fx_diff_try' => round($currentTry - $historicalTry, 2),
                'eur_rate' => (float) $eurInfo['rate'],
                'eur_date' => $eurInfo['date'] ?? null,
            ];
        }

        return response()->json([
            'account' => $account,
            'current_balance' => $running,
            'fx_summary' => $fxSummary,
            'eur_info' => $eurInfo,
            'transactions' => $ledger->values(),
        ]);
    }

    public function storeAccountPayment(Request $request, int $id, TcmbCurrencyService $tcmb)
    {
        $request->headers->set('Accept', 'application/json');
        return app(AccountController::class)->storePayment($request, $id, $tcmb);
    }

    public function productMovements(int $id, UnitConversionService $unitService)
    {
        $product = DB::table('products')->where('id', $id)->first();
        if (!$product) {
            return response()->json(['message' => 'Ürün bulunamadı.'], 404);
        }

        $movements = DB::table('stock_movements')
            ->join('warehouses', 'stock_movements.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('users', 'stock_movements.created_by', '=', 'users.id')
            ->where('stock_movements.product_id', $id)
            ->select(
                'stock_movements.*',
                'warehouses.name as warehouse_name',
                'users.name as user_name'
            )
            ->orderBy('stock_movements.movement_date')
            ->orderBy('stock_movements.id')
            ->get();

        $running = 0.0;
        $rows = $movements->map(function ($m) use (&$running) {
            $running = round($running + (float) $m->quantity, 3);
            return [
                'id' => $m->id,
                'type' => $m->type,
                'warehouse_name' => $m->warehouse_name,
                'quantity' => (float) $m->quantity,
                'running_balance' => $running,
                'movement_date' => $m->movement_date,
                'notes' => $m->description ?? '',
                'user_name' => $m->user_name ?? 'Sistem',
            ];
        })->reverse()->values();

        return response()->json([
            'product' => [
                'id' => $product->id,
                'code' => $product->code,
                'name' => $product->name,
                'unit' => $product->unit,
                'sub_unit' => $product->sub_unit,
                'unit_relation' => $unitService->formatRelation($product),
            ],
            'current_total' => $running,
            'movements' => $rows,
        ]);
    }

    public function transferStock(Request $request, UnitConversionService $unitService)
    {
        $request->headers->set('Accept', 'application/json');
        return app(ProductStockController::class)->transfer($request, $unitService);
    }

    public function adjustStock(Request $request, UnitConversionService $unitService)
    {
        $request->headers->set('Accept', 'application/json');
        return app(ProductStockController::class)->adjust($request, $unitService);
    }

    public function trade(UnitConversionService $unitService)
    {
        $orders = DB::table('orders')
            ->join('accounts', 'orders.account_id', '=', 'accounts.id')
            ->join('warehouses', 'orders.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('users', 'orders.created_by', '=', 'users.id')
            ->select(
                'orders.*',
                'accounts.name as account_name',
                'accounts.code as account_code',
                'warehouses.name as warehouse_name',
                'users.name as created_by_name'
            )
            ->orderByDesc('orders.id')
            ->limit(30)
            ->get();

        $orderIds = $orders->pluck('id')->all();
        $itemsByOrder = DB::table('order_items')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->whereIn('order_items.order_id', $orderIds)
            ->select(
                'order_items.*',
                'products.code as product_code',
                'products.name as product_name',
                'products.unit as base_unit',
                'products.sub_unit',
                'products.conversion_rate',
                'products.conversion_direction'
            )
            ->get()
            ->map(function ($it) use ($unitService) {
                $remaining = round(max(0, (float) $it->quantity - (float) $it->shipped_quantity), 3);
                $it->remaining_quantity = $remaining;
                $it->unit_relation = $unitService->formatRelation((object) [
                    'unit' => $it->base_unit,
                    'sub_unit' => $it->sub_unit,
                    'conversion_rate' => $it->conversion_rate,
                    'conversion_direction' => $it->conversion_direction,
                ]);
                return $it;
            })
            ->groupBy('order_id');

        $ordersPayload = $orders->map(function ($o) use ($itemsByOrder) {
            $o->items = $itemsByOrder->get($o->id, collect())->values();
            return $o;
        });

        $waybills = DB::table('waybills')
            ->join('orders', 'waybills.order_id', '=', 'orders.id')
            ->join('accounts', 'orders.account_id', '=', 'accounts.id')
            ->leftJoin('invoices', 'waybills.id', '=', 'invoices.waybill_id')
            ->select(
                'waybills.*',
                'orders.order_no',
                'accounts.name as account_name',
                'invoices.id as invoice_id',
                'invoices.invoice_no'
            )
            ->orderByDesc('waybills.id')
            ->limit(25)
            ->get();

        $invoices = DB::table('invoices')
            ->join('accounts', 'invoices.account_id', '=', 'accounts.id')
            ->select('invoices.*', 'accounts.name as account_name')
            ->orderByDesc('invoices.id')
            ->limit(25)
            ->get();

        $collections = DB::table('collections')
            ->join('accounts', 'collections.account_id', '=', 'accounts.id')
            ->select('collections.*', 'accounts.name as account_name')
            ->orderByDesc('collections.id')
            ->limit(25)
            ->get();

        return response()->json([
            'orders' => $ordersPayload,
            'waybills' => $waybills,
            'invoices' => $invoices,
            'collections' => $collections,
        ]);
    }

    public function orders()
    {
        $orders = DB::table('orders')
            ->join('accounts', 'orders.account_id', '=', 'accounts.id')
            ->join('warehouses', 'orders.warehouse_id', '=', 'warehouses.id')
            ->select('orders.*', 'accounts.name as account_name', 'warehouses.name as warehouse_name')
            ->orderByDesc('orders.id')
            ->limit(50)
            ->get();

        return response()->json(['orders' => $orders]);
    }

    public function storeOrder(
        Request $request,
        OrderCalculationService $calcService,
        UnitConversionService $unitService
    ) {
        $request->headers->set('Accept', 'application/json');
        return app(TradeController::class)->storeOrder($request, $calcService, $unitService);
    }

    public function approveOrder(Request $request, int $id)
    {
        $request->headers->set('Accept', 'application/json');
        return app(TradeController::class)->approveOrder($id);
    }

    public function rejectOrder(Request $request, int $id)
    {
        $request->headers->set('Accept', 'application/json');
        return app(TradeController::class)->rejectOrder($request, $id);
    }

    public function shipOrder(Request $request, int $id, UnitConversionService $unitService)
    {
        $request->headers->set('Accept', 'application/json');
        return app(TradeController::class)->shipOrder($request, $id, $unitService);
    }

    public function createInvoice(Request $request, int $id, OrderCalculationService $calcService)
    {
        $request->headers->set('Accept', 'application/json');
        return app(TradeController::class)->createInvoiceFromWaybill($id, $calcService);
    }

    public function invoiceUblXml(int $id, OrderCalculationService $calcService, UnitConversionService $unitService)
    {
        $invoice = DB::table('invoices')->where('id', $id)->first();
        if (!$invoice) {
            return response()->json(['message' => 'Fatura bulunamadı.'], 404);
        }

        $resp = app(TradeController::class)->downloadUblXml($id, $calcService, $unitService);
        return response()->json([
            'invoice_no' => $invoice->invoice_no,
            'uuid' => $invoice->ettn_uuid,
            'xml' => $resp->getContent(),
        ]);
    }

    public function storeCollection(Request $request)
    {
        $request->headers->set('Accept', 'application/json');
        return app(TradeController::class)->storeCollection($request);
    }

    public function aging(AgingReportService $agingService, TcmbCurrencyService $tcmb)
    {
        $eurInfo = $tcmb->getEuroRate();
        $report = $agingService->buildCustomerAgingReport(null, (float) $eurInfo['rate']);

        return response()->json([
            'eur_info' => $eurInfo,
            'totals_try' => $report['totals_try'],
            'rows' => array_slice($report['rows'], 0, 80),
            'total_rows' => count($report['rows']),
        ]);
    }

    public function importReport()
    {
        $summary = DB::table('import_logs')
            ->selectRaw('sheet_name, status, COUNT(*) as total')
            ->groupBy('sheet_name', 'status')
            ->get();

        $logs = DB::table('import_logs')
            ->orderByRaw("CASE status WHEN 'skipped' THEN 1 WHEN 'corrected' THEN 2 ELSE 3 END")
            ->orderBy('id')
            ->limit(100)
            ->get();

        return response()->json([
            'summary' => $summary,
            'logs' => $logs,
            'counts' => [
                'accounts' => DB::table('accounts')->count(),
                'products' => DB::table('products')->count(),
                'blocked_accounts' => DB::table('accounts')->where('is_blocked', true)->count(),
            ],
        ]);
    }

    public function patron(AgingReportService $agingService, TcmbCurrencyService $tcmb)
    {
        $today = Carbon::today()->toDateString();
        $monthStart = Carbon::now()->startOfMonth()->toDateString();
        $next30Days = Carbon::today()->addDays(30)->toDateString();
        $eurInfo = $tcmb->getEuroRate();

        $metrics = [
            'daily_sales' => (float) DB::table('invoices')->whereDate('invoice_date', $today)->sum('grand_total'),
            'monthly_sales' => (float) DB::table('invoices')->where('invoice_date', '>=', $monthStart)->sum('grand_total'),
            'daily_collections' => (float) DB::table('collections')->whereDate('collection_date', $today)->sum('amount'),
            'monthly_collections' => (float) DB::table('collections')->where('collection_date', '>=', $monthStart)->sum('amount'),
        ];

        $agingData = $agingService->buildCustomerAgingReport(null, (float) $eurInfo['rate']);
        $overdueSummary = [
            'overdue_total' => $agingData['totals_try']['overdue_total'],
            'over_90_total' => $agingData['totals_try']['90_plus'],
            'total_receivable' => $agingData['totals_try']['total'],
            'top_overdue' => array_values(array_slice(array_filter($agingData['rows'], fn ($r) => $r['overdue_total'] > 0), 0, 5)),
        ];

        $upcomingInvoices = $agingService->getOpenUpcomingInvoices(Carbon::today(), 30)->values();
        $upcomingChecks = DB::table('collections')
            ->join('accounts', 'collections.account_id', '=', 'accounts.id')
            ->where('collections.method', 'check')
            ->whereBetween('collections.check_due_date', [$today, $next30Days])
            ->select('collections.id', 'collections.receipt_no', 'collections.amount', 'collections.check_due_date', 'accounts.name as account_name')
            ->orderBy('collections.check_due_date')
            ->get();

        $expectedInvoices = round((float) $upcomingInvoices->sum('open_amount'), 2);
        $expectedChecks = round((float) $upcomingChecks->sum('amount'), 2);

        return response()->json([
            'metrics' => $metrics,
            'overdue_summary' => $overdueSummary,
            'cash_flow' => [
                'expected_from_invoices' => $expectedInvoices,
                'expected_from_checks' => $expectedChecks,
                'total_expected_30d' => round($expectedInvoices + $expectedChecks, 2),
            ],
            'upcoming_invoices' => $upcomingInvoices,
            'upcoming_checks' => $upcomingChecks,
            'eur_info' => $eurInfo,
            'has_gemini_key' => !empty(config('services.gemini.api_key')),
        ]);
    }

    public function askAi(Request $request, AgingReportService $agingService, TcmbCurrencyService $tcmb)
    {
        return app(PatronAiController::class)->askAi($request, $agingService, $tcmb);
    }

    public function auditLogs()
    {
        $logs = DB::table('audit_logs')
            ->leftJoin('users', 'audit_logs.user_id', '=', 'users.id')
            ->select('audit_logs.*', 'users.name as user_name')
            ->orderByDesc('audit_logs.id')
            ->limit(60)
            ->get();

        return response()->json(['logs' => $logs]);
    }

    private function convertWebResponse($response, string $fallbackSuccess)
    {
        if ($response instanceof RedirectResponse) {
            $session = $response->getSession();
            if ($session && $session->has('errors')) {
                $errors = $session->get('errors');
                $first = method_exists($errors, 'first') ? $errors->first() : 'İşlem doğrulama hatası.';
                return response()->json(['message' => $first], 422);
            }
            $msg = $session && $session->has('success') ? $session->get('success') : $fallbackSuccess;
            return response()->json(['status' => 'ok', 'message' => $msg], 200);
        }

        return $response;
    }
}
