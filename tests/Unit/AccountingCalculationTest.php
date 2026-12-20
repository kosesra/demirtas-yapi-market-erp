<?php

namespace Tests\Unit;

use App\Services\AgingReportService;
use App\Services\OrderCalculationService;
use App\Services\UnitConversionService;
use Carbon\Carbon;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class AccountingCalculationTest extends TestCase
{
    public function test_multi_vat_and_discounts_calculate_accurately_with_penny_reconciliation(): void
    {
        $service = new OrderCalculationService();

        // Kalem 1: 10 adet * 100 TL = 1000 TL, %10 satır iskontosu -> 900 TL (%20 KDV)
        // Kalem 2: 5 adet * 200 TL = 1000 TL, %0 satır iskontosu -> 1000 TL (%10 KDV)
        // Kalem 3: 3 adet * 33.33 TL = 99.99 TL, %0 satır iskontosu -> 99.99 TL (%1 KDV)
        // Fatura altı %5 genel iskonto:
        $items = [
            ['product_id' => 1, 'quantity' => 10, 'unit_price' => 100.00, 'discount_rate' => 10, 'vat_rate' => 20],
            ['product_id' => 2, 'quantity' => 5,  'unit_price' => 200.00, 'discount_rate' => 0,  'vat_rate' => 10],
            ['product_id' => 3, 'quantity' => 3,  'unit_price' => 33.33,  'discount_rate' => 0,  'vat_rate' => 1],
        ];

        $result = $service->calculate($items, 5);

        $this->assertEquals(2099.99, $result['subtotal']);
        $this->assertEquals(
            $result['taxable_total'],
            round($result['subtotal'] - $result['discount_total'], 2),
            'Ara toplam - İskonto = Matrah mutabakatı kuruşuna kadar tutmalıdır.'
        );
        $this->assertEquals(
            $result['grand_total'],
            round($result['taxable_total'] + $result['vat_total'], 2),
            'Matrah + KDV = Genel Toplam mutabakatı kuruşuna kadar tutmalıdır.'
        );
        $this->assertCount(3, $result['vat_breakdown']);
        $this->assertEquals(
            $result['vat_total'],
            round(array_sum(array_column($result['vat_breakdown'], 'vat_amount')), 2)
        );
    }

    public function test_aging_service_fifo_buckets_and_not_due_separation(): void
    {
        $service = new AgingReportService();
        $today = Carbon::parse('2026-12-20');

        // Eski 1000 TL borç (100 gün gecikmiş), 600 TL (45 gün gecikmiş), 500 TL (15 gün gecikmiş), 400 TL (vadesi 10 gün sonra)
        // Tahsilat: 1200 TL -> FIFO ile önce 1000 TL (100g) kapanır, sonra 45g borçtan 200 TL kapanır (400 TL kalır)
        $txs = [
            (object) ['id' => 1, 'debit' => 1000.00, 'credit' => 0.00, 'transaction_date' => '2026-09-01', 'due_date' => '2026-09-11'], // 100 gün
            (object) ['id' => 2, 'debit' => 600.00,  'credit' => 0.00, 'transaction_date' => '2026-10-20', 'due_date' => '2026-11-05'], // 45 gün
            (object) ['id' => 3, 'debit' => 500.00,  'credit' => 0.00, 'transaction_date' => '2026-11-25', 'due_date' => '2026-12-05'], // 15 gün
            (object) ['id' => 4, 'debit' => 400.00,  'credit' => 0.00, 'transaction_date' => '2026-12-10', 'due_date' => '2026-12-30'], // -10 gün (vadesi gelmemiş)
            (object) ['id' => 5, 'debit' => 0.00,    'credit' => 1200.00, 'transaction_date' => '2026-12-01', 'due_date' => '2026-12-01'],
        ];

        $res = $service->calculateForTransactions($txs, $today);

        $this->assertEquals(1300.00, $res['total']);
        $this->assertEquals(400.00, $res['buckets']['not_due']);
        $this->assertEquals(500.00, $res['buckets']['0_30']);
        $this->assertEquals(400.00, $res['buckets']['31_60']);
        $this->assertEquals(0.00, $res['buckets']['61_90']);
        $this->assertEquals(0.00, $res['buckets']['90_plus']);
        $this->assertEquals(900.00, $res['overdue_total']);
    }

    public function test_unit_conversion_for_cement_bags_and_rebar_tons(): void
    {
        $units = new UnitConversionService();

        // 1. Çimento: Ana birim Torba, 1 Torba = 50 Kg (base_to_sub)
        $cementConv = $units->parseConversion('trb', '1 torba = 50 kg', 'Çimento CEM I 50 kg');
        $this->assertEquals('Kg', $cementConv['sub_unit']);
        $this->assertEquals(50.0, $cementConv['conversion_rate']);
        $this->assertEquals('base_to_sub', $cementConv['conversion_direction']);

        $cement = (object) array_merge(['name' => 'Çimento', 'unit' => 'Torba'], $cementConv);
        $this->assertEquals(10.0, $units->toBaseQuantity(500, 'Kg', $cement));
        $this->assertEquals(600.0, $units->toSecondaryQuantity(12, $cement));
        $this->assertEquals('1 Torba = 50 Kg', $units->formatRelation($cement));
        $this->assertEquals('12 Torba (600 Kg)', $units->formatDualQuantity(12, $cement));

        // 2. İnşaat Demiri: Ana birim Kg, 1 Ton = 1000 Kg (sub_to_base)
        $rebarConv = $units->parseConversion('kilo', '1 ton = 1000 kg', 'İnşaat Demiri Ø8');
        $this->assertEquals('Ton', $rebarConv['sub_unit']);
        $this->assertEquals(1000.0, $rebarConv['conversion_rate']);
        $this->assertEquals('sub_to_base', $rebarConv['conversion_direction']);

        $rebar = (object) array_merge(['name' => 'İnşaat Demiri', 'unit' => 'Kg'], $rebarConv);
        $this->assertEquals(2000.0, $units->toBaseQuantity(2, 'Ton', $rebar));
        $this->assertEquals(27.04, $units->toSecondaryQuantity(27040, $rebar));
        $this->assertEquals('1 Ton = 1.000 Kg', $units->formatRelation($rebar));
        $this->assertEquals('27.040 Kg (27,04 Ton)', $units->formatDualQuantity(27040, $rebar));

        // 3. UBL-TR birim kodları
        $this->assertEquals('KGM', $units->ublUnitCode('Kg'));
        $this->assertEquals('TNE', $units->ublUnitCode('Ton'));
        $this->assertEquals('BG', $units->ublUnitCode('Torba'));
        $this->assertEquals('C62', $units->ublUnitCode('Adet'));

        // 4. Geçersiz birim reddedilmeli
        $this->expectException(InvalidArgumentException::class);
        $units->toBaseQuantity(5, 'Litre', $cement);
    }
}
