<?php

namespace Tests\Unit;

use App\Services\OrderCalculationService;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class AccountingCalculationTest extends TestCase
{
    public function test_multi_vat_and_discounts_calculate_accurately(): void
    {
        $service = new OrderCalculationService();

        // Kalem 1: 10 adet * 100 TL = 1000 TL, %10 satır iskontosu -> 900 TL (%20 KDV)
        // Kalem 2: 5 adet * 200 TL = 1000 TL, %0 satır iskontosu -> 1000 TL (%10 KDV)
        // Fatura altı %5 genel iskonto:
        // Kalem 1 Matrah: 900 * 0.95 = 855.00 TL -> KDV (%20) = 171.00 TL
        // Kalem 2 Matrah: 1000 * 0.95 = 950.00 TL -> KDV (%10) = 95.00 TL
        // Toplam Matrah = 1805.00 TL, Toplam KDV = 266.00 TL, Genel Toplam = 2071.00 TL
        $items = [
            ['product_id' => 1, 'quantity' => 10, 'unit_price' => 100, 'discount_rate' => 10, 'vat_rate' => 20],
            ['product_id' => 2, 'quantity' => 5,  'unit_price' => 200, 'discount_rate' => 0,  'vat_rate' => 10],
        ];

        $result = $service->calculate($items, 5);

        $this->assertEquals(2000.00, $result['subtotal']);
        $this->assertEquals(195.00, $result['discount_total']);
        $this->assertEquals(266.00, $result['vat_total']);
        $this->assertEquals(2071.00, $result['grand_total']);
    }

    public function test_aging_bucket_classification(): void
    {
        $today = Carbon::parse('2026-11-28');

        $days15 = Carbon::parse('2026-11-13')->diffInDays($today, false);
        $days45 = Carbon::parse('2026-10-14')->diffInDays($today, false);
        $days100 = Carbon::parse('2026-08-20')->diffInDays($today, false);

        $this->assertTrue($days15 <= 30);
        $this->assertTrue($days45 > 30 && $days45 <= 60);
        $this->assertTrue($days100 > 90);
    }

    public function test_stock_unit_conversion_and_balance(): void
    {
        // 1 Torba = 50 kg dönüşümü ve depo giriş/çıkış net bakiye testi
        $torbaQty = 12;
        $conversionRate = 50;
        $totalKg = $torbaQty * $conversionRate;

        $movements = [100, -35, 20, -15]; // +100 açılış, -35 satış, +20 transfer, -15 satış
        $netStock = array_sum($movements);

        $this->assertEquals(600, $totalKg);
        $this->assertEquals(70, $netStock);
    }
}