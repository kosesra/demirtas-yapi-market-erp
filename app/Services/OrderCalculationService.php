<?php

namespace App\Services;

class OrderCalculationService
{
    /**
     * Satır iskontosu, fatura altı genel iskonto ve çoklu KDV oranlarını kuruş mutabakatıyla hesaplar.
     *
     * Kural:
     * 1. Satır Brüt = miktar * birim_fiyat
     * 2. Satır İskontosu düşülür => satır_net
     * 3. Fatura altı genel iskonto her satıra oransal dağıtılır => satır_matrah (farklı KDV oranları için doğru matrah!)
     * 4. KDV = satır_matrah * (kdv_orani / 100)
     * 5. Genel toplamlar satır değerlerinin birebir toplamından oluşur (kuruş kayması olmaz).
     */
    public function calculate(array $items, float $generalDiscountRate = 0.0): array
    {
        $subtotal = 0.0;
        $discountTotal = 0.0;
        $taxableTotal = 0.0;
        $vatTotal = 0.0;
        $calculatedLines = [];
        $vatBreakdown = [];

        foreach ($items as $item) {
            $qty = (float) $item['quantity'];
            $price = (float) $item['unit_price'];
            $lineDiscRate = max(0.0, min(100.0, (float) ($item['discount_rate'] ?? 0)));
            $vatRate = (int) ($item['vat_rate'] ?? 20);
            $genRate = max(0.0, min(100.0, $generalDiscountRate));

            $lineGross = round($qty * $price, 2);
            $lineDiscountAmount = round($lineGross * ($lineDiscRate / 100), 2);
            $lineAfterLineDisc = round($lineGross - $lineDiscountAmount, 2);

            $generalDiscountAmount = round($lineAfterLineDisc * ($genRate / 100), 2);
            $lineTaxableBase = round($lineAfterLineDisc - $generalDiscountAmount, 2);
            $lineTotalDiscount = round($lineDiscountAmount + $generalDiscountAmount, 2);
            $lineVat = round($lineTaxableBase * ($vatRate / 100), 2);
            $lineTotal = round($lineTaxableBase + $lineVat, 2);

            $subtotal += $lineGross;
            $discountTotal += $lineTotalDiscount;
            $taxableTotal += $lineTaxableBase;
            $vatTotal += $lineVat;

            if (!isset($vatBreakdown[$vatRate])) {
                $vatBreakdown[$vatRate] = [
                    'vat_rate' => $vatRate,
                    'taxable_amount' => 0.0,
                    'vat_amount' => 0.0,
                ];
            }
            $vatBreakdown[$vatRate]['taxable_amount'] = round($vatBreakdown[$vatRate]['taxable_amount'] + $lineTaxableBase, 2);
            $vatBreakdown[$vatRate]['vat_amount'] = round($vatBreakdown[$vatRate]['vat_amount'] + $lineVat, 2);

            $calculatedLines[] = [
                'product_id' => $item['product_id'] ?? null,
                'name' => $item['name'] ?? null,
                'code' => $item['code'] ?? null,
                'unit' => $item['unit'] ?? null,
                'entered_unit' => $item['entered_unit'] ?? ($item['unit'] ?? null),
                'entered_quantity' => isset($item['entered_quantity']) ? (float) $item['entered_quantity'] : $qty,
                'quantity' => $qty,
                'unit_price' => $price,
                'discount_rate' => $lineDiscRate,
                'line_discount_amount' => $lineDiscountAmount,
                'general_discount_amount' => $generalDiscountAmount,
                'total_discount_amount' => $lineTotalDiscount,
                'vat_rate' => $vatRate,
                'line_gross' => $lineGross,
                'taxable_base' => $lineTaxableBase,
                'vat_amount' => $lineVat,
                'line_total' => $lineTotal,
            ];
        }

        ksort($vatBreakdown);

        $subtotal = round($subtotal, 2);
        $discountTotal = round($discountTotal, 2);
        $taxableTotal = round($taxableTotal, 2);
        $vatTotal = round($vatTotal, 2);
        $grandTotal = round($taxableTotal + $vatTotal, 2);

        return [
            'lines' => $calculatedLines,
            'vat_breakdown' => array_values($vatBreakdown),
            'subtotal' => $subtotal,
            'discount_total' => $discountTotal,
            'taxable_total' => $taxableTotal,
            'vat_total' => $vatTotal,
            'grand_total' => $grandTotal,
        ];
    }
}
