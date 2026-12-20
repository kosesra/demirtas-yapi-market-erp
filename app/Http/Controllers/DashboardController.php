<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $totalReceivableTry = (float) DB::table('accounts')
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
            ->where('products.critical_stock', '>', 0)
            ->select('products.id', 'products.critical_stock', DB::raw('COALESCE(SUM(stock_movements.quantity), 0) as total_stock'))
            ->groupBy('products.id', 'products.critical_stock')
            ->havingRaw('COALESCE(SUM(stock_movements.quantity), 0) <= products.critical_stock')
            ->get()
            ->count();

        $summary = [
            'customer_count' => DB::table('accounts')->where('type', 'customer')->count(),
            'supplier_count' => DB::table('accounts')->where('type', 'supplier')->count(),
            'product_count' => DB::table('products')->count(),
            'blocked_count' => DB::table('accounts')->where('is_blocked', true)->count(),
            'pending_approvals' => DB::table('orders')->where('status', 'pending_approval')->count(),
            'critical_stock_count' => $criticalStockCount,
            'total_receivable_try' => round($totalReceivableTry, 2),
        ];

        return view('dashboard', compact('summary'));
    }

    public function importReport()
    {
        $latestBatch = DB::table('import_logs')->latest('id')->value('batch_id');

        $logs = DB::table('import_logs')
            ->where('batch_id', $latestBatch)
            ->orderByRaw("CASE status WHEN 'skipped' THEN 1 WHEN 'corrected' THEN 2 ELSE 3 END")
            ->orderBy('sheet_name')
            ->orderBy('row_number')
            ->get();

        $counts = [
            'imported' => $logs->where('status', 'imported')->count(),
            'corrected' => $logs->where('status', 'corrected')->count(),
            'skipped' => $logs->where('status', 'skipped')->count(),
        ];

        return view('reports.import', compact('logs', 'counts', 'latestBatch'));
    }

    public function storeDemoRequest(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'company' => 'required|string|max:150',
            'phone' => 'required|string|max:40',
            'email' => 'required|email|max:150',
            'plan' => 'nullable|string|max:120',
            'scale' => 'nullable|string|max:60',
        ]);

        $id = DB::table('demo_requests')->insertGetId([
            'name' => $data['name'],
            'company' => $data['company'],
            'phone' => $data['phone'],
            'email' => $data['email'],
            'plan' => $data['plan'] ?? null,
            'scale' => $data['scale'] ?? null,
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AuditLogService::record('created', 'DemoRequest', $id, null, [
            'company' => $data['company'],
            'plan' => $data['plan'] ?? null,
        ]);

        return response()->json(['status' => 'ok', 'id' => $id], 201);
    }
}
