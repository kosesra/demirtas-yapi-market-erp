<?php

namespace App\Http\Controllers;

use App\Services\AgingReportService;
use App\Services\AuditLogService;
use App\Services\TcmbCurrencyService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    public function index(Request $request, TcmbCurrencyService $tcmb)
    {
        $balanceSub = DB::table('account_transactions')
            ->selectRaw('COALESCE(SUM(debit - credit), 0)')
            ->whereColumn('account_id', 'accounts.id');

        $query = DB::table('accounts')
            ->select('accounts.*')
            ->selectSub($balanceSub, 'current_balance');

        if ($request->filled('search')) {
            $s = '%' . $request->input('search') . '%';
            $query->where(fn ($q) => $q->where('accounts.name', 'like', $s)->orWhere('accounts.code', 'like', $s));
        }

        if ($request->filled('type')) {
            $query->where('accounts.type', $request->input('type'));
        }

        if ($request->filled('currency')) {
            $query->where('accounts.currency', $request->input('currency'));
        }

        $accounts = $query->orderBy('accounts.code')->paginate(25)->withQueryString();
        $eurInfo = $tcmb->getEuroRate();

        return view('accounts.index', compact('accounts', 'eurInfo'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:50|unique:accounts,code',
            'name' => 'required|string|max:255',
            'type' => 'required|in:customer,supplier',
            'tax_number' => 'nullable|string|max:20',
            'tax_office' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'city' => 'nullable|string|max:100',
            'district' => 'nullable|string|max:100',
            'currency' => 'required|in:TRY,EUR',
            'risk_limit' => 'nullable|numeric|min:0',
            'is_unlimited_risk' => 'nullable|boolean',
            'notes' => 'nullable|string|max:500',
        ]);

        $id = DB::table('accounts')->insertGetId([
            'code' => trim($data['code']),
            'name' => trim($data['name']),
            'type' => $data['type'],
            'tax_number' => $data['tax_number'] ?? null,
            'tax_office' => $data['tax_office'] ?? null,
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'city' => $data['city'] ?? null,
            'district' => $data['district'] ?? null,
            'currency' => $data['currency'],
            'risk_limit' => !empty($data['is_unlimited_risk']) ? null : ($data['risk_limit'] ?? null),
            'is_unlimited_risk' => (bool) ($data['is_unlimited_risk'] ?? false),
            'opening_balance' => 0,
            'is_blocked' => false,
            'notes' => $data['notes'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AuditLogService::record('created', 'Account', $id, null, [
            'code' => $data['code'],
            'name' => $data['name'],
            'type' => $data['type'],
            'currency' => $data['currency'],
            'risk_limit' => $data['risk_limit'] ?? null,
        ]);

        return back()->with('success', "Cari kart ({$data['code']} - {$data['name']}) oluşturuldu.");
    }

    public function update(Request $request, int $id)
    {
        $account = DB::table('accounts')->where('id', $id)->firstOrFail();

        $data = $request->validate([
            'risk_limit' => 'nullable|numeric|min:0',
            'is_unlimited_risk' => 'nullable|boolean',
            'is_blocked' => 'nullable|boolean',
            'notes' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:30',
        ]);

        $newValues = [
            'risk_limit' => !empty($data['is_unlimited_risk']) ? null : ($data['risk_limit'] ?? null),
            'is_unlimited_risk' => (bool) ($data['is_unlimited_risk'] ?? false),
            'is_blocked' => (bool) ($data['is_blocked'] ?? false),
            'notes' => $data['notes'] ?? null,
            'phone' => $data['phone'] ?? $account->phone,
            'updated_at' => now(),
        ];

        DB::table('accounts')->where('id', $id)->update($newValues);

        AuditLogService::record('updated', 'Account', $id, [
            'risk_limit' => $account->risk_limit,
            'is_unlimited_risk' => (bool) $account->is_unlimited_risk,
            'is_blocked' => (bool) $account->is_blocked,
            'notes' => $account->notes,
        ], $newValues);

        return back()->with('success', "Cari hesap ({$account->code}) güncellendi.");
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
        $fxSummary = $this->computeFxSummary($account, $transactions, (float) $eurInfo['rate']);

        return view('accounts.show', compact('account', 'transactions', 'eurInfo', 'fxSummary'));
    }

    public function storePayment(Request $request, int $id, TcmbCurrencyService $tcmb)
    {
        $account = DB::table('accounts')->where('id', $id)->firstOrFail();

        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'transaction_date' => 'required|date',
            'description' => 'nullable|string|max:255',
        ]);

        $eurInfo = $tcmb->getEuroRate();
        $rate = $account->currency === 'EUR' ? (float) $eurInfo['rate'] : 1.0000;
        $docNo = 'ODM-' . now()->format('Y') . '-' . str_pad((string) (((int) DB::table('account_transactions')->max('id')) + 1), 4, '0', STR_PAD_LEFT);

        // Tedarikçiye ödeme: tedarikçinin alacağını (negatif bakiyeyi) azaltır -> debit pozitif
        $txId = DB::table('account_transactions')->insertGetId([
            'account_id' => $account->id,
            'type' => 'payment',
            'document_no' => $docNo,
            'debit' => $data['amount'],
            'credit' => 0,
            'currency' => $account->currency,
            'exchange_rate' => $rate,
            'transaction_date' => $data['transaction_date'],
            'due_date' => $data['transaction_date'],
            'description' => trim('Tedarikçi Ödemesi ' . ($account->currency === 'EUR' ? "(TCMB: {$rate} ₺) " : '') . ($data['description'] ?? '')),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AuditLogService::record('created', 'SupplierPayment', $txId, null, [
            'account_code' => $account->code,
            'amount' => $data['amount'],
            'currency' => $account->currency,
            'exchange_rate' => $rate,
        ]);

        $msg = "Ödeme ({$docNo}) kaydedildi.";
        return $request->wantsJson() ? response()->json(['status' => 'ok', 'document_no' => $docNo, 'message' => $msg]) : back()->with('success', $msg);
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
        $fxSummary = $this->computeFxSummary($account, $transactions, (float) $eurInfo['rate']);
        $pdf = Pdf::loadView('accounts.pdf', compact('account', 'transactions', 'eurInfo', 'fxSummary'));

        return $pdf->download("Ekstre_{$account->code}.pdf");
    }

    public function agingReport(AgingReportService $agingService, TcmbCurrencyService $tcmb)
    {
        $eurInfo = $tcmb->getEuroRate();
        $data = $agingService->buildCustomerAgingReport(null, (float) $eurInfo['rate']);

        return view('accounts.aging', [
            'report' => $data['rows'],
            'totals' => $data['totals_try'],
            'eurInfo' => $eurInfo,
        ]);
    }

    private function computeFxSummary(object $account, $transactions, float $liveEurRate): ?array
    {
        if (($account->currency ?? 'TRY') !== 'EUR') {
            return null;
        }

        $netEur = round((float) $transactions->sum(fn ($t) => (float) $t->debit - (float) $t->credit), 2);
        $historicalTry = round((float) $transactions->sum(fn ($t) => ((float) $t->debit - (float) $t->credit) * (float) ($t->exchange_rate ?: $liveEurRate)), 2);
        $currentTry = round($netEur * $liveEurRate, 2);
        $fxDiff = round($currentTry - $historicalTry, 2);

        return [
            'net_eur' => $netEur,
            'live_rate' => $liveEurRate,
            'historical_try' => $historicalTry,
            'current_try' => $currentTry,
            'fx_diff' => $fxDiff,
        ];
    }
}
