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

        // 3. Gerçek Excel dosyasını göreceli yol ile içe aktar (ImportLegacyData tekrar çalışsa da mükerrer kayıt oluşturmaz)
        $relativeExcelPath = 'database/seeders/data/demirtas_eski_kayitlar.xlsx';
        if (file_exists(base_path($relativeExcelPath)) && DB::table('accounts')->count() === 0) {
            Artisan::call('app:import-legacy-data', [
                'file' => $relativeExcelPath,
            ]);
        }
    }
}