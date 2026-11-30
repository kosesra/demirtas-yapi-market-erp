<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class ImportLegacyData extends Command
{
    protected $signature = 'app:import-legacy-data {file=storage/app/demirtas_eski_kayitlar.xlsx}';
    protected $description = 'Eski Excel kayıtlarını temizleyerek, raporlayarak ve mükerrer kayıt oluşturmadan aktarır';

    public function handle(): int
    {
        $filePath = base_path($this->argument('file'));

        if (!file_exists($filePath)) {
            $this->error("Dosya bulunamadı: {$filePath}");
            return self::FAILURE;
        }

        $batchId = 'IMP-' . now()->format('Ymd-His');
        $this->info("Aktarım başlatılıyor... Oturum Kodu: {$batchId}");

        // 1. Önce iki depoyu garanti altına al (Tekrar çalışsa da çoğalmaz)
        DB::table('warehouses')->updateOrInsert(['code' => 'MERKEZ'], ['name' => 'Merkez Depo', 'updated_at' => now(), 'created_at' => now()]);
        DB::table('warehouses')->updateOrInsert(['code' => 'OSB'], ['name' => 'Organize Sanayi Depo', 'updated_at' => now(), 'created_at' => now()]);

        $merkezId = DB::table('warehouses')->where('code', 'MERKEZ')->value('id');
        $osbId = DB::table('warehouses')->where('code', 'OSB')->value('id');

        $spreadsheet = IOFactory::load($filePath);

        DB::transaction(function () use ($spreadsheet, $batchId, $merkezId, $osbId) {
            $this->importAccounts($spreadsheet->getSheetByName('Cariler')->toArray(), $batchId);
            $this->importProducts($spreadsheet->getSheetByName('Ürünler')->toArray(), $batchId, $merkezId, $osbId);
        });

        // Özet Raporu Ekrana Bas
        $stats = DB::table('import_logs')
            ->where('batch_id', $batchId)
            ->selectRaw('sheet_name, status, COUNT(*) as total')
            ->groupBy('sheet_name', 'status')
            ->get();

        $this->newLine();
        $this->info("=== AKTARIM TAMAMLANDI ({$batchId}) ===");
        foreach ($stats as $row) {
            $this->line("- {$row->sheet_name} | {$row->status}: {$row->total} satır");
        }

        return self::SUCCESS;
    }

    private function importAccounts(array $rows, string $batchId): void
    {
        $usedCodes = [];

        foreach ($rows as $index => $row) {
            if ($index === 0) continue; // Başlık satırını atla
            $excelRow = $index + 1;

            $rawCode = trim((string) ($row[0] ?? ''));
            $name = trim((string) ($row[1] ?? ''));

            if ($name === '') {
                $this->logImport($batchId, 'Cariler', $excelRow, '(Boş)', 'skipped', 'Cari ünvanı boş olduğu için atlandı.');
                continue;
            }

            $reasons = [];

            // Tipi standartlaştırma
            $rawType = mb_strtolower(trim((string) ($row[2] ?? '')));
            $type = str_starts_with($rawType, 't') ? 'supplier' : 'customer';

            // Cari Kodu boşsa veya aynı dosya içinde mükerrerse otomatik kod üret
            $code = $rawCode;
            if ($code === '' || in_array($code, $usedCodes, true)) {
                $prefix = $type === 'supplier' ? '320.99.' : '120.99.';
                $code = $prefix . str_pad((string) $excelRow, 4, '0', STR_PAD_LEFT);
                $reasons[] = $rawCode === ''
                    ? "Cari kodu boştu, otomatik kod atandı ({$code})."
                    : "Mükerrer cari kodu ({$rawCode}) tespit edildi, yeni kod atandı ({$code}).";
            }
            $usedCodes[] = $code;

            // VKN / TCKN temizleme (Bilimsel gösterim veya .0 kalıntılarını temizle)
            $taxNumber = preg_replace('/\D/', '', (string) ($row[3] ?? ''));
            if ($taxNumber === '') $taxNumber = null;

            // E-posta doğrulama
            $email = trim((string) ($row[6] ?? ''));
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $reasons[] = "Geçersiz e-posta adresi ({$email}) temizlendi.";
                $email = null;
            }

            // Risk Limiti ayrıştırma ("limitsiz", "25 bin", "150.000,00")
            $rawRisk = mb_strtolower(trim((string) ($row[9] ?? '')));
            $isUnlimited = false;
            $riskLimit = null;

            if (str_contains($rawRisk, 'limitsiz')) {
                $isUnlimited = true;
                $reasons[] = 'Risk limiti "limitsiz" olarak işaretlendi.';
            } elseif ($rawRisk !== '') {
                if (str_contains($rawRisk, 'bin')) {
                    $num = (float) preg_replace('/[^0-9.,]/', '', $rawRisk);
                    $riskLimit = $num * 1000;
                    $reasons[] = "Metin ifadeli risk limiti ('{$row[9]}') sayıya ({$riskLimit}) çevrildi.";
                } else {
                    $riskLimit = $this->parseTurkishNumber($rawRisk);
                }
            }

            // Açılış Bakiyesi ve B/A yönü (Muhasebe notu: B = bize borçlu (+), A = alacaklı (-))
            $balance = $this->parseTurkishNumber((string) ($row[10] ?? '0'));
            $ba = mb_strtolower(trim((string) ($row[11] ?? '')));
            if ($balance > 0 && str_starts_with($ba, 'a')) {
                $balance = -$balance;
            } elseif ($balance > 0 && ($ba === '' || $ba === '-')) {
                $reasons[] = 'B/A yönü belirtilmemişti, varsayılan Borç (B) kabul edildi.';
            }

            // Döviz standartlaştırma
            $rawCurr = mb_strtoupper(trim((string) ($row[12] ?? '')));
            $currency = in_array($rawCurr, ['€', 'EUR', 'EURO']) ? 'EUR' : 'TRY';
            if ($rawCurr === '') {
                $reasons[] = 'Döviz birimi boştu, TRY olarak atandı.';
            }

            // Not kontrolü (Konkordato / Kapalı hesap blokajı)
            $note = trim((string) ($row[15] ?? ''));
            $isBlocked = false;
            if ($note !== '' && preg_match('/(konkordato|kapandı|kapalı|mal verme|kullanma)/iu', $note)) {
                $isBlocked = true;
                $reasons[] = "Kritik not nedeniyle cari hesap satışa bloke edildi: '{$note}'";
            }

            // IDEMPOTENT KAYIT: Ünvan + Tip eşleşmesine göre günceller veya ekler (2. çalışmada çoğalmaz!)
            DB::table('accounts')->updateOrInsert(
                ['name' => $name, 'type' => $type],
                [
                    'code' => $code,
                    'tax_number' => $taxNumber,
                    'tax_office' => trim((string) ($row[4] ?? '')) ?: null,
                    'phone' => trim((string) ($row[5] ?? '')) ?: null,
                    'email' => $email ?: null,
                    'city' => mb_convert_case(trim((string) ($row[7] ?? '')), MB_CASE_TITLE, 'UTF-8') ?: null,
                    'district' => trim((string) ($row[8] ?? '')) ?: null,
                    'risk_limit' => $riskLimit,
                    'is_unlimited_risk' => $isUnlimited,
                    'currency' => $currency,
                    'opening_balance' => $balance,
                    'salesperson_name' => trim((string) ($row[14] ?? '')) ?: null,
                    'is_blocked' => $isBlocked,
                    'notes' => $note ?: null,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            $status = count($reasons) > 0 ? 'corrected' : 'imported';
            $this->logImport($batchId, 'Cariler', $excelRow, $name, $status, implode(' | ', $reasons) ?: 'Sorunsuz aktarıldı.');
        }
    }

    private function importProducts(array $rows, string $batchId, int $merkezId, int $osbId): void
    {
        $usedCodes = [];

        foreach ($rows as $index => $row) {
            if ($index === 0) continue;
            $excelRow = $index + 1;

            $rawCode = trim((string) ($row[0] ?? ''));
            $name = trim((string) ($row[1] ?? ''));

            if ($name === '') {
                $this->logImport($batchId, 'Ürünler', $excelRow, '(Boş)', 'skipped', 'Ürün adı boş olduğu için atlandı.');
                continue;
            }

            $reasons = [];

            // Stok Kodu boşsa veya mükerrerse yeni kod üret
            $code = $rawCode;
            if ($code === '' || in_array($code, $usedCodes, true)) {
                $code = 'URN-' . str_pad((string) $excelRow, 4, '0', STR_PAD_LEFT);
                $reasons[] = $rawCode === ''
                    ? "Stok kodu boştu, otomatik kod atandı ({$code})."
                    : "Mükerrer stok kodu ({$rawCode}) tespit edildi, yeni kod atandı ({$code}).";
            }
            $usedCodes[] = $code;

            // Birim ve Birim Çevrim ayrıştırma (Örn: "1 torba = 50 kg" -> sub_unit: kg, conversion_rate: 50)
            $unit = mb_convert_case(trim((string) ($row[3] ?? 'Adet')), MB_CASE_TITLE, 'UTF-8');
            $rawConv = trim((string) ($row[4] ?? ''));
            $subUnit = null;
            $convRate = 1;

            if ($rawConv !== '' && preg_match('/=\s*([0-9.,]+)\s*([a-zA-ZçğıöşüÇĞİÖŞÜ²0-9]+)/u', $rawConv, $matches)) {
                $convRate = $this->parseTurkishNumber($matches[1]);
                $subUnit = $matches[2];
            } elseif ($rawConv !== '') {
                $reasons[] = "Birim çevrim ifadesi ('{$rawConv}') standart formatta değildi, çarpan 1 kabul edildi.";
            }

            // Alış ve Satış Fiyatı
            $purchasePrice = $this->parseTurkishNumber((string) ($row[5] ?? '0'));
            $salePrice = $this->parseTurkishNumber((string) ($row[6] ?? '0'));
            if ($purchasePrice == 0 && trim((string) ($row[5] ?? '')) === '') {
                $reasons[] = 'Alış fiyatı boştu, 0.00 olarak kaydedildi.';
            }

            // KDV Oranı temizleme (%20, 0,20, 20 ve eski %18 -> 20)
            $rawVat = str_replace(['%', ','], ['', '.'], trim((string) ($row[7] ?? '20')));
            $vatFloat = (float) $rawVat;
            if ($vatFloat > 0 && $vatFloat < 1) {
                $vatFloat *= 100; // 0.20 -> 20
            }
            $vatRate = (int) round($vatFloat);
            if ($vatRate === 18) {
                $vatRate = 20;
                $reasons[] = 'Eski KDV oranı (%18) güncel mevzuata göre %20 olarak düzeltildi.';
            }

            // Barkod bilimsel gösterim kontrolü (8,60E+12)
            $barcode = trim((string) ($row[11] ?? ''));
            if (str_contains(mb_strtoupper($barcode), 'E+')) {
                $reasons[] = "Excel'de bilimsel gösterimle bozulan barkod ({$barcode}) temizlendi.";
                $barcode = null;
            }

            // IDEMPOTENT ÜRÜN KAYDI: Ürün Adı + Barkod (veya sadece Ürün Adı) üzerinden günceller
            DB::table('products')->updateOrInsert(
                ['name' => $name],
                [
                    'code' => $code,
                    'category' => mb_convert_case(trim((string) ($row[2] ?? 'Genel')), MB_CASE_TITLE, 'UTF-8'),
                    'unit' => $unit,
                    'sub_unit' => $subUnit,
                    'conversion_rate' => $convRate > 0 ? $convRate : 1,
                    'purchase_price' => $purchasePrice,
                    'sale_price' => $salePrice,
                    'vat_rate' => $vatRate ?: 20,
                    'critical_stock' => $this->parseTurkishNumber((string) ($row[10] ?? '0')),
                    'barcode' => $barcode ?: null,
                    'supplier_name' => trim((string) ($row[12] ?? '')) ?: null,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            $productId = DB::table('products')->where('name', $name)->value('id');

            // Depo Stokları ("yok", "bitti", "sayılacak" -> 0)
            $merkezQty = $this->parseStockQuantity((string) ($row[8] ?? '0'), 'Merkez Depo', $reasons);
            $osbQty = $this->parseStockQuantity((string) ($row[9] ?? '0'), 'OSB Depo', $reasons);

            // IDEMPOTENT STOK AÇILIŞ HAREKETİ: 2. çalıştırmada açılış stoğunu üst üste eklemez!
            $this->syncOpeningStock($productId, $merkezId, $merkezQty);
            $this->syncOpeningStock($productId, $osbId, $osbQty);

            $status = count($reasons) > 0 ? 'corrected' : 'imported';
            $this->logImport($batchId, 'Ürünler', $excelRow, $name, $status, implode(' | ', $reasons) ?: 'Sorunsuz aktarıldı.');
        }
    }

    private function syncOpeningStock(int $productId, int $warehouseId, float $qty): void
    {
        DB::table('stock_movements')->updateOrInsert(
            [
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
                'type' => 'opening',
                'reference_type' => 'ExcelImport',
            ],
            [
                'quantity' => $qty,
                'description' => 'Eski kayıtlar Excel açılış stoğu',
                'movement_date' => '2025-12-31 23:59:59',
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    private function parseStockQuantity(string $raw, string $warehouseLabel, array &$reasons): float
    {
        $clean = mb_strtolower(trim($raw));
        if ($clean === '' || in_array($clean, ['yok', 'bitti', 'sayılacak', '-'], true)) {
            if ($clean !== '' && $clean !== '-') {
                $reasons[] = "{$warehouseLabel} stok değeri ('{$raw}') metin olduğu için 0 kabul edildi.";
            }
            return 0.0;
        }
        return $this->parseTurkishNumber($clean);
    }

    private function parseTurkishNumber(string $raw): float
    {
        // ₺, TL, boşluk temizle
        $clean = preg_replace('/[^\d,.\-]/', '', $raw);
        if ($clean === '' || $clean === '-') return 0.0;

        // Hem nokta hem virgül varsa (örn: 150.000,00 -> 150000.00)
        if (str_contains($clean, '.') && str_contains($clean, ',')) {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        } elseif (str_contains($clean, ',')) {
            $clean = str_replace(',', '.', $clean);
        }

        return (float) $clean;
    }

    private function logImport(string $batchId, string $sheet, int $row, string $identifier, string $status, string $reason): void
    {
        DB::table('import_logs')->insert([
            'batch_id' => $batchId,
            'sheet_name' => $sheet,
            'row_number' => $row,
            'record_identifier' => Str::limit($identifier, 200),
            'status' => $status,
            'reason' => $reason,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}