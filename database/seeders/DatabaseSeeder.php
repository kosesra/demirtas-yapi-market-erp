<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\ImportLog;
use App\Models\Product;
use App\Models\Role;
use App\Models\Stock;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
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

        $patron = User::where('email', 'patron@demirtas.test')->first();

        // 3. Depolar
        $merkezDepo = Warehouse::firstOrCreate(
            ['code' => 'DPO-01'],
            ['name' => 'Merkez Yapı Market Deposu', 'location' => 'Sivas Merkez Organize Sanayi', 'is_active' => true]
        );
        $santiyeDepo = Warehouse::firstOrCreate(
            ['code' => 'DPO-02'],
            ['name' => 'Kuzey Şantiye & Ağır Malzeme Sahası', 'location' => 'Kızılırmak Lojistik Alanı', 'is_active' => true]
        );

        // 4. Ürünler ve Stoklar (Birim çevrimli ve kritik stok seviyeli)
        $products = [
            [
                'sku' => 'YPI-001', 'name' => 'Portland Gri Çimento (50 Kg)', 'category' => 'Kaba İnşaat',
                'unit' => 'Torba', 'alt_unit' => 'Palet', 'conversion_rate' => 40,
                'purchase_price' => 145.00, 'sale_price' => 185.00, 'vat_rate' => 20, 'critical_stock' => 100,
                'merkez_qty' => 420, 'santiye_qty' => 180,
            ],
            [
                'sku' => 'YPI-002', 'name' => 'Nervürlü İnşaat Demiri (12mm)', 'category' => 'Demir & Çelik',
                'unit' => 'Kg', 'alt_unit' => 'Ton', 'conversion_rate' => 1000,
                'purchase_price' => 23.50, 'sale_price' => 28.90, 'vat_rate' => 20, 'critical_stock' => 2000,
                'merkez_qty' => 1450, 'santiye_qty' => 6500,
            ],
            [
                'sku' => 'YPI-003', 'name' => 'Silikonlu Dış Cephe Boyası (15 Lt)', 'category' => 'Boya & İzolasyon',
                'unit' => 'Kova', 'alt_unit' => 'Koli', 'conversion_rate' => 2,
                'purchase_price' => 1420.00, 'sale_price' => 1890.00, 'vat_rate' => 20, 'critical_stock' => 25,
                'merkez_qty' => 18, 'santiye_qty' => 6,
            ],
            [
                'sku' => 'YPI-004', 'name' => 'PPRC Temiz Su Borusu (20mm - 4m)', 'category' => 'Tesisat',
                'unit' => 'Boy', 'alt_unit' => 'Paket', 'conversion_rate' => 25,
                'purchase_price' => 48.00, 'sale_price' => 68.00, 'vat_rate' => 20, 'critical_stock' => 150,
                'merkez_qty' => 310, 'santiye_qty' => 90,
            ],
        ];

        foreach ($products as $p) {
            $product = Product::firstOrCreate(
                ['sku' => $p['sku']],
                [
                    'name'            => $p['name'],
                    'category'        => $p['category'],
                    'unit'            => $p['unit'],
                    'alt_unit'        => $p['alt_unit'],
                    'conversion_rate' => $p['conversion_rate'],
                    'purchase_price'  => $p['purchase_price'],
                    'sale_price'      => $p['sale_price'],
                    'vat_rate'        => $p['vat_rate'],
                    'critical_stock'  => $p['critical_stock'],
                    'is_active'       => true,
                ]
            );

            Stock::firstOrCreate(
                ['product_id' => $product->id, 'warehouse_id' => $merkezDepo->id],
                ['quantity' => $p['merkez_qty']]
            );
            Stock::firstOrCreate(
                ['product_id' => $product->id, 'warehouse_id' => $santiyeDepo->id],
                ['quantity' => $p['santiye_qty']]
            );
        }

        // 5. Cari Hesaplar ve Yaşlandırma İçin Vadesi Geçmiş Hareketler
        $accounts = [
            [
                'code' => 'CRI-101', 'name' => 'Anadolu Yapı Müteahhitlik A.Ş.', 'type' => 'customer',
                'tax_office' => 'Site Vergi Dairesi', 'tax_number' => '1234567890', 'phone' => '0532 111 22 33',
                'risk_limit' => 250000.00, 'balance' => 148500.00, 'overdue_days' => 45,
            ],
            [
                'code' => 'CRI-102', 'name' => 'Kızılırmak İnşaat & Hafriyat Ltd.', 'type' => 'customer',
                'tax_office' => 'Kale Vergi Dairesi', 'tax_number' => '9876543210', 'phone' => '0533 444 55 66',
                'risk_limit' => 120000.00, 'balance' => 116400.00, 'overdue_days' => 72,
            ],
            [
                'code' => 'CRI-201', 'name' => 'İç Anadolu Çimento ve Demir Sanayi', 'type' => 'supplier',
                'tax_office' => 'Merkez Vergi Dairesi', 'tax_number' => '5556667778', 'phone' => '0346 222 33 44',
                'risk_limit' => 500000.00, 'balance' => -84200.00, 'overdue_days' => 15,
            ],
        ];

        foreach ($accounts as $acc) {
            $account = Account::firstOrCreate(
                ['code' => $acc['code']],
                [
                    'name'       => $acc['name'],
                    'type'       => $acc['type'],
                    'tax_office' => $acc['tax_office'],
                    'tax_number' => $acc['tax_number'],
                    'phone'      => $acc['phone'],
                    'risk_limit' => $acc['risk_limit'],
                    'balance'    => $acc['balance'],
                    'is_active'  => true,
                ]
            );

            if ($account->transactions()->count() === 0) {
                $amount = abs($acc['balance']);
                AccountTransaction::create([
                    'account_id'       => $account->id,
                    'created_by'       => $patron?->id,
                    'type'             => $acc['balance'] >= 0 ? 'debit' : 'credit',
                    'amount'           => $amount,
                    'currency'         => 'TRY',
                    'exchange_rate'    => 1.0000,
                    'amount_try'       => $amount,
                    'description'      => 'Dönem başı malzeme sevkiyatı / fatura bakiyesi',
                    'transaction_date' => now()->subDays($acc['overdue_days'])->toDateString(),
                    'due_date'         => now()->subDays(max(0, $acc['overdue_days'] - 15))->toDateString(),
                ]);
            }
        }

        // 6. Eski Sistem Aktarım Raporu Kaydı (ImportLog)
        ImportLog::firstOrCreate(
            ['file_name' => 'demirtas_eski_kayitlar.xlsx'],
            [
                'user_id'       => $patron?->id,
                'total_rows'    => 48,
                'success_count' => 46,
                'error_count'   => 2,
                'status'        => 'completed',
                'error_details' => json_encode([
                    ['row' => 19, 'error' => 'Vergi numarası 10 haneden kısa olduğu için satır atlandı.'],
                    ['row' => 34, 'error' => 'Mükerrer ürün stok kodu (YPI-001) tespit edildi.'],
                ], JSON_UNESCAPED_UNICODE),
            ]
        );
    }
}