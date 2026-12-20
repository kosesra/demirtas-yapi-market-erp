<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\TradeController;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\OrderCalculationService;
use App\Services\TcmbCurrencyService;
use App\Services\UnitConversionService;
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
     * Mobil uygulamanın çevrimdışı çalışabilmesi için müşteri (bakiye + risk), ürün (birim + depo stoğu)
     * ve depo verilerini tek istekte döndürür.
     */
    public function bootstrap(UnitConversionService $unitService, TcmbCurrencyService $tcmb)
    {
        $balances = DB::table('account_transactions')
            ->select('account_id', DB::raw('COALESCE(SUM(debit - credit), 0) as balance'))
            ->groupBy('account_id')
            ->pluck('balance', 'account_id');

        $customers = DB::table('accounts')
            ->where('type', 'customer')
            ->orderBy('name')
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'code' => $c->code,
                'name' => $c->name,
                'city' => $c->city,
                'phone' => $c->phone,
                'currency' => $c->currency ?? 'TRY',
                'current_balance' => round((float) ($balances[$c->id] ?? 0), 2),
                'risk_limit' => $c->risk_limit !== null ? (float) $c->risk_limit : null,
                'is_unlimited_risk' => (bool) $c->is_unlimited_risk,
                'is_blocked' => (bool) $c->is_blocked,
                'notes' => $c->notes,
            ]);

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
                foreach ($stockByProduct->get($p->id, collect()) as $row) {
                    $stocks[(string) $row->warehouse_id] = round((float) $row->qty, 3);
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
                    'sale_price' => (float) $p->sale_price,
                    'vat_rate' => (int) $p->vat_rate,
                    'critical_stock' => (float) $p->critical_stock,
                    'warehouse_stocks' => $stocks,
                ];
            });

        return response()->json([
            'synced_at' => now()->toIso8601String(),
            'tcmb_eur' => $tcmb->getEuroRate(),
            'warehouses' => $warehouses,
            'customers' => $customers,
            'products' => $products,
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
}
