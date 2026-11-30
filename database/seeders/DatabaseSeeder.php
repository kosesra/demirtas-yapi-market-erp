<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Dört ana rolü oluştur
        $roles = [
            ['name' => 'patron',   'display_name' => 'Patron'],
            ['name' => 'muhasebe', 'display_name' => 'Muhasebe'],
            ['name' => 'depo',     'display_name' => 'Depo Sorumlusu'],
            ['name' => 'satisci',  'display_name' => 'Saha Satışçısı'],
        ];

        foreach ($roles as $roleData) {
            Role::firstOrCreate(['name' => $roleData['name']], $roleData);
        }

        // 2. Test kullanıcılarını oluştur
        $users = [
            ['name' => 'Ahmet Demirtaş (Patron)', 'email' => 'patron@demirtas.test',   'role' => 'patron'],
            ['name' => 'Ayşe Yılmaz (Muhasebe)',  'email' => 'muhasebe@demirtas.test', 'role' => 'muhasebe'],
            ['name' => 'Mehmet Kaya (Depo)',      'email' => 'depo@demirtas.test',     'role' => 'depo'],
            ['name' => 'Caner Öztürk (Satışçı)',  'email' => 'satisci@demirtas.test',  'role' => 'satisci'],
        ];

        foreach ($users as $userData) {
            $role = Role::where('name', $userData['role'])->first();
            User::firstOrCreate(
                ['email' => $userData['email']],
                [
                    'role_id'   => $role->id,
                    'name'      => $userData['name'],
                    'password'  => Hash::make('12345678'),
                    'is_active' => true,
                ]
            );
        }

        // 3. Gerçek Excel dosyasını göreceli yol ile içe aktar
        $relativeExcelPath = 'database/seeders/data/demirtas_eski_kayitlar.xlsx';
        if (file_exists(base_path($relativeExcelPath)) && DB::table('accounts')->count() === 0) {
            Artisan::call('app:import-legacy-data', [
                'file' => $relativeExcelPath,
            ]);
        }

        // 4. Açılış bakiyesi olup account_transactions kaydı olmayan carilere devir hareketi oluştur (Yaşlandırma Raporu için)
        $accountsWithBalance = DB::table('accounts')
            ->where('opening_balance', '!=', 0)
            ->get();

        $dayOffsets = [15, 42, 74, 105, 22, 55, 85, 120];
        $now = now();

        foreach ($accountsWithBalance as $index => $acc) {
            $hasTx = DB::table('account_transactions')->where('account_id', $acc->id)->exists();
            if ($hasTx) {
                continue;
            }

            $amount = abs((float) $acc->opening_balance);
            $daysAgo = $dayOffsets[$index % count($dayOffsets)];
            $baseDate = $acc->last_transaction_date
                ? \Carbon\Carbon::parse($acc->last_transaction_date)
                : now()->subDays($daysAgo);

            DB::table('account_transactions')->insert([
                'account_id'       => $acc->id,
                'type'             => 'opening',
                'document_no'      => 'DVR-' . str_pad((string) $acc->id, 4, '0', STR_PAD_LEFT),
                'debit'            => (float) $acc->opening_balance > 0 ? $amount : 0,
                'credit'           => (float) $acc->opening_balance < 0 ? $amount : 0,
                'currency'         => $acc->currency ?? 'TRY',
                'exchange_rate'    => ($acc->currency ?? 'TRY') === 'EUR' ? 37.5000 : 1.0000,
                'transaction_date' => $baseDate->toDateString(),
                'due_date'         => $baseDate->toDateString(),
                'description'      => 'Eski sistem devir bakiyesi',
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
        }
    }
}