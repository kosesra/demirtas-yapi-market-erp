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

        // 3. Önceki 4'lü deneme kayıtları varsa temizle
        if (DB::table('import_logs')->where('batch_id', 'BATCH-2026-DEMO-01')->exists()) {
            DB::table('import_logs')->where('batch_id', 'BATCH-2026-DEMO-01')->delete();
            DB::table('account_transactions')->delete();
            DB::table('accounts')->whereIn('code', ['120.01.001', '120.01.002', '120.01.003', '320.01.001'])->delete();
            DB::table('stock_movements')->delete();
            DB::table('products')->whereIn('code', ['STK-1001', 'STK-1002', 'STK-1003', 'STK-1004'])->delete();
        }

        // 4. Gerçek Excel dosyasını (demirtas_eski_kayitlar.xlsx) içe aktar
        $excelPath = database_path('seeders/data/demirtas_eski_kayitlar.xlsx');
        if (file_exists($excelPath) && DB::table('import_logs')->count() === 0) {
            Artisan::call('app:import-legacy-data', [
                'file' => $excelPath,
            ]);
        }
    }
}