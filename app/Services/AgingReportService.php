<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AgingReportService
{
    /**
     * Bir müşterinin hareket listesine göre FIFO alacak yaşlandırması hesaplar.
     *
     * Ödemeler (credit) en eski borçlardan başlayarak kapanır; dolayısıyla kalan açık bakiye
     * en yeni borç kalemlerinden oluşur.
     *
     * Dilimler:
     * - not_due : Vadesi henüz gelmemiş ($days < 0)
     * - 0_30    : 0 - 30 gün
     * - 31_60   : 31 - 60 gün
     * - 61_90   : 61 - 90 gün
     * - 90_plus : 90+ gün
     */
    public function calculateForTransactions(Collection|array $transactions, ?Carbon $asOf = null): array
    {
        $today = ($asOf ?? Carbon::today())->copy()->startOfDay();
        $txs = collect($transactions);

        $totalBalance = round((float) $txs->sum(fn ($t) => (float) $t->debit - (float) $t->credit), 2);

        $buckets = [
            'not_due' => 0.0,
            '0_30' => 0.0,
            '31_60' => 0.0,
            '61_90' => 0.0,
            '90_plus' => 0.0,
        ];

        if ($totalBalance <= 0) {
            return [
                'total' => 0.0,
                'overdue_total' => 0.0,
                'buckets' => $buckets,
            ];
        }

        $remaining = $totalBalance;

        // FIFO: En eski borçlar tahsilatlarla kapandığı için açık kalan kısım en yeni borçlardan geriye dağılır
        $debits = $txs
            ->filter(fn ($t) => (float) $t->debit > 0)
            ->sortByDesc(fn ($t) => ($t->due_date ?? $t->transaction_date) . '-' . str_pad((string) ($t->id ?? 0), 10, '0', STR_PAD_LEFT));

        foreach ($debits as $tx) {
            if ($remaining <= 0.0001) {
                break;
            }

            $alloc = round(min($remaining, (float) $tx->debit), 2);
            $dueDate = Carbon::parse($tx->due_date ?? $tx->transaction_date)->startOfDay();
            $days = (int) $dueDate->diffInDays($today, false);

            if ($days < 0) {
                $buckets['not_due'] = round($buckets['not_due'] + $alloc, 2);
            } elseif ($days <= 30) {
                $buckets['0_30'] = round($buckets['0_30'] + $alloc, 2);
            } elseif ($days <= 60) {
                $buckets['31_60'] = round($buckets['31_60'] + $alloc, 2);
            } elseif ($days <= 90) {
                $buckets['61_90'] = round($buckets['61_90'] + $alloc, 2);
            } else {
                $buckets['90_plus'] = round($buckets['90_plus'] + $alloc, 2);
            }

            $remaining = round($remaining - $alloc, 2);
        }

        if ($remaining > 0.0001) {
            $buckets['90_plus'] = round($buckets['90_plus'] + $remaining, 2);
        }

        // Vadesi geçmiş (bugün veya öncesi; > 0 gün gecikmiş olanlar 0_30 + 31_60 + 61_90 + 90_plus)
        $overdueTotal = round($buckets['0_30'] + $buckets['31_60'] + $buckets['61_90'] + $buckets['90_plus'], 2);

        return [
            'total' => $totalBalance,
            'overdue_total' => $overdueTotal,
            'buckets' => $buckets,
        ];
    }

    /**
     * Tüm açık müşteri alacaklarının yaşlandırma raporunu üretir.
     */
    public function buildCustomerAgingReport(?Carbon $asOf = null, float $eurRate = 1.0): array
    {
        $today = ($asOf ?? Carbon::today())->copy()->startOfDay();
        $customers = DB::table('accounts')->where('type', 'customer')->orderBy('code')->get();
        $allTxs = DB::table('account_transactions')
            ->whereIn('account_id', $customers->pluck('id'))
            ->get()
            ->groupBy('account_id');

        $rows = [];
        $totalsTry = [
            'not_due' => 0.0,
            '0_30' => 0.0,
            '31_60' => 0.0,
            '61_90' => 0.0,
            '90_plus' => 0.0,
            'overdue_total' => 0.0,
            'total' => 0.0,
        ];

        foreach ($customers as $customer) {
            $txs = $allTxs->get($customer->id, collect());
            $calc = $this->calculateForTransactions($txs, $today);

            if ($calc['total'] <= 0) {
                continue;
            }

            $multiplier = ($customer->currency === 'EUR') ? $eurRate : 1.0;

            foreach (['not_due', '0_30', '31_60', '61_90', '90_plus'] as $k) {
                $totalsTry[$k] = round($totalsTry[$k] + ($calc['buckets'][$k] * $multiplier), 2);
            }
            $totalsTry['overdue_total'] = round($totalsTry['overdue_total'] + ($calc['overdue_total'] * $multiplier), 2);
            $totalsTry['total'] = round($totalsTry['total'] + ($calc['total'] * $multiplier), 2);

            $rows[] = [
                'account' => $customer,
                'currency' => $customer->currency ?? 'TRY',
                'total' => $calc['total'],
                'total_try' => round($calc['total'] * $multiplier, 2),
                'overdue_total' => $calc['overdue_total'],
                'buckets' => $calc['buckets'],
            ];
        }

        usort($rows, fn ($a, $b) => $b['total_try'] <=> $a['total_try']);

        return [
            'rows' => $rows,
            'totals_try' => $totalsTry,
        ];
    }

    /**
     * Önümüzdeki N gün içinde vadesi gelecek GERÇEKTEN AÇIK faturaları hesaplar (ödenmiş faturaları düşer).
     */
    public function getOpenUpcomingInvoices(?Carbon $asOf = null, int $daysAhead = 30): Collection
    {
        $today = ($asOf ?? Carbon::today())->copy()->startOfDay();
        $endDate = $today->copy()->addDays($daysAhead)->toDateString();
        $todayStr = $today->toDateString();

        $invoices = DB::table('invoices')
            ->join('accounts', 'invoices.account_id', '=', 'accounts.id')
            ->select('invoices.*', 'accounts.name as account_name', 'accounts.code as account_code')
            ->orderBy('invoices.invoice_date')
            ->orderBy('invoices.id')
            ->get();

        if ($invoices->isEmpty()) {
            return collect();
        }

        // Her müşteri için toplam alacak (tahsilatlar) miktarını hesapla ve FIFO ile en eski borçlardan düş
        $accountIds = $invoices->pluck('account_id')->unique();
        $balances = DB::table('account_transactions')
            ->whereIn('account_id', $accountIds)
            ->select('account_id', DB::raw('SUM(debit - credit) as net_balance'))
            ->groupBy('account_id')
            ->pluck('net_balance', 'account_id');

        $openUpcoming = collect();

        foreach ($invoices->groupBy('account_id') as $accountId => $accInvoices) {
            $remainingDebt = max(0.0, (float) ($balances[$accountId] ?? 0));
            if ($remainingDebt <= 0.0001) {
                continue;
            }

            // En yeni faturadan geriye açık kalan borcu eşleştir (FIFO)
            foreach ($accInvoices->sortByDesc('id') as $inv) {
                if ($remainingDebt <= 0.0001) {
                    break;
                }
                $openAmount = round(min($remainingDebt, (float) $inv->grand_total), 2);
                $remainingDebt = round($remainingDebt - $openAmount, 2);

                if ($inv->due_date >= $todayStr && $inv->due_date <= $endDate && $openAmount > 0) {
                    $inv->open_amount = $openAmount;
                    $openUpcoming->push($inv);
                }
            }
        }

        return $openUpcoming->sortBy('due_date')->values();
    }
}
