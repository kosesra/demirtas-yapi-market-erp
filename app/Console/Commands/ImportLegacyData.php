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

            // Mevcut kaydı kontrol et (önceki aktarımda çift boşluklu/aynı kodlu kayıt varsa güncelle)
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

            // VKN / TCKN temizleme
            $taxNumber = preg_replace('/\D/', '', (string) ($row[3] ?? ''));
            if ($taxNumber === '') {
                $taxNumber = null;
            }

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

            // Açılış Bakiyesi ve B/A yönü (B = bize borçlu (+), A = alacaklı (-))
            $balance = round($this->parseTurkishNumber((string) ($row[10] ?? '0')), 2);
            $ba = mb_strtolower(trim((string) ($row[11] ?? '')));
            if ($balance > 0 && str_starts_with($ba, 'a')) {
                $balance = -$balance;
            } elseif ($balance > 0 && ($ba === '' || $ba === '-')) {
                $reasons[] = 'B/A yönü belirtilmemişti, varsayılan Borç (B) kabul edildi.';
            }

            // Döviz standartlaştırma
            $rawCurr = mb_strtoupper(trim((string) ($row[12] ?? '')));
            $currency = in_array($rawCurr, ['€', 'EUR', 'EURO'], true) ? 'EUR' : 'TRY';
            if ($rawCurr === '') {
                $reasons[] = 'Döviz birimi boştu, TRY olarak atandı.';
            }

            // Son İşlem Tarihi ayrıştırma (Sütun 13)
            $lastTxDate = $this->parseExcelDate($row[13] ?? null);
            if ($lastTxDate === null && trim((string) ($row[13] ?? '')) !== '') {
                $reasons[] = "Son işlem tarihi ('{$row[13]}') ayrıştırılamadı, 2025-12-31 kabul edildi.";
            }

            // Not kontrolü (Konkordato / Kapalı hesap blokajı)
            $note = trim((string) ($row[15] ?? ''));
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

            // IDEMPOTENT AÇILIŞ BAKİYESİ CARİ HAREKETİ: 2. çalıştırmada çoğalmaz!
            $this->syncOpeningTransaction($accountId, $balance, $currency, $lastTxDate ?? '2025-12-31');

            $status = count($reasons) > 0 ? 'corrected' : 'imported';
            $this->logImport($batchId, 'Cariler', $excelRow, $name, $status, implode(' | ', $reasons) ?: 'Sorunsuz aktarıldı.');
        }
    }

    private function importProducts(array $rows, string $batchId, int $merkezId, int $osbId): void
    {
        $usedCodes = [];
        $seenNames = [];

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

            // Alış ve Satış Fiyatı (KDV dahil ibaresi varsa KDV hariç fiyata indir!)
            $rawPurchase = trim((string) ($row[5] ?? ''));
            $rawSale = trim((string) ($row[6] ?? ''));
            $purchasePrice = round($this->parseTurkishNumber($rawPurchase), 2);
            $salePrice = round($this->parseTurkishNumber($rawSale), 2);

            if ($purchasePrice <= 0 && $rawPurchase === '') {
                $reasons[] = 'Alış fiyatı boştu, 0.00 olarak kaydedildi.';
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

            // Barkod bilimsel gösterim kontrolü (8,60E+12)
            $barcode = trim((string) ($row[11] ?? ''));
            if (str_contains(mb_strtoupper($barcode), 'E+')) {
                $reasons[] = "Excel'de bilimsel gösterimle bozulan barkod ({$barcode}) temizlendi.";
                $barcode = null;
            }

            $payload = [
                'code' => $existing ? $existing->code : $code,
                'category' => mb_convert_case(trim((string) ($row[2] ?? 'Genel')), MB_CASE_TITLE, 'UTF-8') ?: 'Genel',
                'unit' => $unit,
                'sub_unit' => $conv['sub_unit'],
                'conversion_rate' => $conv['conversion_rate'] > 0 ? $conv['conversion_rate'] : 1,
                'conversion_direction' => $conv['conversion_direction'],
                'purchase_price' => $purchasePrice,
                'sale_price' => $salePrice,
                'vat_rate' => $vatRate,
                'critical_stock' => max(0, $this->parseTurkishNumber((string) ($row[10] ?? '0'))),
                'barcode' => $barcode ?: null,
                'supplier_name' => trim((string) ($row[12] ?? '')) ?: null,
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

            // Depo Stokları ("yok", "bitti", "sayılacak", negatif -> 0)
            $merkezQty = $this->parseStockQuantity((string) ($row[8] ?? '0'), 'Merkez Depo', $reasons);
            $osbQty = $this->parseStockQuantity((string) ($row[9] ?? '0'), 'OSB Depo', $reasons);

            $this->syncOpeningStock($productId, $merkezId, $merkezQty);
            $this->syncOpeningStock($productId, $osbId, $osbQty);

            $status = count($reasons) > 0 ? 'corrected' : 'imported';
            $this->logImport($batchId, 'Ürünler', $excelRow, $name, $status, implode(' | ', $reasons) ?: 'Sorunsuz aktarıldı.');
        }
    }

    private function syncOpeningTransaction(int $accountId, float $balance, string $currency, string $txDate): void
    {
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

    private function parseStockQuantity(string $raw, string $warehouseLabel, array &$reasons): float
    {
        $clean = mb_strtolower(trim($raw));
        if ($clean === '' || in_array($clean, ['yok', 'bitti', 'sayılacak', '-'], true)) {
            if ($clean !== '' && $clean !== '-') {
                $reasons[] = "{$warehouseLabel} stok değeri ('{$raw}') metin olduğu için 0 kabul edildi.";
            }
            return 0.0;
        }

        $val = $this->parseTurkishNumber($clean);
        if ($val < 0) {
            $reasons[] = "{$warehouseLabel} negatif stok değeri ('{$raw}') 0 olarak düzeltildi.";
            return 0.0;
        }

        return round($val, 3);
    }

    private function parseExcelDate(mixed $raw): ?string
    {
        if ($raw === null) {
            return null;
        }
        $str = trim((string) $raw);
        if ($str === '') {
            return null;
        }

        if (is_numeric($raw) && (float) $raw > 20000 && (float) $raw < 70000) {
            try {
                return Carbon::instance(Date::excelToDateTimeObject((float) $raw))->toDateString();
            } catch (\Throwable) {
            }
        }

        $formats = ['d.m.Y', 'd-m-Y', 'Y-m-d', 'd/m/Y', 'd/m/y', 'j/n/y', 'j.n.Y'];
        foreach ($formats as $fmt) {
            try {
                $dt = Carbon::createFromFormat($fmt, $str);
                if ($dt !== false) {
                    return $dt->toDateString();
                }
            } catch (\Throwable) {
            }
        }

        return null;
    }

    private function parseTurkishNumber(string $raw): float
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
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $clean)) {
            // "50.000" gibi binlik nokta ayracı (virgül yok)
            $clean = str_replace('.', '', $clean);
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
