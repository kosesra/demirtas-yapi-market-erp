<?php

namespace App\Http\Controllers;

use App\Services\AgingReportService;
use App\Services\TcmbCurrencyService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PatronAiController extends Controller
{
    public function index(AgingReportService $agingService, TcmbCurrencyService $tcmb)
    {
        $today = Carbon::today()->toDateString();
        $monthStart = Carbon::now()->startOfMonth()->toDateString();
        $next30Days = Carbon::today()->addDays(30)->toDateString();
        $eurInfo = $tcmb->getEuroRate();

        // 1. Günlük ve Aylık Satış / Tahsilat Özeti
        $metrics = [
            'daily_sales' => (float) DB::table('invoices')->whereDate('invoice_date', $today)->sum('grand_total'),
            'monthly_sales' => (float) DB::table('invoices')->where('invoice_date', '>=', $monthStart)->sum('grand_total'),
            'daily_collections' => (float) DB::table('collections')->whereDate('collection_date', $today)->sum('amount'),
            'monthly_collections' => (float) DB::table('collections')->where('collection_date', '>=', $monthStart)->sum('amount'),
        ];

        // 2. Vadesi Geçmiş Alacaklar Özeti (Gerçek FIFO yaşlandırma servisinden)
        $agingData = $agingService->buildCustomerAgingReport(null, (float) $eurInfo['rate']);
        $overdueSummary = [
            'overdue_total' => $agingData['totals_try']['overdue_total'],
            'over_90_total' => $agingData['totals_try']['90_plus'],
            'total_receivable' => $agingData['totals_try']['total'],
            'top_overdue' => array_slice(array_filter($agingData['rows'], fn ($r) => $r['overdue_total'] > 0), 0, 5),
        ];

        // 3. Gerçekleşen Ürün Bazında Kârlılık (Kesilmiş faturalardan + satır & genel iskonto düşülerek!)
        $invoicedLines = DB::table('invoices')
            ->join('waybill_items', 'invoices.waybill_id', '=', 'waybill_items.waybill_id')
            ->join('order_items', 'waybill_items.order_item_id', '=', 'order_items.id')
            ->join('products', 'waybill_items.product_id', '=', 'products.id')
            ->select(
                'products.id',
                'products.code',
                'products.name',
                'products.unit',
                'products.purchase_price',
                'products.sale_price',
                'waybill_items.quantity',
                'order_items.unit_price',
                'order_items.discount_rate',
                'invoices.general_discount_rate'
            )
            ->get();

        $profitByProduct = [];
        foreach ($invoicedLines as $line) {
            $qty = (float) $line->quantity;
            $netUnitPrice = (float) $line->unit_price
                * (1 - ((float) $line->discount_rate / 100))
                * (1 - ((float) ($line->general_discount_rate ?? 0) / 100));
            $netRevenue = round($qty * $netUnitPrice, 2);
            $cost = round($qty * (float) $line->purchase_price, 2);
            $profit = round($netRevenue - $cost, 2);

            if (!isset($profitByProduct[$line->id])) {
                $profitByProduct[$line->id] = (object) [
                    'code' => $line->code,
                    'name' => $line->name,
                    'unit' => $line->unit,
                    'unit_profit' => round((float) $line->sale_price - (float) $line->purchase_price, 2),
                    'sold_qty' => 0.0,
                    'net_revenue' => 0.0,
                    'realized_profit' => 0.0,
                ];
            }
            $profitByProduct[$line->id]->sold_qty = round($profitByProduct[$line->id]->sold_qty + $qty, 3);
            $profitByProduct[$line->id]->net_revenue = round($profitByProduct[$line->id]->net_revenue + $netRevenue, 2);
            $profitByProduct[$line->id]->realized_profit = round($profitByProduct[$line->id]->realized_profit + $profit, 2);
        }

        if (empty($profitByProduct)) {
            // Henüz fatura kesilmediyse katalog bazlı birim kâr liderlerini göster
            $topProfitProducts = DB::table('products')
                ->select(
                    'code',
                    'name',
                    'unit',
                    DB::raw('(sale_price - purchase_price) as unit_profit'),
                    DB::raw('0 as sold_qty'),
                    DB::raw('0 as net_revenue'),
                    DB::raw('0 as realized_profit')
                )
                ->orderByDesc('unit_profit')
                ->limit(8)
                ->get();
        } else {
            usort($profitByProduct, fn ($a, $b) => $b->realized_profit <=> $a->realized_profit);
            $topProfitProducts = collect(array_slice($profitByProduct, 0, 8));
        }

        // 4. Önümüzdeki 30 Günlük Nakit Akışı Tahmini (Sadece GERÇEKTEN AÇIK faturalar + portföy çekleri)
        $upcomingInvoices = $agingService->getOpenUpcomingInvoices(Carbon::today(), 30);

        $upcomingChecks = DB::table('collections')
            ->join('accounts', 'collections.account_id', '=', 'accounts.id')
            ->where('collections.method', 'check')
            ->whereBetween('collections.check_due_date', [$today, $next30Days])
            ->select('collections.*', 'accounts.name as account_name')
            ->orderBy('collections.check_due_date')
            ->get();

        $expectedFromInvoices = round((float) $upcomingInvoices->sum('open_amount'), 2);
        $expectedFromChecks = round((float) $upcomingChecks->sum('amount'), 2);

        $cashFlowForecast = [
            'expected_from_invoices' => $expectedFromInvoices,
            'expected_from_checks' => $expectedFromChecks,
            'total_expected_30d' => round($expectedFromInvoices + $expectedFromChecks, 2),
        ];

        $hasGeminiKey = !empty(config('services.gemini.api_key'));

        return view('patron.index', compact(
            'metrics',
            'overdueSummary',
            'topProfitProducts',
            'upcomingInvoices',
            'upcomingChecks',
            'cashFlowForecast',
            'eurInfo',
            'hasGeminiKey'
        ));
    }

    /**
     * Modül 09: Doğal Dille Yapay Zekâ Asistanı (Kesinlikle SALT OKUNUR - Read-Only)
     * GEMINI_API_KEY tanımlıysa canlı Gemini LLM + salt-okunur ERP verisiyle yanıtlar;
     * anahtar yoksa gelişmiş salt-okunur kural tabanlı analiz motoruyla yanıtlar.
     */
    public function askAi(Request $request, AgingReportService $agingService, TcmbCurrencyService $tcmb)
    {
        $request->validate(['question' => 'required|string|max:500']);
        $question = trim($request->input('question'));
        $q = mb_strtolower($question);

        // 1. Kesin Salt-Okunur Güvenlik Kalkanı: Yazma/silme/DDL girişimlerini blokla
        if (preg_match('/\b(sil|silin|güncelle|değiştir|ekle|iptal et|drop|delete|update|insert|truncate|alter|create table|grant)\b/u', $q)) {
            return response()->json([
                'answer' => 'Güvenlik politikası gereği yapay zekâ asistanı yalnızca salt okunur (read-only) yetkiye sahiptir. Veritabanında ekleme, silme veya güncelleme yapamam.',
                'mode' => 'BLOCKED_WRITE_ATTEMPT',
            ]);
        }

        $snapshot = $this->buildReadOnlyContext($q, $agingService, $tcmb);

        // 2. Gemini API Anahtarı varsa canlı LLM ile doğal dil yanıtı üret
        $apiKey = trim((string) config('services.gemini.api_key'));
        if ($apiKey !== '') {
            $primaryModel = trim((string) config('services.gemini.model', 'gemini-3.5-flash-lite')) ?: 'gemini-3.5-flash-lite';
            $candidateModels = array_values(array_unique([$primaryModel, 'gemini-3.5-flash-lite', 'gemini-flash-latest', 'gemini-3.1-flash-lite']));

            $systemPrompt = "Sen Demirtaş Yapı Market'in Vetra ERP sistemindeki salt-okunur (read-only) Patron İş Zekâsı Asistanısın. "
                . "Sana aşağıda veritabanından anlık çekilen GERÇEK ve GÜNCEL veriler JSON olarak veriliyor. "
                . "Sadece bu verilere dayanarak kısa, net, Türkçe ve rakamsal (₺ formatlı, birimli) yanıt ver. "
                . "Asla veri uydurma; veri 0 ise 0 olarak belirt. Asla yazma/silme işlemi yaptığını iddia etme.";

            $promptText = $systemPrompt . "\n\nCANLI ERP VERİSİ:\n" . json_encode($snapshot, JSON_UNESCAPED_UNICODE) . "\n\nPATRON SORUSU: " . $question;

            foreach ($candidateModels as $model) {
                try {
                    $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";
                    $genConfig = [
                        'temperature' => 0.2,
                        'maxOutputTokens' => 1500,
                    ];
                    if (str_contains($model, '2.5')) {
                        $genConfig['thinkingConfig'] = ['thinkingBudget' => 0];
                    }

                    $response = Http::timeout(20)
                        ->withHeaders(['x-goog-api-key' => $apiKey])
                        ->post($endpoint, [
                            'contents' => [[
                                'role' => 'user',
                                'parts' => [['text' => $promptText]],
                            ]],
                            'generationConfig' => $genConfig,
                        ]);

                    if ($response->successful()) {
                        $parts = data_get($response->json(), 'candidates.0.content.parts', []);
                        $text = collect($parts)->pluck('text')->filter()->implode("\n");
                        if (trim($text) !== '') {
                            return response()->json([
                                'answer' => trim($text),
                                'mode' => 'GEMINI_READ_ONLY',
                                'model' => $model,
                            ]);
                        }
                    } else {
                        Log::warning('Patron AI Gemini call failed', [
                            'model' => $model,
                            'status' => $response->status(),
                            'error' => data_get($response->json(), 'error.message'),
                        ]);
                    }
                } catch (\Throwable $e) {
                    Log::warning('Patron AI Gemini exception', [
                        'model' => $model,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        // 3. API anahtarı yoksa veya erişilemediyse zengin yerel canlı veritabanı analiz motoru
        return response()->json($this->answerLocally($q, $snapshot));
    }

    private function buildReadOnlyContext(string $q, AgingReportService $agingService, TcmbCurrencyService $tcmb): array
    {
        $today = Carbon::today();
        $eurInfo = $tcmb->getEuroRate();
        $aging = $agingService->buildCustomerAgingReport($today, (float) $eurInfo['rate']);

        $topDebtors = array_map(fn ($r) => [
            'code' => $r['account']->code,
            'name' => $r['account']->name,
            'balance' => $r['total'],
            'currency' => $r['currency'],
            'overdue' => $r['overdue_total'],
            'over_90' => $r['buckets']['90_plus'],
        ], array_slice($aging['rows'], 0, 5));

        // Bu hafta vs Geçen hafta kategori / ürün karşılaştırması (örn: çimento, demir, boya)
        $thisWeekStart = $today->copy()->startOfWeek()->toDateString();
        $lastWeekStart = $today->copy()->subWeek()->startOfWeek()->toDateString();
        $lastWeekEnd = $today->copy()->subWeek()->endOfWeek()->toDateString();

        $searchKeyword = null;
        foreach (['çimento', 'cimento', 'demir', 'boya', 'alçı', 'alci', 'seramik', 'boru', 'kablo', 'kum'] as $kw) {
            if (str_contains($q, $kw)) {
                $searchKeyword = $kw === 'cimento' ? 'çimento' : ($kw === 'alci' ? 'alçı' : $kw);
                break;
            }
        }

        $weeklyCompare = null;
        if ($searchKeyword !== null || str_contains($q, 'hafta')) {
            $kwFilter = $searchKeyword ? '%' . $searchKeyword . '%' : '%';
            $thisWeekQty = (float) DB::table('order_items')
                ->join('orders', 'order_items.order_id', '=', 'orders.id')
                ->join('products', 'order_items.product_id', '=', 'products.id')
                ->where('orders.status', '!=', 'rejected')
                ->whereDate('orders.created_at', '>=', $thisWeekStart)
                ->where(fn ($w) => $w->where('products.name', 'like', $kwFilter)->orWhere('products.category', 'like', $kwFilter))
                ->sum('order_items.quantity');

            $lastWeekQty = (float) DB::table('order_items')
                ->join('orders', 'order_items.order_id', '=', 'orders.id')
                ->join('products', 'order_items.product_id', '=', 'products.id')
                ->where('orders.status', '!=', 'rejected')
                ->whereBetween(DB::raw('DATE(orders.created_at)'), [$lastWeekStart, $lastWeekEnd])
                ->where(fn ($w) => $w->where('products.name', 'like', $kwFilter)->orWhere('products.category', 'like', $kwFilter))
                ->sum('order_items.quantity');

            $weeklyCompare = [
                'keyword' => $searchKeyword ?? 'tüm ürünler',
                'this_week_qty' => round($thisWeekQty, 2),
                'last_week_qty' => round($lastWeekQty, 2),
                'diff_qty' => round($thisWeekQty - $lastWeekQty, 2),
            ];
        }

        $criticalStocks = DB::table('products')
            ->leftJoin('stock_movements', 'products.id', '=', 'stock_movements.product_id')
            ->where('products.critical_stock', '>', 0)
            ->select('products.code', 'products.name', 'products.unit', 'products.critical_stock', DB::raw('COALESCE(SUM(stock_movements.quantity), 0) as total_stock'))
            ->groupBy('products.id', 'products.code', 'products.name', 'products.unit', 'products.critical_stock')
            ->havingRaw('COALESCE(SUM(stock_movements.quantity), 0) <= products.critical_stock')
            ->limit(10)
            ->get()
            ->toArray();

        $blockedAccounts = DB::table('accounts')
            ->where('is_blocked', true)
            ->select('code', 'name', 'notes')
            ->get()
            ->toArray();

        $eurSuppliers = DB::table('accounts')
            ->leftJoin('account_transactions', 'accounts.id', '=', 'account_transactions.account_id')
            ->where('accounts.currency', 'EUR')
            ->select('accounts.code', 'accounts.name', DB::raw('COALESCE(SUM(account_transactions.debit - account_transactions.credit), 0) as balance_eur'))
            ->groupBy('accounts.id', 'accounts.code', 'accounts.name')
            ->get()
            ->toArray();

        $openUpcoming = $agingService->getOpenUpcomingInvoices($today, 30);
        $upcomingChecksTotal = (float) DB::table('collections')
            ->where('method', 'check')
            ->whereBetween('check_due_date', [$today->toDateString(), $today->copy()->addDays(30)->toDateString()])
            ->sum('amount');

        return [
            'as_of' => $today->toDateString(),
            'tcmb_eur' => $eurInfo,
            'today_sales_try' => round((float) DB::table('invoices')->whereDate('invoice_date', $today->toDateString())->sum('grand_total'), 2),
            'month_sales_try' => round((float) DB::table('invoices')->where('invoice_date', '>=', $today->copy()->startOfMonth()->toDateString())->sum('grand_total'), 2),
            'total_sales_try' => round((float) DB::table('invoices')->sum('grand_total'), 2),
            'invoice_count' => DB::table('invoices')->count(),
            'today_collections_try' => round((float) DB::table('collections')->whereDate('collection_date', $today->toDateString())->sum('amount'), 2),
            'total_collections_try' => round((float) DB::table('collections')->sum('amount'), 2),
            'pending_approval_orders' => DB::table('orders')->where('status', 'pending_approval')->count(),
            'aging_totals_try' => $aging['totals_try'],
            'top_5_debtors' => $topDebtors,
            'critical_stocks' => $criticalStocks,
            'blocked_accounts' => $blockedAccounts,
            'eur_accounts' => $eurSuppliers,
            'cashflow_30d' => [
                'open_invoices_try' => round((float) $openUpcoming->sum('open_amount'), 2),
                'upcoming_checks_try' => round($upcomingChecksTotal, 2),
                'total_expected_try' => round((float) $openUpcoming->sum('open_amount') + $upcomingChecksTotal, 2),
            ],
            'weekly_product_compare' => $weeklyCompare,
        ];
    }

    private function answerLocally(string $q, array $s): array
    {
        $fmt = fn (float $v) => number_format($v, 2, ',', '.');

        if ($s['weekly_product_compare'] !== null) {
            $w = $s['weekly_product_compare'];
            $pct = $w['last_week_qty'] > 0
                ? ' (%' . number_format((($w['this_week_qty'] - $w['last_week_qty']) / $w['last_week_qty']) * 100, 1, ',', '.') . ' değişim)'
                : '';
            return [
                'answer' => "'{$w['keyword']}' satış karşılaştırması:\n• Bu hafta sipariş miktarı: {$w['this_week_qty']}\n• Geçen hafta sipariş miktarı: {$w['last_week_qty']}\n• Fark: " . ($w['diff_qty'] >= 0 ? '+' : '') . $w['diff_qty'] . $pct,
                'mode' => 'LOCAL_READ_ONLY',
            ];
        }

        if (str_contains($q, 'borçlu') || str_contains($q, 'borcu') || str_contains($q, 'alacak') || str_contains($q, 'vade')) {
            $lines = collect($s['top_5_debtors'])->map(fn ($d, $i) => ($i + 1) . ". {$d['name']}: ₺" . $fmt($d['balance']) . ($d['over_90'] > 0 ? " (90+ gün: ₺{$fmt($d['over_90'])})" : ''))->implode("\n");
            $answer = "En yüksek borcu olan ilk 5 müşteri:\n" . ($lines ?: 'Açık borcu olan müşteri bulunamadı.')
                . "\n\nToplam Vadesi Geçmiş Alacak: ₺" . $fmt($s['aging_totals_try']['overdue_total'])
                . " | 90+ Gün Geciken: ₺" . $fmt($s['aging_totals_try']['90_plus']);
            return ['answer' => $answer, 'mode' => 'LOCAL_READ_ONLY'];
        }

        if (str_contains($q, 'kritik') || str_contains($q, 'azalan') || str_contains($q, 'stok')) {
            $lines = collect($s['critical_stocks'])->map(fn ($p) => "• [{$p->code}] {$p->name} — Mevcut: " . (float) $p->total_stock . " {$p->unit} (Kritik: " . (float) $p->critical_stock . " {$p->unit})")->implode("\n");
            return [
                'answer' => "Kritik stok seviyesinin altındaki ürünler (İlk 10):\n" . ($lines ?: 'Kritik stok altında ürün bulunmuyor.'),
                'mode' => 'LOCAL_READ_ONLY',
            ];
        }

        if (str_contains($q, 'euro') || str_contains($q, 'eur') || str_contains($q, 'döviz') || str_contains($q, 'kur')) {
            $rate = (float) $s['tcmb_eur']['rate'];
            $lines = collect($s['eur_accounts'])->map(function ($a) use ($rate, $fmt) {
                $bal = (float) $a->balance_eur;
                return "• {$a->name}: " . $fmt(abs($bal)) . ' EUR (' . ($bal < 0 ? 'Alacaklı' : 'Borçlu') . ') ≈ ₺' . $fmt(abs($bal) * $rate);
            })->implode("\n");
            return [
                'answer' => "TCMB Güncel EUR Kuru: ₺" . number_format($rate, 4, ',', '.') . " ({$s['tcmb_eur']['date']} - {$s['tcmb_eur']['source']})\n\nEuro Cariler:\n" . ($lines ?: 'EUR cari bulunamadı.'),
                'mode' => 'LOCAL_READ_ONLY',
            ];
        }

        if (str_contains($q, 'nakit') || str_contains($q, 'çek') || str_contains($q, 'tahsilat') || str_contains($q, 'kasa')) {
            return [
                'answer' => "Tahsilat ve 30 Günlük Nakit Akışı Özeti:\n"
                    . "• Bugünkü tahsilat: ₺" . $fmt($s['today_collections_try']) . "\n"
                    . "• Toplam gerçekleşen tahsilat: ₺" . $fmt($s['total_collections_try']) . "\n"
                    . "• Önümüzdeki 30 günde açık faturalardan beklenen: ₺" . $fmt($s['cashflow_30d']['open_invoices_try']) . "\n"
                    . "• Önümüzdeki 30 günde vadesi dolacak çekler: ₺" . $fmt($s['cashflow_30d']['upcoming_checks_try']) . "\n"
                    . "• 30 Günlük Toplam Beklenen Nakit Girişi: ₺" . $fmt($s['cashflow_30d']['total_expected_try']),
                'mode' => 'LOCAL_READ_ONLY',
            ];
        }

        if (str_contains($q, 'satış') || str_contains($q, 'ciro') || str_contains($q, 'fatura')) {
            return [
                'answer' => "Satış & Ciro Özeti:\n"
                    . "• Bugünkü fatura cirosu: ₺" . $fmt($s['today_sales_try']) . "\n"
                    . "• Bu ayki fatura cirosu: ₺" . $fmt($s['month_sales_try']) . "\n"
                    . "• Genel toplam ({$s['invoice_count']} fatura): ₺" . $fmt($s['total_sales_try']) . "\n"
                    . "• Patron onayı bekleyen sipariş sayısı: {$s['pending_approval_orders']}",
                'mode' => 'LOCAL_READ_ONLY',
            ];
        }

        if (str_contains($q, 'bloke') || str_contains($q, 'konkordato') || str_contains($q, 'onay')) {
            $lines = collect($s['blocked_accounts'])->map(fn ($b) => "• [{$b->code}] {$b->name} ({$b->notes})")->implode("\n");
            return [
                'answer' => "Bloke Edilmiş Cariler (" . count($s['blocked_accounts']) . " adet):\n" . ($lines ?: 'Bloke cari yok.')
                    . "\n\nPatron onayı bekleyen risk limiti aşımlı sipariş: {$s['pending_approval_orders']} adet.",
                'mode' => 'LOCAL_READ_ONLY',
            ];
        }

        return [
            'answer' => "Salt-okunur canlı veritabanı üzerinden şu soruları anında yanıtlayabilirim:\n"
                . "• \"Bu ay en çok borcu olan 5 müşteri kim?\"\n"
                . "• \"Geçen haftaya göre çimento satışı ne durumda?\"\n"
                . "• \"Kritik stoktaki ürünler hangileri?\"\n"
                . "• \"Önümüzdeki 30 gün nakit akışı ve çek durumu nedir?\"\n"
                . "• \"Euro tedarikçi bakiyeleri ve TCMB kuru nedir?\"\n"
                . "• \"Bloke edilmiş / konkordato cariler hangileri?\"",
            'mode' => 'HELP_FALLBACK',
        ];
    }
}
