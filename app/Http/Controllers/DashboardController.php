<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // Temel Özet Veriler
        $summary = [
            'customer_count' => DB::table('accounts')->where('type', 'customer')->count(),
            'supplier_count' => DB::table('accounts')->where('type', 'supplier')->count(),
            'product_count'  => DB::table('products')->count(),
            'blocked_count'  => DB::table('accounts')->where('is_blocked', true)->count(),
            'total_receivable_try' => DB::table('accounts')
                ->where('currency', 'TRY')
                ->where('opening_balance', '>', 0)
                ->sum('opening_balance'),
        ];

        return view('dashboard', compact('summary'));
    }

    public function importReport()
    {
        $latestBatch = DB::table('import_logs')->latest('id')->value('batch_id');

        $logs = DB::table('import_logs')
            ->where('batch_id', $latestBatch)
            ->orderByRaw("FIELD(status, 'skipped', 'corrected', 'imported')")
            ->orderBy('sheet_name')
            ->orderBy('row_number')
            ->get();

        $counts = [
            'imported'  => $logs->where('status', 'imported')->count(),
            'corrected' => $logs->where('status', 'corrected')->count(),
            'skipped'   => $logs->where('status', 'skipped')->count(),
        ];

        return view('reports.import', compact('logs', 'counts', 'latestBatch'));
    }
}
