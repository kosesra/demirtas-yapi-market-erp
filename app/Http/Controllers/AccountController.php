<?php

namespace App\Http\Controllers;

use App\Services\TcmbCurrencyService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    public function index(Request $request, TcmbCurrencyService $tcmb)
    {
        $query = DB::table('accounts')
            ->leftJoin('account_transactions', 'accounts.id', '=', 'account_transactions.account_id')
            ->select(
                'accounts.*',
                DB::raw('COALESCE(SUM(account_transactions.debit - account_transactions.credit), 0) as current_balance')
            )
            ->groupBy('accounts.id');

        if ($request->filled('search')) {
            $s = '%' . $request->search . '%';
            $query->where(fn($q) => $q->where('accounts.name', 'like', $s)->orWhere('accounts.code', 'like', $s));
        }

        if ($request->filled('type')) {
            $query->where('accounts.type', $request->type);
        }

        $accounts = $query->orderBy('accounts.code')->paginate(25)->withQueryString();
        $eurInfo = $tcmb->getEuroRate();

        return view('accounts.index', compact('accounts', 'eurInfo'));
    }

    public function show(int $id, TcmbCurrencyService $tcmb)
    {
        $account = DB::table('accounts')->where('id', $id)->firstOrFail();
        $transactions = DB::table('account_transactions')
            ->where('account_id', $id)
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $eurInfo = $tcmb->getEuroRate();
        return view('accounts.show', compact('account', 'transactions', 'eurInfo'));
    }

    public function exportPdf(int $id, TcmbCurrencyService $tcmb)
    {
        $account = DB::table('accounts')->where('id', $id)->firstOrFail();
        $transactions = DB::table('account_transactions')
            ->where('account_id', $id)
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $eurInfo = $tcmb->getEuroRate();
        $pdf = Pdf::loadView('accounts.pdf', compact('account', 'transactions', 'eurInfo'));

        return $pdf->download("Ekstre_{$account->code}.pdf");
    }

    public function agingReport()
    {
        // Açık borcu bulunan müşterilerin 0-30, 31-60, 61-90 ve 90+ gün yaşlandırma hesabı
        $today = Carbon::today();
        $customers = DB::table('accounts')->where('type', 'customer')->get();
        $report = [];

        foreach ($customers as $c) {
            $txs = DB::table('account_transactions')->where('account_id', $c->id)->get();
            $totalBalance = $txs->sum(fn($t) => $t->debit - $t->credit);

            if ($totalBalance <= 0) continue;

            $buckets = ['0_30' => 0, '31_60' => 0, '61_90' => 0, '90_plus' => 0];
            $remaining = $totalBalance;

            // En yeni borçtan geriye doğru açık bakiyeyi dilimlere dağıt (FIFO mantığı)
            foreach ($txs->where('debit', '>', 0)->sortByDesc('due_date') as $tx) {
                if ($remaining <= 0) break;
                $alloc = min($remaining, (float) $tx->debit);
                $days = Carbon::parse($tx->due_date ?? $tx->transaction_date)->diffInDays($today, false);

                if ($days <= 30) $buckets['0_30'] += $alloc;
                elseif ($days <= 60) $buckets['31_60'] += $alloc;
                elseif ($days <= 90) $buckets['61_90'] += $alloc;
                else $buckets['90_plus'] += $alloc;

                $remaining -= $alloc;
            }

            if ($remaining > 0) $buckets['90_plus'] += $remaining;

            $report[] = [
                'account' => $c,
                'total' => $totalBalance,
                'buckets' => $buckets,
            ];
        }

        return view('accounts.aging', compact('report'));
    }
}
