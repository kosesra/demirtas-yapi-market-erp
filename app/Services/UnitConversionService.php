<?php

namespace App\Services;

use InvalidArgumentException;

class UnitConversionService
{
    /**
     * Ham birim adlarını standart Türkçe yapı market birimlerine dönüştürür.
     */
    public function normalizeUnit(?string $raw): string
    {
        $clean = mb_strtolower(trim((string) $raw));
        $clean = rtrim($clean, '.');

        return match ($clean) {
            'torba', 'trb', 'çuval', 'cuval' => 'Torba',
            'kg', 'kilo', 'kilogram', 'kgs' => 'Kg',
            'ton', 'tn' => 'Ton',
            'adet', 'adt', 'ad', 'pcs' => 'Adet',
            'kova', 'kv' => 'Kova',
            'kutu', 'kt' => 'Kutu',
            'paket', 'pk', 'pkt' => 'Paket',
            'rulo', 'rl' => 'Rulo',
            'm2', 'm²', 'metrekare', 'mt2' => 'm²',
            'm', 'mt', 'metre', 'mtr' => 'Metre',
            'lt', 'l', 'litre', 'liter' => 'Litre',
            'boy' => 'Boy',
            'makara', 'mkr' => 'Makara',
            'takım', 'takim', 'set' => 'Takım',
            '' => 'Adet',
            default => mb_convert_case($clean, MB_CASE_TITLE, 'UTF-8'),
        };
    }

    /**
     * GİB UBL-TR 1.2 (UN/ECE Rec 20) standart birim kodunu döndürür.
     */
    public function ublUnitCode(?string $unit): string
    {
        $normalized = $this->normalizeUnit($unit);

        return match ($normalized) {
            'Kg' => 'KGM',
            'Ton' => 'TNE',
            'Torba' => 'BG',
            'Kova' => 'BJ',
            'Kutu' => 'BX',
            'Paket' => 'PK',
            'Rulo' => 'RO',
            'Metre' => 'MTR',
            'm²' => 'MTK',
            'Litre' => 'LTR',
            default => 'C62', // Adet / Birim
        };
    }

    /**
     * Excel'deki "1 torba = 50 kg" veya "1 ton = 1000 kg" ifadelerini ürünün ana birimine göre çözümler.
     *
     * @return array{sub_unit: ?string, conversion_rate: float, conversion_direction: string, warning: ?string}
     */
    public function parseConversion(string $baseUnit, ?string $rawConversion, ?string $productName = null): array
    {
        $base = $this->normalizeUnit($baseUnit);
        $raw = trim((string) $rawConversion);

        // Örn: "1 torba = 50 kg", "1 ton = 1000 kg", "1 kutu = 1,44 m²", "1 boy = 4 m"
        if ($raw !== '' && preg_match('/^([0-9.,]+)\s*([^\d=]+?)\s*=\s*([0-9.,]+)\s*([^\d=]+?)$/u', $raw, $m)) {
            $leftQty = $this->parseNumber($m[1]);
            $leftUnit = $this->normalizeUnit($m[2]);
            $rightQty = $this->parseNumber($m[3]);
            $rightUnit = $this->normalizeUnit($m[4]);

            if ($leftQty > 0 && $rightQty > 0 && $leftUnit !== $rightUnit) {
                if ($leftUnit === $base) {
                    // 1 base = rate sub_unit (Örn: Ana=Torba, "1 torba = 50 kg")
                    return [
                        'sub_unit' => $rightUnit,
                        'conversion_rate' => round($rightQty / $leftQty, 4),
                        'conversion_direction' => 'base_to_sub',
                        'warning' => null,
                    ];
                }

                if ($rightUnit === $base) {
                    // 1 sub_unit = rate base (Örn: Ana=Kg, "1 ton = 1000 kg" veya "1 rulo = 25 kg")
                    return [
                        'sub_unit' => $leftUnit,
                        'conversion_rate' => round($rightQty / $leftQty, 4),
                        'conversion_direction' => 'sub_to_base',
                        'warning' => null,
                    ];
                }

                // Her iki taraf da ana birimden farklıysa (Örn: Ana=Metre ama "1 boy = 4 m" yukarıda yakalanır;
                // Ana=Adet ama "1 kutu = 200 adet" yukarıda yakalanır; buraya ancak uyuşmayanlar düşer)
                return [
                    'sub_unit' => $leftUnit,
                    'conversion_rate' => round($rightQty / $leftQty, 4),
                    'conversion_direction' => 'sub_to_base',
                    'warning' => "Birim çevrim ifadesi ('{$raw}') ana birim ('{$base}') ile birebir örtüşmedi, yaklaşık eşleştirildi.",
                ];
            }
        }

        // Ton olarak tutulan ürünlerde otomatik Kg karşılığı tanımla
        if ($base === 'Ton') {
            return [
                'sub_unit' => 'Kg',
                'conversion_rate' => 1000.0,
                'conversion_direction' => 'base_to_sub',
                'warning' => $raw !== '' ? "Standart dışı çevrim ('{$raw}') yerine 1 Ton = 1000 Kg uygulandı." : null,
            ];
        }

        // Torba ürünlerinde çevrim boş/eksikse ürün adındaki "25 kg", "50 kg", "5 kg" bilgisinden çıkar
        if ($base === 'Torba' && $productName !== null && preg_match('/(\d+(?:[.,]\d+)?)\s*kg\b/iu', $productName, $kgMatch)) {
            $kg = $this->parseNumber($kgMatch[1]);
            if ($kg > 0) {
                return [
                    'sub_unit' => 'Kg',
                    'conversion_rate' => $kg,
                    'conversion_direction' => 'base_to_sub',
                    'warning' => "Birim çevrimi eksikti; ürün adından '1 Torba = {$kg} Kg' çıkarıldı.",
                ];
            }
        }

        return [
            'sub_unit' => null,
            'conversion_rate' => 1.0,
            'conversion_direction' => 'base_to_sub',
            'warning' => $raw !== '' ? "Birim çevrim ifadesi ('{$raw}') standart formatta değildi, çarpan 1 kabul edildi." : null,
        ];
    }

    /**
     * Kullanıcının seçtiği birimdeki miktarı ürünün ana stok/fiyat birimine çevirir.
     */
    public function toBaseQuantity(float $quantity, ?string $selectedUnit, object|array $product): float
    {
        $p = (object) $product;
        $baseUnit = $p->unit;
        $subUnit = $p->sub_unit ?? null;
        $rate = (float) ($p->conversion_rate ?? 1);
        $direction = $p->conversion_direction ?? 'base_to_sub';

        if ($selectedUnit === null || $selectedUnit === '' || mb_strtolower($selectedUnit) === mb_strtolower($baseUnit)) {
            return round($quantity, 3);
        }

        if ($subUnit && mb_strtolower($selectedUnit) === mb_strtolower($subUnit) && $rate > 0) {
            if ($direction === 'sub_to_base') {
                // 1 sub_unit = rate base_unit (Örn: 2 Ton -> 2000 Kg)
                return round($quantity * $rate, 3);
            }

            // 1 base_unit = rate sub_unit (Örn: 500 Kg -> 10 Torba)
            return round($quantity / $rate, 3);
        }

        throw new InvalidArgumentException("'{$selectedUnit}' birimi '{$p->name}' ürünü için geçerli değil (İzin verilen: {$baseUnit}" . ($subUnit ? ", {$subUnit}" : '') . ').');
    }

    /**
     * Ana birimdeki miktarın ikincil birimdeki karşılığını döndürür.
     */
    public function toSecondaryQuantity(float $baseQuantity, object|array $product): ?float
    {
        $p = (object) $product;
        $subUnit = $p->sub_unit ?? null;
        $rate = (float) ($p->conversion_rate ?? 1);
        $direction = $p->conversion_direction ?? 'base_to_sub';

        if (!$subUnit || $rate <= 0) {
            return null;
        }

        if ($direction === 'sub_to_base') {
            // Ana=Kg, Alt=Ton (1 Ton = 1000 Kg) => 27040 Kg = 27.04 Ton
            return round($baseQuantity / $rate, 4);
        }

        // Ana=Torba, Alt=Kg (1 Torba = 50 Kg) => 230 Torba = 11500 Kg
        return round($baseQuantity * $rate, 3);
    }

    /**
     * Birim dönüşüm ilişkisini insan-okunur biçimde döndürür: "1 Torba = 50 Kg" veya "1 Ton = 1.000 Kg".
     */
    public function formatRelation(object|array $product): ?string
    {
        $p = (object) $product;
        $subUnit = $p->sub_unit ?? null;
        $rate = (float) ($p->conversion_rate ?? 1);
        $direction = $p->conversion_direction ?? 'base_to_sub';

        if (!$subUnit || $rate <= 0) {
            return null;
        }

        $rateStr = $this->formatNumber($rate);

        if ($direction === 'sub_to_base') {
            return "1 {$subUnit} = {$rateStr} {$p->unit}";
        }

        return "1 {$p->unit} = {$rateStr} {$subUnit}";
    }

    /**
     * Miktarı hem ana hem ikincil birimle açık biçimde biçimlendirir: "230 Torba (11.500 Kg)" veya "27.040 Kg (27,04 Ton)".
     */
    public function formatDualQuantity(float $baseQuantity, object|array $product): string
    {
        $p = (object) $product;
        $primary = $this->formatNumber($baseQuantity) . ' ' . $p->unit;
        $secondary = $this->toSecondaryQuantity($baseQuantity, $p);

        if ($secondary === null) {
            return $primary;
        }

        return $primary . ' (' . $this->formatNumber($secondary) . ' ' . $p->sub_unit . ')';
    }

    public function formatNumber(float $value): string
    {
        if (abs($value - round($value)) < 0.0001) {
            return number_format($value, 0, ',', '.');
        }

        return rtrim(rtrim(number_format($value, 3, ',', '.'), '0'), ',');
    }

    private function parseNumber(string $raw): float
    {
        $clean = preg_replace('/[^\d,.\-]/', '', $raw);
        if ($clean === '' || $clean === '-') {
            return 0.0;
        }

        if (str_contains($clean, '.') && str_contains($clean, ',')) {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        } elseif (str_contains($clean, ',')) {
            $clean = str_replace(',', '.', $clean);
        }

        return (float) $clean;
    }
}
