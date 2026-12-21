<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use App\Services\OrderCalculationService;
use App\Services\UnitConversionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TradeController extends Controller
{
    public function index(UnitConversionService $unitService)
    {
        $orders = DB::table('orders')
            ->join('accounts', 'orders.account_id', '=', 'accounts.id')
            ->join('warehouses', 'orders.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('users as creator', 'orders.created_by', '=', 'creator.id')
            ->select(
                'orders.*',
                'accounts.name as account_name',
                'accounts.code as account_code',
                'warehouses.name as warehouse_name',
                'creator.name as creator_name'
            )
            ->orderByDesc('orders.id')
            ->limit(100)
            ->get();

        $orderItemsByOrder = DB::table('order_items')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->whereIn('order_items.order_id', $orders->pluck('id'))
            ->select(
                'order_items.*',
                'products.code as product_code',
                'products.name as product_name',
                'products.unit',
                'products.sub_unit',
                'products.conversion_rate',
                'products.conversion_direction'
            )
            ->get()
            ->groupBy('order_id');

        $waybills = DB::table('waybills')
            ->join('orders', 'waybills.order_id', '=', 'orders.id')
            ->join('accounts', 'orders.account_id', '=', 'accounts.id')
            ->select('waybills.*', 'orders.order_no', 'accounts.name as account_name')
            ->orderByDesc('waybills.id')
            ->limit(100)
            ->get();

        $invoices = DB::table('invoices')
            ->join('accounts', 'invoices.account_id', '=', 'accounts.id')
            ->select('invoices.*', 'accounts.name as account_name')
            ->orderByDesc('invoices.id')
            ->limit(100)
            ->get();

        $collections = DB::table('collections')
            ->join('accounts', 'collections.account_id', '=', 'accounts.id')
            ->select('collections.*', 'accounts.name as account_name', 'accounts.code as account_code')
            ->orderByDesc('collections.id')
            ->limit(100)
            ->get();

        $balances = DB::table('account_transactions')
            ->select('account_id', DB::raw('COALESCE(SUM(debit - credit), 0) as balance'))
            ->groupBy('account_id')
            ->pluck('balance', 'account_id');

        $customers = DB::table('accounts')
            ->where('type', 'customer')
            ->orderBy('name')
            ->get()
            ->map(function ($c) use ($balances) {
                $c->current_balance = round((float) ($balances[$c->id] ?? 0), 2);
                return $c;
            });

        $warehouses = DB::table('warehouses')->orderBy('id')->get();
        $stockByProductWarehouse = DB::table('stock_movements')
            ->select('product_id', 'warehouse_id', DB::raw('COALESCE(SUM(quantity), 0) as qty'))
            ->groupBy('product_id', 'warehouse_id')
            ->get()
            ->groupBy('product_id');

        $products = DB::table('products')->where('is_active', true)->orderBy('name')->get()->map(function ($p) use ($stockByProductWarehouse, $unitService) {
            $whStocks = [];
            foreach ($stockByProductWarehouse->get($p->id, collect()) as $row) {
                $whStocks[(string) $row->warehouse_id] = round((float) $row->qty, 3);
            }
            $p->warehouse_stocks = $whStocks;
            $p->unit_relation = $unitService->formatRelation($p);
            return $p;
        });

        return view('trade.index', compact(
            'orders',
            'orderItemsByOrder',
            'waybills',
            'invoices',
            'collections',
            'customers',
            'products',
            'warehouses',
            'unitService'
        ));
    }

    public function storeOrder(Request $request, OrderCalculationService $calcService, UnitConversionService $unitService)
    {
        // Offline sipariş senkronizasyonunda aynı siparişin iki kez oluşmasını engelle (Idempotency)
        if ($request->filled('client_uuid')) {
            $existingOrder = DB::table('orders')->where('client_uuid', $request->input('client_uuid'))->first();
            if ($existingOrder) {
                $dupMsg = "Bu sipariş ({$existingOrder->order_no}) zaten sisteme aktarılmış (mükerrer kayıt engellendi).";
                if ($request->wantsJson()) {
                    return response()->json([
                        'status' => 'already_synced',
                        'order_id' => $existingOrder->id,
                        'order_no' => $existingOrder->order_no,
                        'message' => $dupMsg,
                    ], 200);
                }

                return back()->with('success', $dupMsg);
            }
        }

        $data = $request->validate([
            'account_id' => 'required|exists:accounts,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'general_discount_rate' => 'nullable|numeric|min:0|max:100',
            'notes' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.unit' => 'nullable|string|max:30',
            'items.*.discount_rate' => 'nullable|numeric|min:0|max:100',
        ]);

        $account = DB::table('accounts')->where('id', $data['account_id'])->first();
        if ($account->is_blocked) {
            $errMsg = "Bu cari hesap bloke edilmiştir ({$account->notes}). Sipariş açılamaz!";
            if ($request->wantsJson()) {
                return response()->json(['message' => $errMsg, 'errors' => ['account_id' => [$errMsg]]], 422);
            }
            return back()->withErrors(['account_id' => $errMsg])->withInput();
        }

        // Ürünlerin güncel satış fiyatı, KDV oranı ve seçilen birime göre ana birim miktarını hesapla
        $itemsForCalc = [];
        try {
            foreach ($data['items'] as $row) {
                $product = DB::table('products')->where('id', $row['product_id'])->first();
                if (isset($product->is_active) && !$product->is_active) {
                    throw new \InvalidArgumentException("'{$product->name}' ürünü satıştan kaldırıldığı (pasif) için siparişe eklenemez!");
                }
                $enteredQty = (float) $row['quantity'];
                $enteredUnit = trim((string) ($row['unit'] ?? $product->unit));
                $baseQty = $unitService->toBaseQuantity($enteredQty, $enteredUnit, $product);

                $itemsForCalc[] = [
                    'product_id' => $product->id,
                    'quantity' => $baseQty,
                    'entered_unit' => $enteredUnit !== '' ? $enteredUnit : $product->unit,
                    'entered_quantity' => $enteredQty,
                    'unit_price' => (float) $product->sale_price,
                    'discount_rate' => (float) ($row['discount_rate'] ?? 0),
                    'vat_rate' => (int) $product->vat_rate,
                ];
            }
        } catch (\InvalidArgumentException $e) {
            if ($request->wantsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }
            return back()->withErrors(['items' => $e->getMessage()])->withInput();
        }

        $result = $calcService->calculate($itemsForCalc, (float) ($data['general_discount_rate'] ?? 0));

        // Risk Limiti Kontrolü: Mevcut bakiye + yeni sipariş > risk limiti ise PATRON ONAYINA düşür!
        $currentBalance = (float) DB::table('account_transactions')
            ->where('account_id', $account->id)
            ->sum(DB::raw('debit - credit'));

        $needsApproval = false;
        if (!$account->is_unlimited_risk && $account->risk_limit !== null) {
            if (($currentBalance + $result['grand_total']) > (float) $account->risk_limit) {
                $needsApproval = true;
            }
        }

        try {
            $createdOrder = DB::transaction(function () use ($data, $result, $needsApproval, $request) {
                $nextSeq = ((int) DB::table('orders')->max('id')) + 1;
                $orderNo = 'SIP-' . now()->format('Y') . '-' . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

                $orderId = DB::table('orders')->insertGetId([
                    'client_uuid' => $request->input('client_uuid') ?: null,
                    'order_no' => $orderNo,
                    'account_id' => $data['account_id'],
                    'warehouse_id' => $data['warehouse_id'],
                    'created_by' => Auth::id(),
                    'status' => $needsApproval ? 'pending_approval' : 'approved',
                    'general_discount_rate' => $data['general_discount_rate'] ?? 0,
                    'subtotal' => $result['subtotal'],
                    'discount_total' => $result['discount_total'],
                    'vat_total' => $result['vat_total'],
                    'grand_total' => $result['grand_total'],
                    'notes' => $data['notes'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($result['lines'] as $line) {
                    DB::table('order_items')->insert([
                        'order_id' => $orderId,
                        'product_id' => $line['product_id'],
                        'quantity' => $line['quantity'],
                        'entered_unit' => $line['entered_unit'],
                        'entered_quantity' => $line['entered_quantity'],
                        'shipped_quantity' => 0,
                        'unit_price' => $line['unit_price'],
                        'discount_rate' => $line['discount_rate'],
                        'vat_rate' => $line['vat_rate'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                AuditLogService::record('created', 'Order', $orderId, null, [
                    'order_no' => $orderNo,
                    'account_id' => $data['account_id'],
                    'status' => $needsApproval ? 'pending_approval' : 'approved',
                    'grand_total' => $result['grand_total'],
                    'line_count' => count($result['lines']),
                ]);

                return ['id' => $orderId, 'order_no' => $orderNo];
            });
        } catch (\Illuminate\Database\QueryException $e) {
            if ($request->filled('client_uuid')) {
                $existingOrder = DB::table('orders')->where('client_uuid', $request->input('client_uuid'))->first();
                if ($existingOrder) {
                    $dupMsg = "Bu sipariş ({$existingOrder->order_no}) zaten sisteme aktarılmış (mükerrer kayıt engellendi).";
                    if ($request->wantsJson()) {
                        return response()->json([
                            'status' => 'already_synced',
                            'order_id' => $existingOrder->id,
                            'order_no' => $existingOrder->order_no,
                            'message' => $dupMsg,
                        ], 200);
                    }
                    return back()->with('success', $dupMsg);
                }
            }
            throw $e;
        }

        $msg = $needsApproval
            ? "Müşteri risk limiti aşıldığı için sipariş ({$createdOrder['order_no']}) PATRON ONAYINA düşürüldü!"
            : "Sipariş ({$createdOrder['order_no']}) onaylandı ve sevkiyata hazır hale getirildi.";

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'synced',
                'order_id' => $createdOrder['id'],
                'order_no' => $createdOrder['order_no'],
                'needs_approval' => $needsApproval,
                'grand_total' => $result['grand_total'],
                'message' => $msg,
            ], 201);
        }

        return back()->with('success', $msg);
    }

    public function approveOrder(int $id)
    {
        $order = DB::table('orders')->where('id', $id)->firstOrFail();
        if ($order->status !== 'pending_approval') {
            $err = 'Yalnızca patron onayı bekleyen siparişler onaylanabilir.';
            return request()->wantsJson() ? response()->json(['message' => $err], 422) : back()->withErrors(['order' => $err]);
        }

        DB::table('orders')->where('id', $id)->update([
            'status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'updated_at' => now(),
        ]);

        AuditLogService::record('approved', 'Order', $id, ['status' => $order->status], ['status' => 'approved', 'order_no' => $order->order_no]);

        $msg = "Sipariş ({$order->order_no}) Patron tarafından onaylandı.";
        return request()->wantsJson() ? response()->json(['status' => 'ok', 'message' => $msg]) : back()->with('success', $msg);
    }

    public function rejectOrder(Request $request, int $id)
    {
        $order = DB::table('orders')->where('id', $id)->firstOrFail();
        if ($order->status !== 'pending_approval') {
            $err = 'Yalnızca patron onayı bekleyen siparişler reddedilebilir.';
            return $request->wantsJson() ? response()->json(['message' => $err], 422) : back()->withErrors(['order' => $err]);
        }

        $reason = trim((string) $request->input('rejection_reason', 'Risk limiti aşımı nedeniyle Patron tarafından reddedildi.'));

        DB::table('orders')->where('id', $id)->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'updated_at' => now(),
        ]);

        AuditLogService::record('rejected', 'Order', $id, ['status' => $order->status], [
            'status' => 'rejected',
            'order_no' => $order->order_no,
            'rejection_reason' => $reason,
        ]);

        $msg = "Sipariş ({$order->order_no}) reddedildi.";
        return $request->wantsJson() ? response()->json(['status' => 'ok', 'message' => $msg]) : back()->with('success', $msg);
    }

    public function shipOrder(Request $request, int $id, UnitConversionService $unitService)
    {
        $order = DB::table('orders')->where('id', $id)->firstOrFail();
        if (!in_array($order->status, ['approved', 'partially_shipped'], true)) {
            $err = 'Bu sipariş sevk edilebilir durumda değil (Patron onayı bekliyor veya reddedilmiş olabilir).';
            return $request->wantsJson() ? response()->json(['message' => $err], 422) : back()->withErrors(['order' => $err]);
        }

        $shipQuantities = $request->input('ship_qty', []);
        $shipUnits = $request->input('ship_unit', []);

        try {
            $waybillNo = DB::transaction(function () use ($order, $shipQuantities, $shipUnits, $unitService) {
                $items = DB::table('order_items')
                    ->join('products', 'order_items.product_id', '=', 'products.id')
                    ->where('order_items.order_id', $order->id)
                    ->select('order_items.*', 'products.name as product_name', 'products.unit', 'products.sub_unit', 'products.conversion_rate', 'products.conversion_direction')
                    ->get();

                $hasAnyShipment = false;
                $nextSeq = ((int) DB::table('waybills')->max('id')) + 1;
                $waybillNo = 'IRS-' . now()->format('Y') . '-' . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

                $waybillId = DB::table('waybills')->insertGetId([
                    'waybill_no' => $waybillNo,
                    'order_id' => $order->id,
                    'warehouse_id' => $order->warehouse_id,
                    'created_by' => Auth::id(),
                    'shipment_date' => now()->toDateString(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($items as $item) {
                    $rawQty = (float) ($shipQuantities[$item->id] ?? 0);
                    if ($rawQty <= 0) {
                        continue;
                    }

                    $selectedUnit = $shipUnits[$item->id] ?? $item->unit;
                    $productObj = (object) [
                        'name' => $item->product_name,
                        'unit' => $item->unit,
                        'sub_unit' => $item->sub_unit,
                        'conversion_rate' => $item->conversion_rate,
                        'conversion_direction' => $item->conversion_direction,
                    ];

                    $qtyToShip = $unitService->toBaseQuantity($rawQty, $selectedUnit, $productObj);
                    $remaining = round((float) $item->quantity - (float) $item->shipped_quantity, 3);

                    if ($qtyToShip > $remaining + 0.001) {
                        throw new \RuntimeException("{$item->product_name} için sevk miktarı (" . $unitService->formatDualQuantity($qtyToShip, $productObj) . ") kalan miktardan (" . $unitService->formatDualQuantity($remaining, $productObj) . ") fazla olamaz!");
                    }

                    $availableStock = round((float) DB::table('stock_movements')
                        ->where('product_id', $item->product_id)
                        ->where('warehouse_id', $order->warehouse_id)
                        ->sum('quantity'), 3);

                    if ($availableStock + 0.0001 < $qtyToShip) {
                        throw new \RuntimeException("{$item->product_name} için depoda yetersiz stok! Mevcut: " . $unitService->formatDualQuantity($availableStock, $productObj) . ", İstenen: " . $unitService->formatDualQuantity($qtyToShip, $productObj));
                    }

                    $hasAnyShipment = true;

                    DB::table('waybill_items')->insert([
                        'waybill_id' => $waybillId,
                        'order_item_id' => $item->id,
                        'product_id' => $item->product_id,
                        'quantity' => $qtyToShip,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    DB::table('order_items')->where('id', $item->id)->update([
                        'shipped_quantity' => round((float) $item->shipped_quantity + $qtyToShip, 3),
                        'updated_at' => now(),
                    ]);

                    DB::table('stock_movements')->insert([
                        'product_id' => $item->product_id,
                        'warehouse_id' => $order->warehouse_id,
                        'type' => 'sale',
                        'quantity' => -$qtyToShip,
                        'reference_type' => 'Waybill',
                        'reference_id' => $waybillId,
                        'description' => "İrsaliye sevkiyatı ({$waybillNo} / {$order->order_no})",
                        'created_by' => Auth::id(),
                        'movement_date' => now(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                if (!$hasAnyShipment) {
                    throw new \RuntimeException('Sevk edilecek en az bir kalem için miktar girmelisiniz.');
                }

                $unshippedCount = DB::table('order_items')
                    ->where('order_id', $order->id)
                    ->whereRaw('shipped_quantity < quantity - 0.0005')
                    ->count();

                $newStatus = $unshippedCount === 0 ? 'completed' : 'partially_shipped';

                DB::table('orders')->where('id', $order->id)->update([
                    'status' => $newStatus,
                    'updated_at' => now(),
                ]);

                AuditLogService::record('created', 'Waybill', $waybillId, null, [
                    'waybill_no' => $waybillNo,
                    'order_no' => $order->order_no,
                    'order_status' => $newStatus,
                ]);

                return $waybillNo;
            });
        } catch (\RuntimeException|\InvalidArgumentException $e) {
            return $request->wantsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->withErrors(['order' => $e->getMessage()]);
        }

        $msg = "İrsaliye ({$waybillNo}) oluşturuldu ve stoktan düşüldü.";
        return $request->wantsJson() ? response()->json(['status' => 'ok', 'waybill_no' => $waybillNo, 'message' => $msg]) : back()->with('success', $msg);
    }

    public function createInvoiceFromWaybill(int $waybillId, OrderCalculationService $calcService)
    {
        $waybill = DB::table('waybills')->where('id', $waybillId)->firstOrFail();
        if ($waybill->is_invoiced) {
            $err = 'Bu irsaliye zaten faturalandırılmış.';
            return request()->wantsJson() ? response()->json(['message' => $err], 422) : back()->withErrors(['waybill' => $err]);
        }

        $order = DB::table('orders')->where('id', $waybill->order_id)->first();
        $wItems = DB::table('waybill_items')
            ->join('order_items', 'waybill_items.order_item_id', '=', 'order_items.id')
            ->where('waybill_items.waybill_id', $waybill->id)
            ->select('waybill_items.product_id', 'waybill_items.quantity', 'order_items.unit_price', 'order_items.discount_rate', 'order_items.vat_rate')
            ->get();

        $calcLines = $wItems->map(fn ($i) => (array) $i)->toArray();
        $totals = $calcService->calculate($calcLines, (float) $order->general_discount_rate);

        $invoiceNo = DB::transaction(function () use ($waybill, $order, $totals) {
            $nextSeq = ((int) DB::table('invoices')->max('id')) + 1;
            $invoiceNo = 'GIB' . now()->format('Y') . str_pad((string) $nextSeq, 9, '0', STR_PAD_LEFT);
            $ettnUuid = (string) Str::uuid();

            $invoiceId = DB::table('invoices')->insertGetId([
                'invoice_no' => $invoiceNo,
                'ettn_uuid' => $ettnUuid,
                'order_id' => $order->id,
                'waybill_id' => $waybill->id,
                'account_id' => $order->account_id,
                'general_discount_rate' => $order->general_discount_rate,
                'subtotal' => $totals['subtotal'],
                'discount_total' => $totals['discount_total'],
                'vat_total' => $totals['vat_total'],
                'grand_total' => $totals['grand_total'],
                'currency' => 'TRY',
                'exchange_rate' => 1.0000,
                'invoice_date' => now()->toDateString(),
                'due_date' => now()->addDays(30)->toDateString(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('waybills')->where('id', $waybill->id)->update(['is_invoiced' => true, 'updated_at' => now()]);

            // Müşterinin cari hesabını borçlandır!
            DB::table('account_transactions')->insert([
                'account_id' => $order->account_id,
                'type' => 'invoice',
                'document_no' => $invoiceNo,
                'debit' => $totals['grand_total'],
                'credit' => 0,
                'currency' => 'TRY',
                'exchange_rate' => 1.0000,
                'transaction_date' => now()->toDateString(),
                'due_date' => now()->addDays(30)->toDateString(),
                'description' => "Satış Faturası ({$waybill->waybill_no})",
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            AuditLogService::record('created', 'Invoice', $invoiceId, null, [
                'invoice_no' => $invoiceNo,
                'waybill_no' => $waybill->waybill_no,
                'account_id' => $order->account_id,
                'grand_total' => $totals['grand_total'],
            ]);

            return $invoiceNo;
        });

        $msg = "Fatura ({$invoiceNo}) kesildi ve müşteri cari hesabı borçlandırıldı.";
        return request()->wantsJson() ? response()->json(['status' => 'ok', 'invoice_no' => $invoiceNo, 'message' => $msg]) : back()->with('success', $msg);
    }

    public function downloadUblXml(int $invoiceId, OrderCalculationService $calcService, UnitConversionService $unitService)
    {
        $invoice = DB::table('invoices')->where('id', $invoiceId)->firstOrFail();
        $order = DB::table('orders')->where('id', $invoice->order_id)->first();
        $account = DB::table('accounts')->where('id', $invoice->account_id)->first();

        $rawItems = DB::table('waybill_items')
            ->join('order_items', 'waybill_items.order_item_id', '=', 'order_items.id')
            ->join('products', 'waybill_items.product_id', '=', 'products.id')
            ->where('waybill_items.waybill_id', $invoice->waybill_id)
            ->select(
                'products.id as product_id',
                'products.name',
                'products.code',
                'products.unit',
                'waybill_items.quantity',
                'order_items.unit_price',
                'order_items.discount_rate',
                'order_items.vat_rate'
            )
            ->get()
            ->map(fn ($i) => (array) $i)
            ->toArray();

        $generalDiscountRate = (float) ($invoice->general_discount_rate ?? ($order->general_discount_rate ?? 0));
        $calc = $calcService->calculate($rawItems, $generalDiscountRate);

        $ettnUuid = $invoice->ettn_uuid ?: (string) Str::uuid();
        if (!$invoice->ettn_uuid) {
            DB::table('invoices')->where('id', $invoice->id)->update(['ettn_uuid' => $ettnUuid]);
        }

        $xml = view('trade.ubl_xml', [
            'invoice' => $invoice,
            'ettnUuid' => $ettnUuid,
            'account' => $account,
            'calc' => $calc,
            'unitService' => $unitService,
        ])->render();

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$invoice->invoice_no}.xml\"",
        ]);
    }

    public function storeCollection(Request $request)
    {
        $data = $request->validate([
            'account_id' => 'required|exists:accounts,id',
            'method' => 'required|in:cash,bank_transfer,credit_card,check',
            'amount' => 'required|numeric|min:0.01',
            'collection_date' => 'required|date',
            'check_due_date' => 'nullable|required_if:method,check|date',
            'check_bank_no' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:255',
        ]);

        $receiptNo = DB::transaction(function () use ($data) {
            $nextSeq = ((int) DB::table('collections')->max('id')) + 1;
            $receiptNo = 'TAH-' . now()->format('Y') . '-' . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

            $collectionId = DB::table('collections')->insertGetId([
                'receipt_no' => $receiptNo,
                'account_id' => $data['account_id'],
                'method' => $data['method'],
                'amount' => $data['amount'],
                'collection_date' => $data['collection_date'],
                'check_due_date' => $data['method'] === 'check' ? $data['check_due_date'] : null,
                'check_bank_no' => $data['check_bank_no'] ?? null,
                'description' => $data['description'] ?? null,
                'created_by' => Auth::id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $methodLabels = [
                'cash' => 'Nakit',
                'bank_transfer' => 'Havale/EFT',
                'credit_card' => 'Kredi Kartı',
                'check' => 'Çek',
            ];

            DB::table('account_transactions')->insert([
                'account_id' => $data['account_id'],
                'type' => 'collection',
                'document_no' => $receiptNo,
                'debit' => 0,
                'credit' => $data['amount'],
                'currency' => 'TRY',
                'exchange_rate' => 1.0000,
                'transaction_date' => $data['collection_date'],
                'due_date' => $data['method'] === 'check' ? $data['check_due_date'] : $data['collection_date'],
                'description' => trim("Tahsilat ({$methodLabels[$data['method']]}) " . ($data['check_bank_no'] ?? '') . ' ' . ($data['description'] ?? '')),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            AuditLogService::record('created', 'Collection', $collectionId, null, [
                'receipt_no' => $receiptNo,
                'account_id' => $data['account_id'],
                'method' => $data['method'],
                'amount' => $data['amount'],
                'check_due_date' => $data['method'] === 'check' ? $data['check_due_date'] : null,
            ]);

            return $receiptNo;
        });

        $msg = "Tahsilat ({$receiptNo}) kaydedildi ve müşteri bakiyesinden düşüldü.";
        return $request->wantsJson() ? response()->json(['status' => 'ok', 'receipt_no' => $receiptNo, 'message' => $msg]) : back()->with('success', $msg);
    }
}
