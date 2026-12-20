<?php

namespace App\Console\Commands;

use App\Services\AuditLogService;
use App\Services\UnitConversionService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class ImportLegacyData extends Command
{
    protected $signature = 'app:import-legacy-data {file=database/seeders/data/demirtas_eski_kayitlar.xlsx}';
    protected $description = 'Eski Excel kayıtlarını temizleyerek, birim dönüşümlerini düzelterek, raporlayarak ve mükerrer kayıt oluşturmadan aktarır';

    public function __construct(private readonly UnitConversionService $unitService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $fileArg = (string) $this->argument('file');
        $filePath = file_exists($fileArg) ? $fileArg : base_path($fileArg);

        if (!file_exists($filePath)) {
            $this->error("Dosya bulunamadı: {$filePath}");
            return self::FAILURE;
        }

        $batchId = 'IMP-' . now()->format('Ymd-His');
        $this->info("Aktarım başlatılıyor... Oturum Kodu: {$batchId}");

        // 1. İki depoyu garanti altına al (Idempotent)
        DB::table('warehouses')->updateOrInsert(['code' => 'MERKEZ'], ['name' => 'Merkez Depo', 'updated_at' => now(), 'created_at' => now()]);
        DB::table('warehouses')->updateOrInsert(['code' => 'OSB'], ['name' => 'Organize Sanayi Depo', 'updated_at' => now(), 'created_at' => now()]);

        $merkezId = (int) DB::table('warehouses')->where('code', 'MERKEZ')->value('id');
        $osbId = (int) DB::table('warehouses')->where('code', 'OSB')->value('id');

        $spreadsheet = IOFactory::load($filePath);

        DB::transaction(function () use ($spreadsheet, $batchId, $merkezId, $osbId) {
            $this->importAccounts($spreadsheet->getSheetByName('Cariler')->toArray(), $batchId);
            $this->importProducts($spreadsheet->getSheetByName('Ürünler')->toArray(), $batchId, $merkezId, $osbId);
        });

        $stats = DB::table('import_logs')
            ->where('batch_id', $batchId)
            ->selectRaw('sheet_name, status, COUNT(*) as total')
            ->groupBy('sheet_name', 'status')
            ->get();

        AuditLogService::record('import', 'LegacyExcel', null, null, [
            'batch_id' => $batchId,
            'file' => basename($filePath),
            'stats' => $stats->toArray(),
        ]);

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
        $seenNameTypes = [];
        $seenVkns = [];

        foreach ($rows as $index => $row) {
            if ($index === 0) {
                continue;
            }
            $excelRow = $index + 1;

            $rawCode = trim((string) ($row[0] ?? ''));
            $rawName = (string) ($row[1] ?? '');
            $name = preg_replace('/\s+/', ' ', trim($rawName));

            if ($name === '') {
                $this->logImport($batchId, 'Cariler', $excelRow, '(Boş)', 'skipped', 'Cari ünvanı boş olduğu için atlandı.');
                continue;
            }

            $reasons = [];
            if ($name !== trim($rawName)) {
                $reasons[] = 'Ünvandaki fazla boşluklar temizlendi.';
            }

            // Tipi standartlaştırma
            $rawType = mb_strtolower(trim((string) ($row[2] ?? '')));
            $type = str_starts_with($rawType, 't') ? 'supplier' : 'customer';

            $nameTypeKey = mb_strtolower($name) . '|' . $type;
            if (isset($seenNameTypes[$nameTypeKey])) {
                $this->logImport($batchId, 'Cariler', $excelRow, $name, 'skipped', "Aynı dosya içinde mükerrer cari ünvanı (ilk satır: #{$seenNameTypes[$nameTypeKey]}) olduğu için atlandı.");
                continue;
            }
            $seenNameTypes[$nameTypeKey] = $excelRow;

            // Cari Kodu boşsa veya aynı dosya içinde mükerrerse otomatik kod üret
            $code = $rawCode;
            if ($code === '' || in_array($code, $usedCodes, true)) {
                $prefix = $type === 'supplier' ? '320.99.' : '120.99.';
                $code = $prefix . str_pad((string) $excelRow, 4, '0', STR_PAD_LEFT);
                $reasons[] = $rawCode === ''
                    ? "Cari kodu boştu, otomatik kod atandı ({$code})."
                    : "Mükerrer cari kodu ({$rawCode}) tespit edildi, yeni kod atandı ({$code}).";
            }

            // Mevcut kaydı kontrol et (tekrar çalıştırmada aynı kodu korumak için)
            $existing = DB::table('accounts')
                ->where(function ($q) use ($name, $rawName, $type, $code) {
                    $q->where(fn ($w) => $w->where('name', $name)->where('type', $type))
                        ->orWhere(fn ($w) => $w->where('name', trim($rawName))->where('type', $type))
                        ->orWhere('code', $code);
                })
                ->first();

            if (!$existing && DB::table('accounts')->where('code', $code)->exists()) {
                $prefix = $type === 'supplier' ? '320.99.' : '120.99.';
                $code = $prefix . str_pad((string) $excelRow, 4, '0', STR_PAD_LEFT) . 'A';
            }
            $usedCodes[] = $code;

            // VKN / TCKN temizleme ve Excel'in sildiği baştaki 0'ları tamamlama (8-9 hane -> 10 hane VKN)
            $rawTax = trim((string) ($row[3] ?? ''));
            $taxNumber = preg_replace('/\D/', '', $rawTax);
            if ($taxNumber === '') {
                $taxNumber = null;
            } else {
                $len = strlen($taxNumber);
                if ($len >= 7 && $len <= 9) {
                    $padded = str_pad($taxNumber, 10, '0', STR_PAD_LEFT);
                    $reasons[] = "Eksik haneli VKN ('{$taxNumber}') başına sıfır eklenerek 10 haneye ({$padded}) tamamlandı.";
                    $taxNumber = $padded;
                } elseif (!in_array($len, [10, 11], true)) {
                    $reasons[] = "Geçersiz uzunlukta VKN/TCKN ('{$taxNumber}') — muhasebe teyidi gerekir.";
                }

                if (isset($seenVkns[$taxNumber])) {
                    $reasons[] = "Aynı VKN/TCKN ({$taxNumber}) #{$seenVkns[$taxNumber]} satırındaki caride de mevcut (mükerrer cari kontrolü önerilir).";
                } else {
                    $seenVkns[$taxNumber] = $excelRow;
                }
            }

            // Telefon temizleme ve eksik hane uyarısı
            $phone = trim((string) ($row[5] ?? ''));
            if ($phone !== '') {
                $phoneDigits = preg_replace('/\D/', '', $phone);
                if (strlen($phoneDigits) < 10) {
                    $reasons[] = "Eksik haneli telefon numarası ('{$phone}') — teyit gerekir.";
                }
            } else {
                $phone = null;
            }

            // E-posta doğrulama ('-' dahil)
            $email = trim((string) ($row[6] ?? ''));
            if ($email === '-') {
                $email = null;
            } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $reasons[] = "Geçersiz e-posta adresi ({$email}) temizlendi.";
                $email = null;
            }

            // İl standartlaştırma (Sıvas / SIVAS / KAYSERI / ERZINCAN vb.)
            $city = $this->normalizeCity((string) ($row[7] ?? ''));

            // Risk Limiti ayrıştırma ("limitsiz", "25 bin", "75.000 TL", "150.000,00")
            $rawRisk = mb_strtolower(trim((string) ($row[9] ?? '')));
            $isUnlimited = false;
            $riskLimit = null;

            if (str_contains($rawRisk, 'limitsiz')) {
                $isUnlimited = true;
                $reasons[] = 'Risk limiti "limitsiz" olarak işaretlendi.';
            } elseif ($rawRisk !== '' && $rawRisk !== '-') {
                if (str_contains($rawRisk, 'bin')) {
                    $riskLimit = $this->parseTurkishNumber($rawRisk);
                    $reasons[] = "Metin ifadeli risk limiti ('{$row[9]}') sayıya ({$riskLimit} ₺) çevrildi.";
                } else {
                    $riskLimit = $this->parseTurkishNumber($rawRisk);
                }
            }

            // Açılış Bakiyesi ve B/A yönü (B = bize borçlu (+), A = alacaklı (-))
            $rawBal = trim((string) ($row[10] ?? ''));
            $note = trim((string) ($row[15] ?? ''));
            $balance = 0.0;

            if ($rawBal === '?') {
                $balance = 0.0;
                $reasons[] = "Açılış bakiyesi belirsiz ('?') olduğu için 0.00 kaydedildi; muhasebe teyidi gerekir.";
            } elseif ($rawBal !== '' && $rawBal !== '-') {
                if (preg_match('/\(([^)]+)\)/u', $rawBal, $bm)) {
                    $extraNote = trim($bm[1]);
                    if ($extraNote !== '' && !str_contains($note, $extraNote)) {
                        $note = $note !== '' ? "{$note} | {$extraNote}" : $extraNote;
                    }
                    $reasons[] = "Bakiye hücresindeki metin notu ('{$extraNote}') açıklama alanına taşındı.";
                }
                if (preg_match('/yaklaşık|bin/iu', $rawBal)) {
                    $balance = round($this->parseTurkishNumber($rawBal), 2);
                    $reasons[] = "Metin/tahmini açılış bakiyesi ('{$rawBal}') {$balance} olarak ayrıştırıldı; muhasebe teyidi gerekir.";
                } else {
                    $balance = round($this->parseTurkishNumber($rawBal), 2);
                    if (substr_count($rawBal, ',') > 1 || substr_count($rawBal, '.') > 1) {
                        $reasons[] = "Standart dışı ondalık/binlik formatlı bakiye ('{$rawBal}') {$balance} olarak düzeltildi.";
                    }
                }
            }

            $ba = mb_strtolower(trim((string) ($row[11] ?? '')));
            if ($balance > 0 && str_starts_with($ba, 'a')) {
                $balance = -$balance;
            } elseif ($balance > 0 && ($ba === '' || $ba === '-')) {
                $reasons[] = 'B/A yönü belirtilmemişti, varsayılan Borç (B) kabul edildi.';
            } elseif ($balance < 0 && str_starts_with($ba, 'b')) {
                $reasons[] = "Negatif borç bakiyesi ('{$rawBal}') alacak (A) yönünde ({$balance}) kaydedildi.";
            }

            // Döviz standartlaştırma
            $rawCurr = mb_strtoupper(trim((string) ($row[12] ?? '')));
            $currency = in_array($rawCurr, ['€', 'EUR', 'EURO'], true) ? 'EUR' : 'TRY';
            if ($rawCurr === '') {
                $reasons[] = 'Döviz birimi boştu, TRY olarak atandı.';
            }

            // Son İşlem Tarihi (Sütun 13): imkansız (31.02.2025), gelecek (2027), ABD formatı (10/13/2025) kontrolü
            $lastTxDate = $this->parseExcelDate($row[13] ?? null, $reasons);

            // Not kontrolü (Konkordato / Kapalı hesap blokajı)
            $isBlocked = false;
            if ($note !== '' && preg_match('/(konkordato|kapandı|kapalı|mal verme|kullanma)/iu', $note)) {
                $isBlocked = true;
                $reasons[] = "Kritik not nedeniyle cari hesap satışa bloke edildi: '{$note}'";
            } elseif ($note !== '' && preg_match('/mükerrer/iu', $note)) {
                $reasons[] = "Eski sistem notu uyarısı: '{$note}'";
            }

            $payload = [
                'code' => $existing ? $existing->code : $code,
                'tax_number' => $taxNumber,
                'tax_office' => trim((string) ($row[4] ?? '')) ?: null,
                'phone' => $phone,
                'email' => $email ?: null,
                'city' => $city,
                'district' => trim((string) ($row[8] ?? '')) ?: null,
                'risk_limit' => $riskLimit,
                'is_unlimited_risk' => $isUnlimited,
                'currency' => $currency,
                'opening_balance' => $balance,
                'salesperson_name' => trim((string) ($row[14] ?? '')) ?: null,
                'is_blocked' => $isBlocked,
                'notes' => $note ?: null,
                'last_transaction_date' => $lastTxDate,
                'updated_at' => now(),
            ];

            if ($existing) {
                $payload['name'] = $name;
                $payload['type'] = $type;
                DB::table('accounts')->where('id', $existing->id)->update($payload);
                $accountId = $existing->id;
            } else {
                $payload['name'] = $name;
                $payload['type'] = $type;
                $payload['created_at'] = now();
                $accountId = DB::table('accounts')->insertGetId($payload);
            }

            $this->syncOpeningTransaction($accountId, $balance, $currency, $lastTxDate ?? '2025-12-31');

            $status = count($reasons) > 0 ? 'corrected' : 'imported';
            $this->logImport($batchId, 'Cariler', $excelRow, $name, $status, implode(' | ', $reasons) ?: 'Sorunsuz aktarıldı.');
        }
    }

    private function importProducts(array $rows, string $batchId, int $merkezId, int $osbId): void
    {
        $usedCodes = [];
        $seenNames = [];
        $seenBarcodes = [];

        foreach ($rows as $index => $row) {
            if ($index === 0) {
                continue;
            }
            $excelRow = $index + 1;

            $rawCode = trim((string) ($row[0] ?? ''));
            $rawName = (string) ($row[1] ?? '');
            $name = preg_replace('/\s+/', ' ', trim($rawName));

            if ($name === '') {
                $this->logImport($batchId, 'Ürünler', $excelRow, '(Boş)', 'skipped', 'Ürün adı boş olduğu için atlandı.');
                continue;
            }

            $nameKey = mb_strtolower($name);
            if (isset($seenNames[$nameKey])) {
                $this->logImport($batchId, 'Ürünler', $excelRow, $name, 'skipped', "Aynı dosya içinde mükerrer ürün adı (ilk satır: #{$seenNames[$nameKey]}) olduğu için atlandı.");
                continue;
            }
            $seenNames[$nameKey] = $excelRow;

            $reasons = [];

            // Stok Kodu boşsa veya mükerrerse yeni kod üret
            $code = $rawCode;
            if ($code === '' || in_array($code, $usedCodes, true)) {
                $code = 'URN-' . str_pad((string) $excelRow, 4, '0', STR_PAD_LEFT);
                $reasons[] = $rawCode === ''
                    ? "Stok kodu boştu, otomatik kod atandı ({$code})."
                    : "Mükerrer stok kodu ({$rawCode}) tespit edildi, yeni kod atandı ({$code}).";
            }

            $existing = DB::table('products')
                ->where('name', $name)
                ->orWhere('name', trim($rawName))
                ->orWhere('code', $code)
                ->first();

            if (!$existing && DB::table('products')->where('code', $code)->exists()) {
                $code = 'URN-' . str_pad((string) $excelRow, 4, '0', STR_PAD_LEFT) . 'A';
            }
            $usedCodes[] = $code;

            // Satıştan kalkan ürünleri pasife al
            $isActive = true;
            if (preg_match('/(kullanma|satıştan kalktı)/iu', $name)) {
                $isActive = false;
                $reasons[] = 'Ürün adında "KULLANMA / SATIŞTAN KALKTI" ibaresi bulunduğu için satışa pasife alındı.';
            }

            // Birim standartlaştırma ve doğru yönlü birim dönüşümü
            $rawUnit = trim((string) ($row[3] ?? ''));
            $unit = $this->unitService->normalizeUnit($rawUnit);
            if ($rawUnit !== '' && $rawUnit !== $unit && mb_strtolower($rawUnit) !== mb_strtolower($unit)) {
                $reasons[] = "Standart dışı birim ('{$rawUnit}') '{$unit}' olarak standartlaştırıldı.";
            }

            $rawConv = trim((string) ($row[4] ?? ''));
            $conv = $this->unitService->parseConversion($unit, $rawConv, $name);
            if ($conv['warning'] !== null) {
                $reasons[] = $conv['warning'];
            }

            // KDV Oranı temizleme (%20, 0,20, 20, eski %18 -> 20, eski %8 -> 10)
            $rawVat = str_replace(['%', ','], ['', '.'], trim((string) ($row[7] ?? '20')));
            $vatFloat = (float) $rawVat;
            if ($vatFloat > 0 && $vatFloat < 1) {
                $vatFloat *= 100;
            }
            $vatRate = (int) round($vatFloat);
            if ($vatRate === 18) {
                $vatRate = 20;
                $reasons[] = 'Eski KDV oranı (%18) güncel mevzuata göre %20 olarak düzeltildi.';
            } elseif ($vatRate === 8) {
                $vatRate = 10;
                $reasons[] = 'Eski KDV oranı (%8) güncel mevzuata göre %10 olarak düzeltildi.';
            }
            if (!in_array($vatRate, [1, 10, 20], true)) {
                $reasons[] = "Geçersiz KDV oranı (%{$vatRate}) varsayılan %20 olarak düzeltildi.";
                $vatRate = 20;
            }

            // Alış ve Satış Fiyatı
            $rawPurchase = trim((string) ($row[5] ?? ''));
            $rawSale = trim((string) ($row[6] ?? ''));
            $purchasePrice = round($this->parseTurkishNumber($rawPurchase), 2);
            $salePrice = round($this->parseTurkishNumber($rawSale), 2);

            if ($rawPurchase === '' || $rawPurchase === '-' || $purchasePrice <= 0) {
                $reasons[] = "Alış fiyatı eksik/geçersiz ('{$rawPurchase}'), 0.00 olarak kaydedildi.";
                $purchasePrice = 0.0;
            }
            if ($rawSale === '' || $rawSale === '-' || preg_match('/sorulacak|\?/iu', $rawSale) || $salePrice <= 0) {
                $reasons[] = "Satış fiyatı belirsiz/eksik ('{$rawSale}'), 0.00 kaydedildi — fiyat tanımlanmalı.";
                $salePrice = 0.0;
            }

            if (preg_match('/kdv\s*dahil/iu', $rawPurchase) && $purchasePrice > 0) {
                $purchasePrice = round($purchasePrice / (1 + ($vatRate / 100)), 2);
                $reasons[] = "KDV dahil yazılan alış fiyatı ('{$rawPurchase}') KDV hariç ({$purchasePrice} ₺) olarak düzeltildi.";
            }
            if (preg_match('/kdv\s*dahil/iu', $rawSale) && $salePrice > 0) {
                $salePrice = round($salePrice / (1 + ($vatRate / 100)), 2);
                $reasons[] = "KDV dahil yazılan satış fiyatı ('{$rawSale}') KDV hariç ({$salePrice} ₺) olarak düzeltildi.";
            }
            if ($purchasePrice > 0 && $salePrice > 0 && $salePrice < $purchasePrice) {
                $reasons[] = "Fiyat uyarısı: Satış fiyatı ({$salePrice} ₺) alış fiyatının ({$purchasePrice} ₺) altında!";
            }

            // Barkod bilimsel gösterim ve mükerrer barkod kontrolü
            $barcode = trim((string) ($row[11] ?? ''));
            if (str_contains(mb_strtoupper($barcode), 'E+')) {
                $reasons[] = "Excel'de bilimsel gösterimle bozulan barkod ({$barcode}) temizlendi.";
                $barcode = null;
            } elseif ($barcode !== '') {
                if (isset($seenBarcodes[$barcode])) {
                    $reasons[] = "Mükerrer barkod ({$barcode}, ilk satır: #{$seenBarcodes[$barcode]}) tespit edildi, çakışmayı önlemek için temizlendi.";
                    $barcode = null;
                } else {
                    $seenBarcodes[$barcode] = $excelRow;
                }
            } else {
                $barcode = null;
            }

            $category = $this->normalizeCategory((string) ($row[2] ?? 'Genel'));

            $payload = [
                'code' => $existing ? $existing->code : $code,
                'category' => $category,
                'unit' => $unit,
                'sub_unit' => $conv['sub_unit'],
                'conversion_rate' => $conv['conversion_rate'] > 0 ? $conv['conversion_rate'] : 1,
                'conversion_direction' => $conv['conversion_direction'],
                'purchase_price' => $purchasePrice,
                'sale_price' => $salePrice,
                'vat_rate' => $vatRate,
                'critical_stock' => max(0, $this->parseTurkishNumber((string) ($row[10] ?? '0'))),
                'barcode' => $barcode,
                'supplier_name' => trim((string) ($row[12] ?? '')) ?: null,
                'is_active' => $isActive,
                'updated_at' => now(),
            ];

            if ($existing) {
                $payload['name'] = $name;
                DB::table('products')->where('id', $existing->id)->update($payload);
                $productId = $existing->id;
            } else {
                $payload['name'] = $name;
                $payload['created_at'] = now();
                $productId = DB::table('products')->insertGetId($payload);
            }

            // Depo Stokları ("yok", "bitti", "sayılacak", negatif -> 0; Adet ürünlerde küsürat uyarısı)
            $merkezQty = $this->parseStockQuantity((string) ($row[8] ?? '0'), 'Merkez Depo', $unit, $reasons);
            $osbQty = $this->parseStockQuantity((string) ($row[9] ?? '0'), 'OSB Depo', $unit, $reasons);

            $this->syncOpeningStock($productId, $merkezId, $merkezQty);
            $this->syncOpeningStock($productId, $osbId, $osbQty);

            $status = count($reasons) > 0 ? 'corrected' : 'imported';
            $this->logImport($batchId, 'Ürünler', $excelRow, $name, $status, implode(' | ', $reasons) ?: 'Sorunsuz aktarıldı.');
        }
    }

    private function syncOpeningTransaction(int $accountId, float $balance, string $currency, string $txDate): void
    {
        // Eski seeder'dan kalmış olabilecek mükerrer açılış kayıtlarını (ör. DVR-0001) temizle
        DB::table('account_transactions')
            ->where('account_id', $accountId)
            ->where('type', 'opening')
            ->where('document_no', '!=', 'DEVIR-2025')
            ->delete();

        if (abs($balance) < 0.005) {
            DB::table('account_transactions')
                ->where('account_id', $accountId)
                ->where('type', 'opening')
                ->where('document_no', 'DEVIR-2025')
                ->delete();
            return;
        }

        $debit = $balance > 0 ? $balance : 0.0;
        $credit = $balance < 0 ? abs($balance) : 0.0;

        DB::table('account_transactions')->updateOrInsert(
            [
                'account_id' => $accountId,
                'type' => 'opening',
                'document_no' => 'DEVIR-2025',
            ],
            [
                'debit' => $debit,
                'credit' => $credit,
                'currency' => $currency,
                'exchange_rate' => $currency === 'EUR' ? 38.5000 : 1.0000,
                'transaction_date' => $txDate,
                'due_date' => $txDate,
                'description' => '31.12.2025 Eski Sistem Devir Bakiyesi',
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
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

    private function parseStockQuantity(string $raw, string $warehouseLabel, string $unit, array &$reasons): float
    {
        $clean = mb_strtolower(trim($raw));
        if ($clean === '' || in_array($clean, ['yok', 'bitti', 'sayılacak', '-'], true)) {
            if ($clean !== '' && $clean !== '-') {
                $reasons[] = "{$warehouseLabel} stok değeri ('{$raw}') metin olduğu için 0 kabul edildi.";
            }
            return 0.0;
        }

        $val = round($this->parseTurkishNumber($clean), 3);
        if ($val < 0) {
            $reasons[] = "{$warehouseLabel} negatif stok değeri ('{$raw}') 0 olarak düzeltildi.";
            return 0.0;
        }

        if ($unit === 'Adet' && abs($val - round($val)) > 0.0001) {
            $reasons[] = "{$warehouseLabel} Adet birimli üründe küsüratlı stok ('{$raw}') tespit edildi; fiili sayım kontrolü gerekir.";
        }

        return $val;
    }

    /**
     * Kesin tarih doğrulaması:
     * - 31.02.2025 gibi imkansız tarihleri Carbon taşmasına izin vermeden reddeder.
     * - 10/13/2025, 12/18/2025 gibi ABD (MM/DD/YYYY) tarihlerini doğru ayrıştırır.
     * - 31.12.2025 açılış kesiminden sonraki (örn. 14.02.2027) gelecek tarihleri uyarır ve 2025-12-31'e çeker.
     */
    private function parseExcelDate(mixed $raw, array &$reasons): ?string
    {
        if ($raw === null) {
            return null;
        }
        $str = trim((string) $raw);
        if ($str === '') {
            return null;
        }

        $parsed = null;

        if (is_numeric($raw) && (float) $raw > 20000 && (float) $raw < 70000) {
            try {
                $parsed = Carbon::instance(Date::excelToDateTimeObject((float) $raw));
            } catch (\Throwable) {
            }
        } elseif (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $str, $m)) {
            $y = (int) $m[1];
            $mo = (int) $m[2];
            $d = (int) $m[3];
            if (checkdate($mo, $d, $y)) {
                $parsed = Carbon::createFromDate($y, $mo, $d);
            }
        } elseif (preg_match('/^(\d{1,2})[.\/-](\d{1,2})[.\/-](\d{2,4})$/', $str, $m)) {
            $p1 = (int) $m[1];
            $p2 = (int) $m[2];
            $y = (int) $m[3];
            if ($y < 100) {
                $y += 2000;
            }

            if ($p2 > 12 && $p1 >= 1 && $p1 <= 12 && checkdate($p1, $p2, $y)) {
                // ABD formatı MM/DD/YYYY (Örn: 10/13/2025 -> 2025-10-13)
                $parsed = Carbon::createFromDate($y, $p1, $p2);
                $reasons[] = "ABD formatındaki tarih ('{$str}') {$parsed->toDateString()} olarak düzeltildi.";
            } elseif (checkdate($p2, $p1, $y)) {
                $parsed = Carbon::createFromDate($y, $p2, $p1);
            }
        }

        if ($parsed === null) {
            $reasons[] = "Geçersiz son işlem tarihi ('{$str}') 2025-12-31 olarak düzeltildi.";
            return '2025-12-31';
        }

        if ($parsed->gt(Carbon::create(2025, 12, 31))) {
            $reasons[] = "31.12.2025 devir kesiminden ileri tarih ('{$str}') 2025-12-31 olarak düzeltildi.";
            return '2025-12-31';
        }

        return $parsed->toDateString();
    }

    /**
     * Tüm Türkçe/karmaşık sayı biçimlerini hatasız çözer:
     * - "150.000,00" -> 150000.00
     * - "12,500,00"  -> 12500.00 (çift virgül hatası)
     * - "1.250.50"   -> 1250.50  (çift nokta hatası)
     * - "50.000"     -> 50000.00 (binlik nokta)
     * - "yaklaşık 15 bin" / "25 bin" -> 15000.00 / 25000.00
     * - "₺49.745,87" / "224.164,61 TL" / "4.500 (ödeme sözü var)"
     */
    private function parseTurkishNumber(string $raw): float
    {
        $hasBin = (bool) preg_match('/\bbin\b/iu', $raw);
        $clean = preg_replace('/[^\d,.\-]/', '', $raw);
        if ($clean === '' || $clean === '-') {
            return 0.0;
        }

        $sign = str_starts_with($clean, '-') ? -1.0 : 1.0;
        $clean = ltrim($clean, '-');

        $dotCount = substr_count($clean, '.');
        $commaCount = substr_count($clean, ',');

        if ($dotCount > 0 && $commaCount > 0) {
            $lastDot = strrpos($clean, '.');
            $lastComma = strrpos($clean, ',');
            if ($lastComma > $lastDot) {
                // 150.000,00 -> TR format
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                // 150,000.00 -> US format
                $clean = str_replace(',', '', $clean);
            }
        } elseif ($commaCount > 1) {
            // 12,500,00 -> son virgülden sonra 1-2 hane varsa ondalık, diğerleri binlik
            $parts = explode(',', $clean);
            $last = array_pop($parts);
            if (strlen($last) <= 2) {
                $clean = implode('', $parts) . '.' . $last;
            } else {
                $clean = implode('', $parts) . $last;
            }
        } elseif ($commaCount === 1) {
            $clean = str_replace(',', '.', $clean);
        } elseif ($dotCount > 1) {
            // 1.250.50 -> son noktadan sonra 1-2 hane varsa ondalık, diğerleri binlik (1.000.000 -> binlik)
            $parts = explode('.', $clean);
            $last = array_pop($parts);
            if (strlen($last) <= 2) {
                $clean = implode('', $parts) . '.' . $last;
            } else {
                $clean = implode('', $parts) . $last;
            }
        } elseif ($dotCount === 1 && preg_match('/^\d{1,3}\.\d{3}$/', $clean)) {
            // "50.000", "4.500", "1.950" gibi tek binlik nokta ayracı
            $clean = str_replace('.', '', $clean);
        }

        $value = $sign * (float) $clean;
        if ($hasBin && abs($value) < 1000) {
            $value *= 1000.0;
        }

        return $value;
    }

    private function normalizeCity(string $raw): ?string
    {
        $clean = trim($raw);
        if ($clean === '') {
            return null;
        }
        $key = mb_strtolower(str_replace(['İ', 'I', 'ı'], ['i', 'i', 'i'], $clean));

        return match ($key) {
            'sivas' => 'Sivas',
            'kayseri' => 'Kayseri',
            'tokat' => 'Tokat',
            'yozgat' => 'Yozgat',
            'erzincan' => 'Erzincan',
            'malatya' => 'Malatya',
            default => mb_convert_case($clean, MB_CASE_TITLE, 'UTF-8'),
        };
    }

    private function normalizeCategory(string $raw): string
    {
        $clean = trim($raw);
        if ($clean === '') {
            return 'Genel';
        }
        // Türkçe büyük/küçük İ/I/ı farklarını ASCII anahtara indirge
        $norm = str_replace(['İ', 'I', 'ı', 'i̇', 'Ş', 'ş', 'Ğ', 'ğ', 'Ü', 'ü', 'Ö', 'ö', 'Ç', 'ç'], ['i', 'i', 'i', 'i', 's', 's', 'g', 'g', 'u', 'u', 'o', 'o', 'c', 'c'], $clean);
        $key = mb_strtolower(preg_replace('/\s+/', ' ', $norm));

        return match ($key) {
            'cimento' => 'Çimento',
            'harc ve yapistirici' => 'Harç ve Yapıştırıcı',
            'insaat demiri' => 'İnşaat Demiri',
            'duvar malzemesi' => 'Duvar Malzemesi',
            'boya' => 'Boya',
            'yalitim' => 'Yalıtım',
            'seramik' => 'Seramik',
            'tesisat' => 'Tesisat',
            'elektrik' => 'Elektrik',
            'hirdavat' => 'Hırdavat',
            'agrega' => 'Agrega',
            'kereste ve hurda' => 'Kereste ve Hurda',
            default => mb_convert_case($clean, MB_CASE_TITLE, 'UTF-8'),
        };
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
