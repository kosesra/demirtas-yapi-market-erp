<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PatronAiController extends Controller
{
    public function index()
    {
        $today = Carbon::today()->toDateString();
        $monthStart = Carbon::now()->startOfMonth()->toDateString();
        $next30Days = Carbon::today()->addDays(30)->toDateString();

        // 1. Günlük ve Aylık Satış / Tahsilat Özeti
        $metrics = [
            'daily_sales' => (float) DB::table('invoices')->whereDate('invoice_date', $today)->sum('grand_total'),
            'monthly_sales' => (float) DB::table('invoices')->where('invoice_date', '>=', $monthStart)->sum('grand_total'),
            'daily_collections' => (float) DB::table('collections')->whereDate('collection_date', $today)->sum('amount'),
            'monthly_collections' => (float) DB::table('collections')->where('collection_date', '>=', $monthStart)->sum('amount'),
        ];

        // 2. En Çok Kâr Getiren Ürünler (Birim Kâr ve Toplam Potansiyel/Gerçekleşen Kâr)
        $topProfitProducts = DB::table('products')
            ->leftJoin('order_items', 'products.id', '=', 'order_items.product_id')
            ->select(
                'products.code',
                'products.name',
                'products.purchase_price',
                'products.sale_price',
                DB::raw('(products.sale_price - products.purchase_price) as unit_profit'),
                DB::raw('COALESCE(SUM(order_items.quantity), 0) as sold_qty'),
                DB::raw('COALESCE(SUM(order_items.quantity * (products.sale_price - products.purchase_price)), 0) as realized_profit')
            )
            ->groupBy('products.id', 'products.code', 'products.name', 'products.purchase_price', 'products.sale_price')
            ->orderByDesc('realized_profit')
            ->orderByDesc('unit_profit')
            ->limit(8)
            ->get();

        // 3. Vadesi Yaklaşan Alacaklar (Önümüzdeki 30 gün içindeki faturalar)
        $upcomingInvoices = DB::table('invoices')
            ->join('accounts', 'invoices.account_id', '=', 'accounts.id')
            ->whereBetween('invoices.due_date', [$today, $next30Days])
            ->select('invoices.*', 'accounts.name as account_name')
            ->orderBy('invoices.due_date')
            ->get();

        // 4. Vadesi Yaklaşan Çek Tahsilatları (30 Günlük Nakit Akışı Tahmini için)
        $upcomingChecks = DB::table('collections')
            ->join('accounts', 'collections.account_id', '=', 'accounts.id')
            ->where('collections.method', 'check')
            ->whereBetween('collections.check_due_date', [$today, $next30Days])
            ->select('collections.*', 'accounts.name as account_name')
            ->orderBy('collections.check_due_date')
            ->get();

        $cashFlowForecast = [
            'expected_from_invoices' => (float) $upcomingInvoices->sum('grand_total'),
            'expected_from_checks' => (float) $upcomingChecks->sum('amount'),
            'total_expected_30d' => (float) ($upcomingInvoices->sum('grand_total') + $upcomingChecks->sum('amount')),
        ];

        return view('patron.index', compact(
            'metrics',
            'topProfitProducts',
            'upcomingInvoices',
            'upcomingChecks',
            'cashFlowForecast'
        ));
    }

    /**
     * Modül 09: Doğal Dille Yapay Zekâ Asistanı (Kesinlikle SALT OKUNUR - Read-Only)
     */
    public function askAi(Request $request)
    {
        $request->validate(['question' => 'required|string|max:500']);
        $q = mb_strtolower(trim($request->question));

        // Güvenlik Kalkanı: Yazma/silme içeren manipülasyon girişimlerini reddet
        if (preg_match('/\b(sil|güncelle|değiştir|ekle|drop|delete|update|insert|truncate)\b/u', $q)) {
            return response()->json([
                'answer' => 'Güvenlik politikası gereği yapay zekâ asistanı yalnızca **salt okunur (read-only)** yetkiye sahiptir. Veritabanında ekleme, silme veya güncelleme yapamam.',
                'sql_type' => 'BLOCKED_WRITE_ATTEMPT',
            ]);
        }

        // Doğal dil niyet analizi (Intent Matching) ve canlı veritabanı sorguları
        if (str_contains($q, 'borçlu') || str_contains($q, 'alacak')) {
            $topDebtors = DB::table('accounts')
                ->join('account_transactions', 'accounts.id', '=', 'account_transactions.account_id')
                ->where('accounts.type', 'customer')
                ->select('accounts.name', DB::raw('SUM(debit - credit) as balance'))
                ->groupBy('accounts.id', 'accounts.name')
                ->having('balance', '>', 0)
                ->orderByDesc('balance')
                ->limit(5)
                ->get();

            $lines = $topDebtors->map(fn($d, $i) => ($i + 1) . ". {$d->name}: ₺" . number_format($d->balance, 2, ',', '.'))->implode("\n");
            $answer = "Bize en yüksek borcu olan ilk 5 müşteri:\n" . ($lines ?: 'Açık borcu olan müşteri bulunamadı.');
            return response()->json(['answer' => $answer, 'sql_type' => 'SELECT_TOP_DEBTORS']);
        }

        if (str_contains($q, 'kritik') || str_contains($q, 'azalan') || str_contains($q, 'stok')) {
            $criticals = DB::table('products')
                ->leftJoin('stock_movements', 'products.id', '=', 'stock_movements.product_id')
                ->select('products.code', 'products.name', 'products.critical_stock', DB::raw('COALESCE(SUM(stock_movements.quantity), 0) as total_stock'))
                ->groupBy('products.id', 'products.code', 'products.name', 'products.critical_stock')
                ->havingRaw('total_stock <= products.critical_stock AND products.critical_stock > 0')
                ->limit(10)
                ->get();

            $lines = $criticals->map(fn($p) => "• [{$p->code}] {$p->name} — Mevcut: " . (float)$p->total_stock . " (Kritik Eşik: " . (float)$p->critical_stock . ")")->implode("\n");
            $answer = "Kritik stok seviyesinin altına düşen ürünler (İlk 10):\n" . ($lines ?: 'Kritik stok altında ürün bulunmuyor.');
            return response()->json(['answer' => $answer, 'sql_type' => 'SELECT_CRITICAL_STOCK']);
        }

        if (str_contains($q, 'satış') || str_contains($q, 'ciro') || str_contains($q, 'fatura')) {
            $todaySales = DB::table('invoices')->whereDate('invoice_date', today())->sum('grand_total');
            $totalSales = DB::table('invoices')->sum('grand_total');
            $invoiceCount = DB::table('invoices')->count();

            $answer = "Bugün kesilen fatura tutarı: ₺" . number_format($todaySales, 2, ',', '.') .
                      "\nSistemdeki toplam fatura cirosu ({$invoiceCount} adet fatura): ₺" . number_format($totalSales, 2, ',', '.');
            return response()->json(['answer' => $answer, 'sql_type' => 'SELECT_SALES_SUMMARY']);
        }

        if (str_contains($q, 'tahsilat') || str_contains($q, 'çek') || str_contains($q, 'nakit')) {
            $totalColl = DB::table('collections')->sum('amount');
            $pendingChecks = DB::table('collections')->where('method', 'check')->where('check_due_date', '>=', today())->sum('amount');

            $answer = "Toplam gerçekleşen tahsilat: ₺" . number_format($totalColl, 2, ',', '.') .
                      "\nVadesi gelmemiş portföydeki çek toplamı: ₺" . number_format($pendingChecks, 2, ',', '.');
            return response()->json(['answer' => $answer, 'sql_type' => 'SELECT_COLLECTIONS']);
        }

        if (str_contains($q, 'bloke') || str_contains($q, 'konkordato')) {
            $blocked = DB::table('accounts')->where('is_blocked', true)->get();
            $lines = $blocked->map(fn($b) => "• {$b->name} ({$b->notes})")->implode("\n");
            $answer = "Satışa bloke edilmiş cariler ({$blocked->count()} adet):\n" . ($lines ?: 'Bloke cari bulunmuyor.');
            return response()->json(['answer' => $answer, 'sql_type' => 'SELECT_BLOCKED_ACCOUNTS']);
        }

        return response()->json([
            'answer' => "Şu konularda anlık veritabanı analizi yapabilirim:\n• 'En borçlu 5 müşteri kim?'\n• 'Kritik stoktaki ürünler hangileri?'\n• 'Bugünkü ve toplam satış ciromuz ne kadar?'\n• 'Tahsilat ve çek durumumuz nedir?'\n• 'Bloke edilmiş cariler hangileri?'",
            'sql_type' => 'HELP_FALLBACK',
        ]);
    }
}