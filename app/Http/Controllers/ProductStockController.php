<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use App\Services\UnitConversionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProductStockController extends Controller
{
    public function index(Request $request, UnitConversionService $unitService)
    {
        $rawDate = $request->input('date', now()->format('Y-m-d'));
        try {
            $asOfDate = Carbon::createFromFormat('Y-m-d', (string) $rawDate)->toDateString();
        } catch (\Throwable) {
            $asOfDate = now()->format('Y-m-d');
        }
        $asOfEnd = $asOfDate . ' 23:59:59';

        $merkezId = (int) (DB::table('warehouses')->where('code', 'MERKEZ')->value('id') ?? 0);
        $osbId = (int) (DB::table('warehouses')->where('code', 'OSB')->value('id') ?? 0);

        // SQL Injection güvenli parameterized alt sorgular (MySQL ve SQLite uyumlu)
        $merkezSub = DB::table('stock_movements')
            ->selectRaw('COALESCE(SUM(quantity), 0)')
            ->whereColumn('product_id', 'products.id')
            ->where('warehouse_id', $merkezId)
            ->where('movement_date', '<=', $asOfEnd);

        $osbSub = DB::table('stock_movements')
            ->selectRaw('COALESCE(SUM(quantity), 0)')
            ->whereColumn('product_id', 'products.id')
            ->where('warehouse_id', $osbId)
            ->where('movement_date', '<=', $asOfEnd);

        $query = DB::table('products')
            ->select('products.*')
            ->selectSub($merkezSub, 'merkez_stock')
            ->selectSub($osbSub, 'osb_stock');

        if ($request->filled('search')) {
            $s = '%' . $request->input('search') . '%';
            $query->where(fn ($q) => $q->where('name', 'like', $s)->orWhere('code', 'like', $s)->orWhere('barcode', 'like', $s));
        }

        if ($request->boolean('critical_only')) {
            $query->where('critical_stock', '>', 0)
                ->whereRaw('(SELECT COALESCE(SUM(quantity), 0) FROM stock_movements WHERE product_id = products.id AND movement_date <= ?) <= products.critical_stock', [$asOfEnd]);
        }

        $products = $query->orderBy('code')->paginate(25)->withQueryString();
        $warehouses = DB::table('warehouses')->orderBy('id')->get();

        // Transfer ve Stok Hareketi formları için tüm ürünler + güncel depo stokları (paginate edilmemiş!)
        $stockMap = DB::table('stock_movements')
            ->select('product_id', 'warehouse_id', DB::raw('COALESCE(SUM(quantity), 0) as qty'))
            ->groupBy('product_id', 'warehouse_id')
            ->get()
            ->groupBy('product_id');

        $allProducts = DB::table('products')->orderBy('code')->get()->map(function ($p) use ($stockMap, $unitService) {
            $wh = [];
            foreach ($stockMap->get($p->id, collect()) as $row) {
                $wh[(string) $row->warehouse_id] = round((float) $row->qty, 3);
            }
            $p->warehouse_stocks = $wh;
            $p->unit_relation = $unitService->formatRelation($p);
            return $p;
        });

        return view('products.index', compact('products', 'allProducts', 'warehouses', 'asOfDate', 'unitService'));
    }

    public function store(Request $request, UnitConversionService $unitService)
    {
        $data = $request->validate([
            'code' => 'required|string|max:50|unique:products,code',
            'name' => 'required|string|max:255',
            'category' => 'nullable|string|max:100',
            'unit' => 'required|string|max:30',
            'sub_unit' => 'nullable|string|max:30',
            'conversion_rate' => 'nullable|numeric|min:0.0001',
            'conversion_direction' => 'nullable|in:base_to_sub,sub_to_base',
            'purchase_price' => 'required|numeric|min:0',
            'sale_price' => 'required|numeric|min:0',
            'vat_rate' => 'required|in:1,10,20',
            'critical_stock' => 'nullable|numeric|min:0',
            'barcode' => 'nullable|string|max:60',
        ]);

        $unit = $unitService->normalizeUnit($data['unit']);
        $subUnit = !empty($data['sub_unit']) ? $unitService->normalizeUnit($data['sub_unit']) : null;

        $productId = DB::table('products')->insertGetId([
            'code' => trim($data['code']),
            'name' => trim($data['name']),
            'category' => trim((string) ($data['category'] ?? 'Genel')) ?: 'Genel',
            'unit' => $unit,
            'sub_unit' => $subUnit,
            'conversion_rate' => $subUnit ? (float) ($data['conversion_rate'] ?: 1) : 1,
            'conversion_direction' => $data['conversion_direction'] ?? 'base_to_sub',
            'purchase_price' => $data['purchase_price'],
            'sale_price' => $data['sale_price'],
            'vat_rate' => (int) $data['vat_rate'],
            'critical_stock' => $data['critical_stock'] ?? 0,
            'barcode' => $data['barcode'] ?: null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AuditLogService::record('created', 'Product', $productId, null, [
            'code' => $data['code'],
            'name' => $data['name'],
            'unit' => $unit,
            'sub_unit' => $subUnit,
            'sale_price' => $data['sale_price'],
        ]);

        return back()->with('success', "Yeni ürün ({$data['code']} - {$data['name']}) eklendi.");
    }

    public function transfer(Request $request, UnitConversionService $unitService)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'from_warehouse_id' => 'required|exists:warehouses,id|different:to_warehouse_id',
            'to_warehouse_id' => 'required|exists:warehouses,id',
            'quantity' => 'required|numeric|min:0.001',
            'unit' => 'nullable|string|max:30',
            'description' => 'nullable|string|max:255',
        ]);

        $product = DB::table('products')->where('id', $data['product_id'])->firstOrFail();
        $selectedUnit = trim((string) ($data['unit'] ?? $product->unit));

        try {
            $baseQty = $unitService->toBaseQuantity((float) $data['quantity'], $selectedUnit, $product);
        } catch (\InvalidArgumentException $e) {
            return $request->wantsJson() ? response()->json(['message' => $e->getMessage()], 422) : back()->withErrors(['unit' => $e->getMessage()]);
        }

        $currentStock = round((float) DB::table('stock_movements')
            ->where('product_id', $data['product_id'])
            ->where('warehouse_id', $data['from_warehouse_id'])
            ->sum('quantity'), 3);

        if ($currentStock + 0.0001 < $baseQty) {
            $err = 'Kaynak depoda yetersiz stok! Mevcut: ' . $unitService->formatDualQuantity($currentStock, $product) . ', İstenen: ' . $unitService->formatDualQuantity($baseQty, $product);
            return $request->wantsJson() ? response()->json(['message' => $err], 422) : back()->withErrors(['quantity' => $err]);
        }

        $unitNote = ($selectedUnit !== '' && mb_strtolower($selectedUnit) !== mb_strtolower($product->unit))
            ? " ({$data['quantity']} {$selectedUnit} = " . $unitService->formatNumber($baseQty) . " {$product->unit})"
            : '';

        DB::transaction(function () use ($data, $baseQty, $unitNote, $product) {
            $now = now();
            $outId = DB::table('stock_movements')->insertGetId([
                'product_id' => $data['product_id'],
                'warehouse_id' => $data['from_warehouse_id'],
                'type' => 'transfer_out',
                'quantity' => -$baseQty,
                'reference_type' => 'Transfer',
                'description' => ($data['description'] ?: 'Depolar arası transfer çıkışı') . $unitNote,
                'created_by' => Auth::id(),
                'movement_date' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('stock_movements')->insert([
                'product_id' => $data['product_id'],
                'warehouse_id' => $data['to_warehouse_id'],
                'type' => 'transfer_in',
                'quantity' => $baseQty,
                'reference_type' => 'Transfer',
                'reference_id' => $outId,
                'description' => ($data['description'] ?: 'Depolar arası transfer girişi') . $unitNote,
                'created_by' => Auth::id(),
                'movement_date' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            AuditLogService::record('transfer', 'StockMovement', $outId, null, [
                'product_code' => $product->code,
                'from_warehouse_id' => $data['from_warehouse_id'],
                'to_warehouse_id' => $data['to_warehouse_id'],
                'base_quantity' => $baseQty,
                'unit' => $product->unit,
            ]);
        });

        $msg = 'Depolar arası stok transferi kaydedildi: ' . $unitService->formatDualQuantity($baseQty, $product);
        return $request->wantsJson() ? response()->json(['status' => 'ok', 'message' => $msg]) : back()->with('success', $msg);
    }

    public function adjust(Request $request, UnitConversionService $unitService)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'type' => 'required|in:purchase,adjustment_in,adjustment_out',
            'quantity' => 'required|numeric|min:0.001',
            'unit' => 'nullable|string|max:30',
            'description' => 'nullable|string|max:255',
        ]);

        $product = DB::table('products')->where('id', $data['product_id'])->firstOrFail();
        $selectedUnit = trim((string) ($data['unit'] ?? $product->unit));

        try {
            $baseQty = $unitService->toBaseQuantity((float) $data['quantity'], $selectedUnit, $product);
        } catch (\InvalidArgumentException $e) {
            return $request->wantsJson() ? response()->json(['message' => $e->getMessage()], 422) : back()->withErrors(['unit' => $e->getMessage()]);
        }

        $signedQty = $data['type'] === 'adjustment_out' ? -$baseQty : $baseQty;
        $dbType = $data['type'] === 'purchase' ? 'purchase' : 'adjustment';

        if ($signedQty < 0) {
            $currentStock = round((float) DB::table('stock_movements')
                ->where('product_id', $data['product_id'])
                ->where('warehouse_id', $data['warehouse_id'])
                ->sum('quantity'), 3);
            if ($currentStock + 0.0001 < abs($signedQty)) {
                $err = 'Depoda düşülecek kadar stok yok! Mevcut: ' . $unitService->formatDualQuantity($currentStock, $product);
                return $request->wantsJson() ? response()->json(['message' => $err], 422) : back()->withErrors(['quantity' => $err]);
            }
        }

        $unitNote = ($selectedUnit !== '' && mb_strtolower($selectedUnit) !== mb_strtolower($product->unit))
            ? " ({$data['quantity']} {$selectedUnit} = " . $unitService->formatNumber($baseQty) . " {$product->unit})"
            : '';

        $movId = DB::table('stock_movements')->insertGetId([
            'product_id' => $data['product_id'],
            'warehouse_id' => $data['warehouse_id'],
            'type' => $dbType,
            'quantity' => $signedQty,
            'reference_type' => $dbType === 'purchase' ? 'Purchase' : 'Adjustment',
            'description' => ($data['description'] ?: ($dbType === 'purchase' ? 'Mal Alım Girişi' : 'Sayım Düzeltmesi')) . $unitNote,
            'created_by' => Auth::id(),
            'movement_date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AuditLogService::record('created', 'StockMovement', $movId, null, [
            'product_code' => $product->code,
            'warehouse_id' => $data['warehouse_id'],
            'type' => $dbType,
            'quantity' => $signedQty,
            'unit' => $product->unit,
        ]);

        $msg = 'Stok hareketi kaydedildi: ' . ($signedQty >= 0 ? '+' : '-') . $unitService->formatDualQuantity(abs($signedQty), $product);
        return $request->wantsJson() ? response()->json(['status' => 'ok', 'message' => $msg]) : back()->with('success', $msg);
    }

    public function movements(int $id, UnitConversionService $unitService)
    {
        $product = DB::table('products')->where('id', $id)->firstOrFail();
        $movements = DB::table('stock_movements')
            ->join('warehouses', 'stock_movements.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('users', 'stock_movements.created_by', '=', 'users.id')
            ->where('stock_movements.product_id', $id)
            ->select('stock_movements.*', 'warehouses.name as warehouse_name', 'warehouses.code as warehouse_code', 'users.name as user_name')
            ->orderBy('stock_movements.movement_date')
            ->orderBy('stock_movements.id')
            ->get();

        return view('products.movements', compact('product', 'movements', 'unitService'));
    }
}
