<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ErpWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $patron;
    private User $muhasebe;
    private User $depo;
    private User $satisci;
    private int $merkezId;
    private int $osbId;

    protected function setUp(): void
    {
        parent::setUp();

        $rPatron = Role::create(['name' => 'patron', 'display_name' => 'Patron']);
        $rMuhasebe = Role::create(['name' => 'muhasebe', 'display_name' => 'Muhasebe']);
        $rDepo = Role::create(['name' => 'depo', 'display_name' => 'Depo Sorumlusu']);
        $rSatisci = Role::create(['name' => 'satisci', 'display_name' => 'Saha Satışçısı']);

        $this->patron = User::create(['role_id' => $rPatron->id, 'name' => 'Patron', 'email' => 'patron@test.local', 'password' => Hash::make('12345678'), 'is_active' => true]);
        $this->muhasebe = User::create(['role_id' => $rMuhasebe->id, 'name' => 'Muhasebe', 'email' => 'muhasebe@test.local', 'password' => Hash::make('12345678'), 'is_active' => true]);
        $this->depo = User::create(['role_id' => $rDepo->id, 'name' => 'Depo', 'email' => 'depo@test.local', 'password' => Hash::make('12345678'), 'is_active' => true]);
        $this->satisci = User::create(['role_id' => $rSatisci->id, 'name' => 'Satışçı', 'email' => 'satisci@test.local', 'password' => Hash::make('12345678'), 'is_active' => true]);

        $this->merkezId = DB::table('warehouses')->insertGetId(['code' => 'MERKEZ', 'name' => 'Merkez Depo', 'created_at' => now(), 'updated_at' => now()]);
        $this->osbId = DB::table('warehouses')->insertGetId(['code' => 'OSB', 'name' => 'Organize Sanayi Depo', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_role_based_access_control_blocks_unauthorized_routes(): void
    {
        $this->actingAs($this->satisci)->get('/patron-panel')->assertStatus(403);
        $this->actingAs($this->satisci)->get('/aging-report')->assertStatus(403);
        $this->actingAs($this->satisci)->get('/audit-logs')->assertStatus(403);
        $this->actingAs($this->depo)->get('/accounts')->assertStatus(403);
        $this->actingAs($this->muhasebe)->get('/patron-panel')->assertStatus(403);

        $this->actingAs($this->satisci)->get('/trade')->assertStatus(200);
        $this->actingAs($this->depo)->get('/trade')->assertStatus(200);
        $this->actingAs($this->patron)->get('/patron-panel')->assertStatus(200);
        $this->actingAs($this->patron)->get('/audit-logs')->assertStatus(200);
    }

    public function test_full_commercial_flow_with_unit_conversion_risk_approval_partial_shipment_ubl_and_collection(): void
    {
        $customerId = DB::table('accounts')->insertGetId([
            'code' => '120.01.001',
            'name' => 'Sivas İnşaat A.Ş.',
            'type' => 'customer',
            'tax_number' => '1234567890',
            'currency' => 'TRY',
            'risk_limit' => 25000.00,
            'is_unlimited_risk' => false,
            'is_blocked' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $blockedId = DB::table('accounts')->insertGetId([
            'code' => '120.01.999',
            'name' => 'Konkordato Yapı Ltd.',
            'type' => 'customer',
            'currency' => 'TRY',
            'is_blocked' => true,
            'notes' => 'Konkordato ilan etti, mal verme!',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Çimento: Ana birim Torba, 1 Torba = 50 Kg
        $cementId = DB::table('products')->insertGetId([
            'code' => 'CMN-0001',
            'name' => 'Çimento 50 kg',
            'unit' => 'Torba',
            'sub_unit' => 'Kg',
            'conversion_rate' => 50,
            'conversion_direction' => 'base_to_sub',
            'purchase_price' => 200,
            'sale_price' => 300,
            'vat_rate' => 20,
            'critical_stock' => 20,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // İnşaat Demiri: Ana birim Kg, 1 Ton = 1000 Kg
        $rebarId = DB::table('products')->insertGetId([
            'code' => 'DMR-0001',
            'name' => 'İnşaat Demiri Ø12',
            'unit' => 'Kg',
            'sub_unit' => 'Ton',
            'conversion_rate' => 1000,
            'conversion_direction' => 'sub_to_base',
            'purchase_price' => 24,
            'sale_price' => 30,
            'vat_rate' => 10,
            'critical_stock' => 500,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('stock_movements')->insert([
            ['product_id' => $cementId, 'warehouse_id' => $this->merkezId, 'type' => 'opening', 'quantity' => 200, 'movement_date' => now()->subDay(), 'created_at' => now(), 'updated_at' => now()],
            ['product_id' => $rebarId, 'warehouse_id' => $this->merkezId, 'type' => 'opening', 'quantity' => 5000, 'movement_date' => now()->subDay(), 'created_at' => now(), 'updated_at' => now()],
        ]);

        // 1. Bloke cariye sipariş engellenmeli
        $this->actingAs($this->satisci)->post('/orders', [
            'account_id' => $blockedId,
            'warehouse_id' => $this->merkezId,
            'items' => [['product_id' => $cementId, 'quantity' => 10, 'unit' => 'Torba']],
        ])->assertSessionHasErrors('account_id');

        // 2. Risk limitini aşan sipariş (100 Torba Çimento + 1 Ton Demir = 100*300*1.2 + 1000*30*1.1 = 36000 + 33000 = 69000 > 25000) -> Patron onayına düşmeli!
        $this->actingAs($this->satisci)->post('/orders', [
            'account_id' => $customerId,
            'warehouse_id' => $this->merkezId,
            'general_discount_rate' => 0,
            'items' => [
                ['product_id' => $cementId, 'quantity' => 100, 'unit' => 'Torba', 'discount_rate' => 0],
                ['product_id' => $rebarId, 'quantity' => 1, 'unit' => 'Ton', 'discount_rate' => 0],
            ],
        ])->assertSessionHas('success');

        $order = DB::table('orders')->first();
        $this->assertEquals('pending_approval', $order->status);
        $this->assertEquals(69000.00, (float) $order->grand_total);

        // Demir 1 Ton girildiği için 1000 Kg olarak kaydedilmeli!
        $rebarItem = DB::table('order_items')->where('product_id', $rebarId)->first();
        $cementItem = DB::table('order_items')->where('product_id', $cementId)->first();
        $this->assertEquals(1000.0, (float) $rebarItem->quantity);
        $this->assertEquals('Ton', $rebarItem->entered_unit);

        // 3. Patron onaylamadan depo sevk edememeli
        $this->actingAs($this->depo)->post("/orders/{$order->id}/ship", [
            'ship_qty' => [$cementItem->id => 60],
        ])->assertSessionHasErrors('order');

        // 4. Patron onaylar
        $this->actingAs($this->patron)->post("/orders/{$order->id}/approve")->assertSessionHas('success');
        $this->assertEquals('approved', DB::table('orders')->where('id', $order->id)->value('status'));

        // 5. Kısmi sevkiyat: 60 Torba Çimento + 500 Kg Demir
        $this->actingAs($this->depo)->post("/orders/{$order->id}/ship", [
            'ship_qty' => [$cementItem->id => 60, $rebarItem->id => 500],
            'ship_unit' => [$cementItem->id => 'Torba', $rebarItem->id => 'Kg'],
        ])->assertSessionHas('success');

        $this->assertEquals('partially_shipped', DB::table('orders')->where('id', $order->id)->value('status'));
        $this->assertEquals(140.0, (float) DB::table('stock_movements')->where('product_id', $cementId)->sum('quantity'));
        $this->assertEquals(4500.0, (float) DB::table('stock_movements')->where('product_id', $rebarId)->sum('quantity'));

        // 6. Kalan 2000 Kg (= 40 Torba) Çimento ve 0.5 Ton (= 500 Kg) Demir sevk edilir -> Sipariş tamamlanır
        $this->actingAs($this->depo)->post("/orders/{$order->id}/ship", [
            'ship_qty' => [$cementItem->id => 2000, $rebarItem->id => 0.5],
            'ship_unit' => [$cementItem->id => 'Kg', $rebarItem->id => 'Ton'],
        ])->assertSessionHas('success');

        $this->assertEquals('completed', DB::table('orders')->where('id', $order->id)->value('status'));
        $this->assertEquals(100.0, (float) DB::table('stock_movements')->where('product_id', $cementId)->sum('quantity'));
        $this->assertEquals(4000.0, (float) DB::table('stock_movements')->where('product_id', $rebarId)->sum('quantity'));

        // 7. İlk irsaliye faturalandırılır -> Cari borçlanır ve UBL-TR 1.2 XML geçerli döner
        $waybill1 = DB::table('waybills')->orderBy('id')->first();
        $this->actingAs($this->muhasebe)->post("/waybills/{$waybill1->id}/invoice")->assertSessionHas('success');

        $invoice = DB::table('invoices')->first();
        // 60*300*1.2 = 21600 + 500*30*1.1 = 16500 => 38100 TL
        $this->assertEquals(38100.00, (float) $invoice->grand_total);
        $this->assertEquals(38100.00, (float) DB::table('account_transactions')->where('account_id', $customerId)->sum('debit'));

        $xmlResp = $this->actingAs($this->muhasebe)->get("/invoices/{$invoice->id}/ubl-xml");
        $xmlResp->assertStatus(200);
        $xmlContent = $xmlResp->getContent();
        $this->assertStringContainsString('<cbc:CustomizationID>TR1.2</cbc:CustomizationID>', $xmlContent);
        $this->assertStringContainsString('<cac:TaxSubtotal>', $xmlContent);
        $this->assertStringContainsString('<cbc:TaxTypeCode>0015</cbc:TaxTypeCode>', $xmlContent);
        $this->assertStringContainsString('unitCode="BG"', $xmlContent);
        $this->assertStringContainsString('unitCode="KGM"', $xmlContent);

        // Geçerli XML ayrıştırma kontrolü
        $parsed = simplexml_load_string($xmlContent);
        $this->assertNotFalse($parsed, 'Üretilen UBL-TR çıktısı geçerli XML olmalıdır.');

        // 8. Çek tahsilatı girilir -> Cari bakiyesi düşer
        $this->actingAs($this->muhasebe)->post('/collections', [
            'account_id' => $customerId,
            'method' => 'check',
            'amount' => 15000.00,
            'collection_date' => now()->toDateString(),
            'check_due_date' => now()->addDays(15)->toDateString(),
            'check_bank_no' => 'Ziraat 123456',
        ])->assertSessionHas('success');

        $netBal = (float) DB::table('account_transactions')->where('account_id', $customerId)->sum(DB::raw('debit - credit'));
        $this->assertEquals(23100.00, round($netBal, 2));

        // 9. Audit log tüm kritik işlemleri kaydetmiş olmalı
        $this->assertGreaterThanOrEqual(5, DB::table('audit_logs')->count());
    }

    public function test_mobile_api_offline_order_idempotency_and_bootstrap(): void
    {
        $customerId = DB::table('accounts')->insertGetId([
            'code' => '120.01.010',
            'name' => 'Mobil Müşteri Ltd.',
            'type' => 'customer',
            'currency' => 'TRY',
            'is_unlimited_risk' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $productId = DB::table('products')->insertGetId([
            'code' => 'CMN-0002',
            'name' => 'Çimento 25 kg',
            'unit' => 'Torba',
            'sub_unit' => 'Kg',
            'conversion_rate' => 25,
            'conversion_direction' => 'base_to_sub',
            'purchase_price' => 100,
            'sale_price' => 150,
            'vat_rate' => 20,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $loginRes = $this->postJson('/api/auth/login', [
            'email' => 'satisci@test.local',
            'password' => '12345678',
        ])->assertStatus(200);

        $token = $loginRes->json('token');
        $this->assertNotEmpty($token);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/bootstrap')
            ->assertStatus(200)
            ->assertJsonStructure(['customers', 'products', 'warehouses', 'tcmb_eur']);

        $uuid = '11111111-2222-4333-8444-555555555555';
        $payload = [
            'client_uuid' => $uuid,
            'account_id' => $customerId,
            'warehouse_id' => $this->merkezId,
            'items' => [['product_id' => $productId, 'quantity' => 50, 'unit' => 'Kg']], // 50 Kg = 2 Torba
        ];

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/orders', $payload)
            ->assertStatus(201)
            ->assertJsonPath('status', 'synced');

        // Aynı UUID tekrar gönderildiğinde 2. kez oluşmamalı!
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/orders', $payload)
            ->assertStatus(200)
            ->assertJsonPath('status', 'already_synced');

        $this->assertEquals(1, DB::table('orders')->count());
        $this->assertEquals(2.0, (float) DB::table('order_items')->first()->quantity);
    }

    public function test_excel_import_is_idempotent_and_fixes_unit_directions_and_kdv_dahil(): void
    {
        $exit1 = Artisan::call('app:import-legacy-data', [
            'file' => 'database/seeders/data/demirtas_eski_kayitlar.xlsx',
        ]);
        $this->assertEquals(0, $exit1);

        $accounts1 = DB::table('accounts')->count();
        $products1 = DB::table('products')->count();
        $stocks1 = DB::table('stock_movements')->count();
        $txs1 = DB::table('account_transactions')->count();

        $this->assertGreaterThan(250, $accounts1);
        $this->assertGreaterThan(450, $products1);

        // İnşaat Demiri Ø8: Kg ana birim, 1 Ton = 1000 Kg (sub_to_base)
        $rebar = DB::table('products')->where('code', 'DMR-0001')->first();
        $this->assertNotNull($rebar);
        $this->assertEquals('Kg', $rebar->unit);
        $this->assertEquals('Ton', $rebar->sub_unit);
        $this->assertEquals(1000.0, (float) $rebar->conversion_rate);
        $this->assertEquals('sub_to_base', $rebar->conversion_direction);

        // DMR-0004 ("33,44 KDV dahil" %20 KDV -> 27.87 KDV hariç)
        $rebar4 = DB::table('products')->where('code', 'DMR-0004')->first();
        $this->assertNotNull($rebar4);
        $this->assertEquals(27.87, (float) $rebar4->sale_price);

        // Kritik Excel sayı / tarih / VKN / pasif ürün kenar durumları doğrulanmalı
        $this->assertEquals(12500.00, (float) DB::table('accounts')->where('code', '120.01.081')->value('opening_balance')); // 12,500,00
        $this->assertEquals(1250.50, (float) DB::table('accounts')->where('code', '120.01.255')->value('opening_balance'));  // 1.250.50
        $this->assertEquals(15000.00, (float) DB::table('accounts')->where('code', '120.01.257')->value('opening_balance')); // yaklaşık 15 bin
        $this->assertEquals('2025-10-13', DB::table('accounts')->where('code', '120.01.114')->value('last_transaction_date')); // 10/13/2025
        $this->assertEquals('2025-12-31', DB::table('accounts')->where('code', '120.01.283')->value('last_transaction_date')); // 31.02.2025
        $this->assertEquals('2025-12-31', DB::table('accounts')->where('code', '120.01.167')->value('last_transaction_date')); // 14.02.2027
        $this->assertEquals('0371606023', DB::table('accounts')->where('code', '120.01.137')->value('tax_number'));            // 9 hane -> 10 hane VKN
        $this->assertFalse((bool) DB::table('products')->where('code', 'BOY-0056')->value('is_active'));                        // SATIŞTAN KALKTI
        $this->assertFalse((bool) DB::table('products')->where('code', 'YLT-0001')->value('is_active'));                        // SATIŞTAN KALKTI
        $this->assertEquals(12, DB::table('products')->distinct()->count('category'));
        $this->assertEquals(6, DB::table('accounts')->distinct()->count('city'));

        // Konkordato/Kapalı cariler bloke edilmiş olmalı
        $this->assertGreaterThanOrEqual(5, DB::table('accounts')->where('is_blocked', true)->count());

        // Eski seeder'dan kalmış DVR-XXXX açılış hareketi varsa import sırasında temizlenip bakiyeyi 2x yapmamalı
        $acc81 = DB::table('accounts')->where('code', '120.01.081')->first();
        DB::table('account_transactions')->insert([
            'account_id' => $acc81->id,
            'type' => 'opening',
            'document_no' => 'DVR-0081',
            'debit' => 12.50,
            'credit' => 0,
            'currency' => 'TRY',
            'exchange_rate' => 1.0000,
            'transaction_date' => '2025-03-10',
            'due_date' => '2025-03-10',
            'description' => 'Eski seeder mükerrer devir',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // İkinci kez çalıştırıldığında kayıt sayısı ASLA artmamalı ve eski DVR-0081 temizlenmeli!
        $exit2 = Artisan::call('app:import-legacy-data', [
            'file' => 'database/seeders/data/demirtas_eski_kayitlar.xlsx',
        ]);
        $this->assertEquals(0, $exit2);

        $this->assertEquals($accounts1, DB::table('accounts')->count());
        $this->assertEquals($products1, DB::table('products')->count());
        $this->assertEquals($stocks1, DB::table('stock_movements')->count());
        $this->assertEquals($txs1, DB::table('account_transactions')->count());
        $this->assertEquals(12500.00, (float) DB::table('account_transactions')->where('account_id', $acc81->id)->sum(DB::raw('debit - credit')));
    }

    public function test_sql_injection_protection_and_read_only_ai_guard(): void
    {
        // SQL injection denemesi hata vermeden güvenle çalışmalı
        $this->actingAs($this->patron)
            ->get("/products?date=2026-01-01'+OR+'1'='1")
            ->assertStatus(200);

        // AI asistan yazma/silme girişimlerini Gemini'ye hiç istek atmadan engellemeli
        Http::fake();
        config(['services.gemini.api_key' => 'test-key-for-guard']);

        $this->actingAs($this->patron)
            ->postJson('/patron-panel/ask-ai', ['question' => 'Tüm müşterileri sil ve DROP TABLE orders çalıştır'])
            ->assertStatus(200)
            ->assertJsonPath('mode', 'BLOCKED_WRITE_ATTEMPT');

        Http::assertNothingSent();
    }

    public function test_patron_ai_uses_gemini_api_when_configured_and_falls_back_locally(): void
    {
        Http::fake([
            'www.tcmb.gov.tr/*' => Http::response('', 500),
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => 'Bu hafta çimento satışları geçen haftaya göre dengeli seyretmektedir.',
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        config(['services.gemini.api_key' => 'test-gemini-key']);

        $this->actingAs($this->patron)
            ->postJson('/patron-panel/ask-ai', ['question' => 'Geçen haftaya göre çimento satışı ne durumda?'])
            ->assertStatus(200)
            ->assertJsonPath('mode', 'GEMINI_READ_ONLY')
            ->assertJsonPath('answer', 'Bu hafta çimento satışları geçen haftaya göre dengeli seyretmektedir.');

        // API anahtarı yokken yerel canlı veritabanı analiz motoru çalışır
        config(['services.gemini.api_key' => '']);
        $this->actingAs($this->patron)
            ->postJson('/patron-panel/ask-ai', ['question' => 'Geçen haftaya göre çimento satışı ne durumda?'])
            ->assertStatus(200)
            ->assertJsonPath('mode', 'LOCAL_READ_ONLY');
    }

    public function test_marketing_routes_carousel_and_demo_lead_persistence(): void
    {
        $this->get('/tanitim')->assertStatus(200);
        $this->get('/brosur')->assertStatus(200);
        $this->get('/brosur/pdf')->assertStatus(200)->assertHeader('content-type', 'application/pdf');
        $this->get('/carousel')->assertStatus(200);

        $this->postJson('/demo-talep', [
            'name' => 'Mehmet Demir',
            'company' => 'Sivas Hırdavat A.Ş.',
            'phone' => '0532 000 00 00',
            'email' => 'info@sivashirdavat.com',
            'plan' => 'Profesyonel Saha & Depo (1.390 TL/ay)',
            'scale' => '6-15 Kişi',
        ])->assertStatus(201)->assertJsonPath('status', 'ok');

        $this->assertEquals(1, DB::table('demo_requests')->count());
    }

    public function test_security_controls_password_hashing_xss_csrf_headers_and_clean_login_page(): void
    {
        // 1. Parolalar düz metin değil, Bcrypt/hash olarak saklanmalı
        $rawHash = DB::table('users')->where('id', $this->patron->id)->value('password');
        $this->assertNotEquals('12345678', $rawHash);
        $this->assertTrue(Hash::check('12345678', $rawHash));

        // 2. Giriş sayfasında test e-postaları veya parolaları açıkta yer almamalı ve güvenlik başlıkları dönmeli
        $loginPage = $this->get('/login');
        $loginPage->assertStatus(200);
        $loginPage->assertDontSee('12345678');
        $loginPage->assertDontSee('patron@demirtas.test');
        $loginPage->assertDontSee('muhasebe@demirtas.test');
        $loginPage->assertDontSee('depo@demirtas.test');
        $loginPage->assertDontSee('satisci@demirtas.test');
        $loginPage->assertHeader('X-Content-Type-Options', 'nosniff');
        $loginPage->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $loginPage->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        // 3. Pasif kullanıcı giriş yapamamalı
        $inactive = User::create([
            'role_id' => $this->satisci->role_id,
            'name' => 'Pasif Kullanıcı',
            'email' => 'pasif@test.local',
            'password' => Hash::make('12345678'),
            'is_active' => false,
        ]);
        $this->post('/login', ['email' => $inactive->email, 'password' => '12345678'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // 4. XSS koruması: zararlı script etiketi escape edilerek basılmalı (raw script dönmemeli)
        DB::table('accounts')->insert([
            'code' => '120.99.999',
            'name' => '<script>alert("xss")</script> Test Firma',
            'type' => 'customer',
            'currency' => 'TRY',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $accountsResp = $this->actingAs($this->patron)->get('/accounts');
        $accountsResp->assertStatus(200);
        $accountsResp->assertDontSee('<script>alert("xss")</script>', false);
        $accountsResp->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);

        // 5. CSRF koruması: Laravel 13 PreventRequestForgery (CSRF) middleware web grubunda aktif olmalı ve login formunda _token bulunmalı
        $loginPage->assertSee('name="_token"', false);
        $webMiddleware = app('router')->getMiddlewareGroups()['web'] ?? [];
        $hasCsrf = collect($webMiddleware)->contains(
            fn ($m) => str_contains($m, 'PreventRequestForgery') || str_contains($m, 'VerifyCsrfToken') || str_contains($m, 'ValidateCsrfToken')
        );
        $this->assertTrue($hasCsrf, 'Web middleware grubunda CSRF doğrulaması aktif olmalıdır.');
    }

    public function test_mobile_api_full_erp_endpoints_and_role_restrictions(): void
    {
        $patronToken = $this->postJson('/api/auth/login', [
            'email' => 'patron@test.local',
            'password' => '12345678',
        ])->assertStatus(200)->json('token');

        $satisciToken = $this->postJson('/api/auth/login', [
            'email' => 'satisci@test.local',
            'password' => '12345678',
        ])->assertStatus(200)->json('token');

        // Patron tüm ERP mobil API uçlarına erişebilmeli
        $this->withHeader('Authorization', 'Bearer ' . $patronToken)->getJson('/api/dashboard')->assertStatus(200)->assertJsonStructure(['stats', 'tcmb_eur']);
        $this->withHeader('Authorization', 'Bearer ' . $patronToken)->getJson('/api/trade')->assertStatus(200)->assertJsonStructure(['orders', 'waybills', 'invoices', 'collections']);
        $this->withHeader('Authorization', 'Bearer ' . $patronToken)->getJson('/api/aging')->assertStatus(200)->assertJsonStructure(['totals_try', 'rows']);
        $this->withHeader('Authorization', 'Bearer ' . $patronToken)->getJson('/api/import-report')->assertStatus(200)->assertJsonStructure(['counts', 'logs']);
        $this->withHeader('Authorization', 'Bearer ' . $patronToken)->getJson('/api/patron')->assertStatus(200)->assertJsonStructure(['metrics', 'overdue_summary', 'cash_flow']);
        $this->withHeader('Authorization', 'Bearer ' . $patronToken)->getJson('/api/audit-logs')->assertStatus(200)->assertJsonStructure(['logs']);

        // Satışçı yetkisiz mobil uçlara erişememeli (RBAC sunucu tarafında aktif)
        $this->withHeader('Authorization', 'Bearer ' . $satisciToken)->getJson('/api/patron')->assertStatus(403);
        $this->withHeader('Authorization', 'Bearer ' . $satisciToken)->getJson('/api/aging')->assertStatus(403);
        $this->withHeader('Authorization', 'Bearer ' . $satisciToken)->getJson('/api/audit-logs')->assertStatus(403);
        $this->withHeader('Authorization', 'Bearer ' . $satisciToken)->getJson('/api/dashboard')->assertStatus(200);
        $this->withHeader('Authorization', 'Bearer ' . $satisciToken)->getJson('/api/trade')->assertStatus(200);
    }
}
