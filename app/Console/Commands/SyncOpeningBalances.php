<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncOpeningBalances extends Command
{
    protected $signature = 'app:sync-opening-balances';
    protected $description = 'Carilerin açılış bakiyelerini cari hareketler tablosuna işler';

    public function handle(): int
    {
        $accounts = DB::table('accounts')->where('opening_balance', '!=', 0)->get();

        foreach ($accounts as $acc) {
            $debit = $acc->opening_balance > 0 ? $acc->opening_balance : 0;
            $credit = $acc->opening_balance < 0 ? abs($acc->opening_balance) : 0;
            $txDate = $acc->last_transaction_date ?? '2025-12-31';

            DB::table('account_transactions')->updateOrInsert(
                [
                    'account_id' => $acc->id,
                    'type' => 'opening',
                    'document_no' => 'DEVIR-2025',
                ],
                [
                    'debit' => $debit,
                    'credit' => $credit,
                    'currency' => $acc->currency,
                    'exchange_rate' => $acc->currency === 'EUR' ? 38.5000 : 1.0000,
                    'transaction_date' => $txDate,
                    'due_date' => $txDate, // Açılış bakiyesi vadesi
                    'description' => '31.12.2025 Eski Sistem Devir Bakiyesi',
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        $this->info('Açılış bakiyeleri cari hareketler tablosuna senkronize edildi.');
        return self::SUCCESS;
    }
}
