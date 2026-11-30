<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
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

        $patronId = User::where('email', 'patron@demirtas.test')->value('id');
        $now = now();

        // 3. Depolar (warehouses)
        DB::table('warehouses')->updateOrInsert(
            ['code' => 'MERKEZ'],
            ['name' => 'Merkez Yapı Market Deposu', 'created_at' => $now, 'updated_at' => $now]
        );
        DB::table('warehouses')->updateOrInsert(
            ['code' => 'OSB'],
            ['name' => 'OSB Ağır Malzeme & Şantiye Sahası', 'created_at' => $now, 'updated_at' => $now]
        );

        $merkezId = DB::table('warehouses')->where('code', 'MERKEZ')->value('id');
        $osbId    = DB::table('warehouses')->where('code', 'OSB')->value('id');

        // 4. Ürünler ve Stok Hareketleri (products & stock_movements)
        $products = [
            [
                'code' => 'STK-1001', 'name' => 'Portland Gri Çimento (50 Kg)', 'category' => 'Kaba İnşaat',
                'unit' => 'Torba', 'sub_unit' => 'kg', 'conversion_rate' => 50.0000,
                'purchase_price' => 145.00, 'sale_price' => 185.00, 'vat_rate' => 20, 'critical_stock' => 100,
                'barcode' => '869000100101', 'supplier_name' => 'İç Anadolu Çimento Sanayi',
                'merkez_qty' => 420, 'osb_qty' => 180,
            ],
            [
                'code' => 'STK-1002', 'name' => 'Nervürlü İnşaat Demiri (12mm)', 'category' => 'Demir & Çelik',
                'unit' => 'Ton', 'sub_unit' => 'kg', 'conversion_rate' => 1000.0000,
                'purchase_price' => 23500.00, 'sale_price' => 28900.00, 'vat_rate' => 20, 'critical_stock' => 5,
                'barcode' => '869000100102', 'supplier_name' => 'Karabük Demir Çelik',
                'merkez_qty' => 3.5, 'osb_qty' => 14.0,
            ],
            [
                'code' => 'STK-1003', 'name' => 'Silikonlu Dış Cephe Boyası (15 Lt)', 'category' => 'Boya & İzolasyon',
                'unit' => 'Kova', 'sub_unit' => 'lt', 'conversion_rate' => 15.0000,
                'purchase_price' => 1420.00, 'sale_price' => 1890.00, 'vat_rate' => 20, 'critical_stock' => 25,
                'barcode' => '869000100103', 'supplier_name' => 'Anadolu Boya Kimya',
                'merkez_qty' => 16, 'osb_qty' => 6,
            ],
            [
                'code' => 'STK-1004', 'name' => 'PPRC Temiz Su Borusu (20mm - 4m)', 'category' => 'Tesisat',
                'unit' => 'Boy', 'sub_unit' => 'm', 'conversion_rate' => 4.0000,
                'purchase_price' => 48.00, 'sale_price' => 68.00, 'vat_rate' => 20, 'critical_stock' => 150,
                'barcode' => '869000100104', 'supplier_name' => 'Ege Plastik Tesisat',
                'merkez_qty' => 310, 'osb_qty' => 95,
            ],
        ];

        foreach ($products as $p) {
            DB::table('products')->updateOrInsert(
                ['code' => $p['code']],
                [
                    'name'            => $p['name'],
                    'category'        => $p['category'],
                    'unit'            => $p['unit'],
                    'sub_unit'        => $p['sub_unit'],
                    'conversion_rate' => $p['conversion_rate'],
                    'purchase_price'  => $p['purchase_price'],
                    'sale_price'      => $p['sale_price'],
                    'vat_rate'        => $p['vat_rate'],
                    'critical_stock'  => $p['critical_stock'],
                    'barcode'         => $p['barcode'],
                    'supplier_name'   => $p['supplier_name'],
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]
            );

            $productId = DB::table('products')->where('code', $p['code'])->value('id');

            if (!DB::table('stock_movements')->where('product_id', $productId)->exists()) {
                DB::table('stock_movements')->insert([
                    [
                        'product_id'     => $productId,
                        'warehouse_id'   => $merkezId,
                        'type'           => 'opening',
                        'quantity'       => $p['merkez_qty'],
                        'reference_type' => 'Import',
                        'description'    => 'Devir stok girişi (Merkez Depo)',
                        'created_by'     => $patronId,
                        'movement_date'  => now()->subDays(10),
                        'created_at'     => $now,
                        'updated_at'     => $now,
                    ],
                    [
                        'product_id'     => $productId,
                        'warehouse_id'   => $osbId,
                        'type'           => 'opening',
                        'quantity'       => $p['osb_qty'],
                        'reference_type' => 'Import',
                        'description'    => 'Devir stok girişi (OSB Depo)',
                        'created_by'     => $patronId,
                        'movement_date'  => now()->subDays(10),
                        'created_at'     => $now,
                        'updated_at'     => $now,
                    ],
                ]);
            }
        }

        // 5. Cari Hesaplar ve Yaşlandırma Hareketleri (accounts & account_transactions)
        $accounts = [
            [
                'code' => '120.01.001', 'name' => 'Anadolu Yapı Müteahhitlik A.Ş.', 'type' => 'customer',
                'tax_number' => '1234567890', 'tax_office' => 'Site Vergi Dairesi', 'phone' => '0532 111 22 33',
                'email' => 'muhasebe@anadoluyapi.com', 'city' => 'Sivas', 'district' => 'Merkez',
                'risk_limit' => 250000.00, 'opening_balance' => 148500.00, 'salesperson_name' => 'Caner Öztürk',
                'is_blocked' => false, 'overdue_days' => 45,
            ],
            [
                'code' => '120.01.002', 'name' => 'Kızılırmak İnşaat & Hafriyat Ltd.', 'type' => 'customer',
                'tax_number' => '9876543210', 'tax_office' => 'Kale Vergi Dairesi', 'phone' => '0533 444 55 66',
                'email' => 'finans@kizilirmakinsaat.com', 'city' => 'Sivas', 'district' => 'Merkez',
                'risk_limit' => 120000.00, 'opening_balance' => 116400.00, 'salesperson_name' => 'Caner Öztürk',
                'is_blocked' => false, 'overdue_days' => 75,
            ],
            [
                'code' => '120.01.003', 'name' => 'Yıldız Konut Yapı Kooperatifi', 'type' => 'customer',
                'tax_number' => '4445556667', 'tax_office' => 'Site Vergi Dairesi', 'phone' => '0535 777 88 99',
                'email' => 'info@yildizkoop.org', 'city' => 'Sivas', 'district' => 'Şarkışla',
                'risk_limit' => 80000.00, 'opening_balance' => 84500.00, 'salesperson_name' => 'Caner Öztürk',
                'is_blocked' => true, 'overdue_days' => 105,
            ],
            [
                'code' => '320.01.001', 'name' => 'İç Anadolu Çimento ve Demir Sanayi', 'type' => 'supplier',
                'tax_number' => '5556667778', 'tax_office' => 'Merkez Vergi Dairesi', 'phone' => '0346 222 33 44',
                'email' => 'satis@icanadolucimento.com', 'city' => 'Kayseri', 'district' => 'Melikgazi',
                'risk_limit' => 500000.00, 'opening_balance' => -92000.00, 'salesperson_name' => null,
                'is_blocked' => false, 'overdue_days' => 15,
            ],
        ];

        foreach ($accounts as $acc) {
            $txDate = now()->subDays($acc['overdue_days'] + 15)->toDateString();
            $dueDate = now()->subDays($acc['overdue_days'])->toDateString();

            DB::table('accounts')->updateOrInsert(
                ['code' => $acc['code']],
                [
                    'name'                  => $acc['name'],
                    'type'                  => $acc['type'],
                    'tax_number'            => $acc['tax_number'],
                    'tax_office'            => $acc['tax_office'],
                    'phone'                 => $acc['phone'],
                    'email'                 => $acc['email'],
                    'city'                  => $acc['city'],
                    'district'              => $acc['district'],
                    'risk_limit'            => $acc['risk_limit'],
                    'is_unlimited_risk'     => false,
                    'currency'              => 'TRY',
                    'opening_balance'       => $acc['opening_balance'],
                    'salesperson_name'      => $acc['salesperson_name'],
                    'is_blocked'            => $acc['is_blocked'],
                    'last_transaction_date' => $txDate,
                    'created_at'            => $now,
                    'updated_at'            => $now,
                ]
            );

            $accountId = DB::table('accounts')->where('code', $acc['code'])->value('id');

            if (!DB::table('account_transactions')->where('account_id', $accountId)->exists()) {
                $amount = abs($acc['opening_balance']);
                DB::table('account_transactions')->insert([
                    'account_id'       => $accountId,
                    'type'             => 'invoice',
                    'document_no'      => 'GIB20260000' . $accountId,
                    'debit'            => $acc['opening_balance'] >= 0 ? $amount : 0,
                    'credit'           => $acc['opening_balance'] < 0 ? $amount : 0,
                    'currency'         => 'TRY',
                    'exchange_rate'    => 1.0000,
                    'transaction_date' => $txDate,
                    'due_date'         => $dueDate,
                    'description'      => 'Dönem başı malzeme sevkiyat faturası',
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);
            }
        }

        // 6. Eski Sistem Excel Aktarım Raporu (import_logs)
        if (!DB::table('import_logs')->where('batch_id', 'BATCH-2026-DEMO-01')->exists()) {
            DB::table('import_logs')->insert([
                [
                    'batch_id'          => 'BATCH-2026-DEMO-01',
                    'sheet_name'        => 'Cariler',
                    'row_number'        => 2,
                    'record_identifier' => 'Anadolu Yapı Müteahhitlik A.Ş.',
                    'status'            => 'imported',
                    'reason'            => 'Kayıt eksiksiz doğrulandı ve cari kart oluşturuldu.',
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ],
                [
                    'batch_id'          => 'BATCH-2026-DEMO-01',
                    'sheet_name'        => 'Cariler',
                    'row_number'        => 14,
                    'record_identifier' => 'Kızılırmak İnşaat & Hafriyat Ltd.',
                    'status'            => 'corrected',
                    'reason'            => 'Mükerrer cari kodu tespit edildi; otomatik olarak 120.01.002 kodu üretildi.',
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ],
                [
                    'batch_id'          => 'BATCH-2026-DEMO-01',
                    'sheet_name'        => 'Ürünler',
                    'row_number'        => 8,
                    'record_identifier' => 'Portland Gri Çimento (50 Kg)',
                    'status'            => 'corrected',
                    'reason'            => 'Eski sistemdeki %18 KDV oranı güncel mevzuata göre %20 olarak düzeltildi.',
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ],
                [
                    'batch_id'          => 'BATCH-2026-DEMO-01',
                    'sheet_name'        => 'Ürünler',
                    'row_number'        => 23,
                    'record_identifier' => 'Tanımsız Hurda Kalemi',
                    'status'            => 'skipped',
                    'reason'            => 'Birim bilgisi boş ve alış/satış fiyatı sıfır olduğu için satır atlandı.',
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ],
            ]);
        }
    }
}