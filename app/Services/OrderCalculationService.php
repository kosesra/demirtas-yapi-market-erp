<?php

namespace App\Services;

class OrderCalculationService
{
    /**
     * Satır iskontosu, genel iskonto ve çoklu KDV oranlarını kuruş hassasiyetiyle hesaplar.
     */
    public function calculate(array $items, float $generalDiscountRate = 0): array
    {
        $subtotal = 0.0;
        $totalAfterLineDiscount = 0.0;
        $vatTotal = 0.0;
        $calculatedLines = [];

        foreach ($items as $item) {
            $qty = (float) $item['quantity'];
            $price = (float) $item['unit_price'];
            $lineDiscRate = (float) ($item['discount_rate'] ?? 0);
            $vatRate = (int) ($item['vat_rate'] ?? 20);

            $lineGross = round($qty * $price, 2);
            $lineAfterDisc = round($lineGross * (1 - ($lineDiscRate / 100)), 2);

            // Fatura altı genel iskonto her satırın matrahına oransal dağıtılır ki farklı KDV oranları doğru hesaplansın!
            $lineTaxableBase = round($lineAfterDisc * (1 - ($generalDiscountRate / 100)), 2);
            $lineVat = round($lineTaxableBase * ($vatRate / 100), 2);

            $subtotal += $lineGross;
            $totalAfterLineDiscount += $lineAfterDisc;
            $vatTotal += $lineVat;

            $calculatedLines[] = [
                'product_id' => $item['product_id'] ?? null,
                'quantity' => $qty,
                'unit_price' => $price,
                'discount_rate' => $lineDiscRate,
                'vat_rate' => $vatRate,
                'line_gross' => $lineGross,
                'taxable_base' => $lineTaxableBase,
                'vat_amount' => $lineVat,
                'line_total' => round($lineTaxableBase + $lineVat, 2),
            ];
        }

        $taxableTotal = round($totalAfterLineDiscount * (1 - ($generalDiscountRate / 100)), 2);
        $discountTotal = round($subtotal - $taxableTotal, 2);
        $grandTotal = round($taxableTotal + $vatTotal, 2);

        return [
            'lines' => $calculatedLines,
            'subtotal' => round($subtotal, 2),
            'discount_total' => $discountTotal,
            'taxable_total' => $taxableTotal,
            'vat_total' => round($vatTotal, 2),
            'grand_total' => $grandTotal,
        ];
    }
}