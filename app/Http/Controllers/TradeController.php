<?php

namespace App\Http\Controllers;

use App\Services\OrderCalculationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TradeController extends Controller
{
    public function index()
    {
        $orders = DB::table('orders')
            ->join('accounts', 'orders.account_id', '=', 'accounts.id')
            ->join('warehouses', 'orders.warehouse_id', '=', 'warehouses.id')
            ->select('orders.*', 'accounts.name as account_name', 'warehouses.name as warehouse_name')
            ->orderByDesc('orders.id')
            ->get();

        $waybills = DB::table('waybills')
            ->join('orders', 'waybills.order_id', '=', 'orders.id')
            ->join('accounts', 'orders.account_id', '=', 'accounts.id')
            ->select('waybills.*', 'orders.order_no', 'accounts.name as account_name')
            ->orderByDesc('waybills.id')
            ->get();

        $invoices = DB::table('invoices')
            ->join('accounts', 'invoices.account_id', '=', 'accounts.id')
            ->select('invoices.*', 'accounts.name as account_name')
            ->orderByDesc('invoices.id')
            ->get();

        $collections = DB::table('collections')
            ->join('accounts', 'collections.account_id', '=', 'accounts.id')
            ->select('collections.*', 'accounts.name as account_name')
            ->orderByDesc('collections.id')
            ->get();

        $customers = DB::table('accounts')->where('type', 'customer')->orderBy('name')->get();
        $products = DB::table('products')->orderBy('name')->get();
        $warehouses = DB::table('warehouses')->get();

        return view('trade.index', compact('orders', 'waybills', 'invoices', 'collections', 'customers', 'products', 'warehouses'));
    }

    public function storeOrder(Request $request, OrderCalculationService $calcService)
    {
        // Offline sipariş senkronizasyonunda aynı siparişin iki kez oluşmasını engelle (Idempotency)
if ($request->filled('client_uuid')) {
    $existingOrder = DB::table('orders')->where('client_uuid', $request->input('client_uuid'))->first();
    if ($existingOrder) {
        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'already_synced',
                'order_no' => $existingOrder->order_no,
            ]);
        }
        $msg = $needsApproval
            ? 'Müşteri risk limiti aşıldığı için sipariş PATRON ONAYINA düşürüldü!'
            : 'Sipariş onaylandı ve sevkiyata hazır hale getirildi.';

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'synced',
                'message' => $msg,
            ]);
        }

        return back()->with('success', $msg);
    }
}
        $data = $request->validate([
            'account_id' => 'required|exists:accounts,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'general_discount_rate' => 'nullable|numeric|min:0|max:100',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.discount_rate' => 'nullable|numeric|min:0|max:100',
        ]);

        $account = DB::table('accounts')->where('id', $data['account_id'])->first();
        if ($account->is_blocked) {
            return back()->withErrors(['account_id' => "Bu cari hesap bloke edilmiştir ({$account->notes}). Sipariş açılamaz!"]);
        }

        // Ürünlerin güncel satış fiyatı ve KDV oranını veritabanından çek
        $itemsForCalc = [];
        foreach ($data['items'] as $row) {
            $product = DB::table('products')->where('id', $row['product_id'])->first();
            $itemsForCalc[] = [
                'product_id' => $product->id,
                'quantity' => $row['quantity'],
                'unit_price' => $product->sale_price,
                'discount_rate' => $row['discount_rate'] ?? 0,
                'vat_rate' => $product->vat_rate,
            ];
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

        DB::transaction(function () use ($data, $result, $needsApproval,$request) {
            $orderId = DB::table('orders')->insertGetId([
                'client_uuid' => $request->input('client_uuid'),
                'order_no' => 'SIP-' . now()->format('Y') . '-' . str_pad((string) (DB::table('orders')->count() + 1), 4, '0', STR_PAD_LEFT),
                'account_id' => $data['account_id'],
                'warehouse_id' => $data['warehouse_id'],
                'created_by' => Auth::id(),
                'status' => $needsApproval ? 'pending_approval' : 'approved',
                'general_discount_rate' => $data['general_discount_rate'] ?? 0,
                'subtotal' => $result['subtotal'],
                'discount_total' => $result['discount_total'],
                'vat_total' => $result['vat_total'],
                'grand_total' => $result['grand_total'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($result['lines'] as $line) {
                DB::table('order_items')->insert([
                    'order_id' => $orderId,
                    'product_id' => $line['product_id'],
                    'quantity' => $line['quantity'],
                    'shipped_quantity' => 0,
                    'unit_price' => $line['unit_price'],
                    'discount_rate' => $line['discount_rate'],
                    'vat_rate' => $line['vat_rate'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        $msg = $needsApproval
            ? 'Müşteri risk limiti aşıldığı için sipariş PATRON ONAYINA düşürüldü!'
            : 'Sipariş onaylandı ve sevkiyata hazır hale getirildi.';

        return back()->with('success', $msg);
    }

    public function approveOrder(int $id)
    {
        DB::table('orders')->where('id', $id)->update(['status' => 'approved', 'updated_at' => now()]);
        return back()->with('success', 'Sipariş Patron tarafından onaylandı.');
    }

    public function shipOrder(Request $request, int $id)
    {
        $order = DB::table('orders')->where('id', $id)->firstOrFail();
        if (!in_array($order->status, ['approved', 'partially_shipped'])) {
            return back()->withErrors(['order' => 'Bu sipariş sevk edilebilir durumda değil (Patron onayı bekliyor olabilir).']);
        }

        $shipQuantities = $request->input('ship_qty', []);

        DB::transaction(function () use ($order, $shipQuantities) {
            $items = DB::table('order_items')->where('order_id', $order->id)->get();
            $hasAnyShipment = false;

            $waybillId = DB::table('waybills')->insertGetId([
                'waybill_no' => 'IRS-' . now()->format('Y') . '-' . str_pad((string) (DB::table('waybills')->count() + 1), 4, '0', STR_PAD_LEFT),
                'order_id' => $order->id,
                'warehouse_id' => $order->warehouse_id,
                'created_by' => Auth::id(),
                'shipment_date' => now()->toDateString(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($items as $item) {
                $qtyToShip = (float) ($shipQuantities[$item->id] ?? 0);
                $remaining = (float) ($item->quantity - $item->shipped_quantity);

                if ($qtyToShip <= 0) continue;
                if ($qtyToShip > $remaining) {
                    throw new \RuntimeException("Sevk miktarı kalan sipariş miktarından ({$remaining}) fazla olamaz!");
                }

                // Depoda yeterli stok var mı kontrol et
                $availableStock = (float) DB::table('stock_movements')
                    ->where('product_id', $item->product_id)
                    ->where('warehouse_id', $order->warehouse_id)
                    ->sum('quantity');

                if ($availableStock < $qtyToShip) {
                    throw new \RuntimeException("Depoda yetersiz stok! Mevcut stok: {$availableStock}");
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

                DB::table('order_items')->where('id', $item->id)->increment('shipped_quantity', $qtyToShip);

                // Depodan stok düş
                DB::table('stock_movements')->insert([
                    'product_id' => $item->product_id,
                    'warehouse_id' => $order->warehouse_id,
                    'type' => 'sale',
                    'quantity' => -$qtyToShip,
                    'reference_type' => 'Waybill',
                    'reference_id' => $waybillId,
                    'description' => "İrsaliye sevkiyatı ({$order->order_no})",
                    'created_by' => Auth::id(),
                    'movement_date' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if (!$hasAnyShipment) {
                throw new \RuntimeException('Sevk edilecek en az bir kalem için miktar girmelisiniz.');
            }

            // Siparişin tamamı sevk edildi mi kontrol et
            $unshippedCount = DB::table('order_items')
                ->where('order_id', $order->id)
                ->whereRaw('shipped_quantity < quantity')
                ->count();

            DB::table('orders')->where('id', $order->id)->update([
                'status' => $unshippedCount === 0 ? 'completed' : 'partially_shipped',
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'İrsaliye oluşturuldu ve stoktan düşüldü.');
    }

    public function createInvoiceFromWaybill(int $waybillId, OrderCalculationService $calcService)
    {
        $waybill = DB::table('waybills')->where('id', $waybillId)->firstOrFail();
        if ($waybill->is_invoiced) {
            return back()->withErrors(['waybill' => 'Bu irsaliye zaten faturalandırılmış.']);
        }

        $order = DB::table('orders')->where('id', $waybill->order_id)->first();
        $wItems = DB::table('waybill_items')
            ->join('order_items', 'waybill_items.order_item_id', '=', 'order_items.id')
            ->where('waybill_items.waybill_id', $waybill->id)
            ->select('waybill_items.product_id', 'waybill_items.quantity', 'order_items.unit_price', 'order_items.discount_rate', 'order_items.vat_rate')
            ->get();

        $calcLines = $wItems->map(fn($i) => (array) $i)->toArray();
        $totals = $calcService->calculate($calcLines, (float) $order->general_discount_rate);

        DB::transaction(function () use ($waybill, $order, $totals) {
            $invoiceNo = 'GIB' . now()->format('Y') . str_pad((string) (DB::table('invoices')->count() + 1), 9, '0', STR_PAD_LEFT);

            DB::table('invoices')->insert([
                'invoice_no' => $invoiceNo,
                'order_id' => $order->id,
                'waybill_id' => $waybill->id,
                'account_id' => $order->account_id,
                'subtotal' => $totals['subtotal'],
                'discount_total' => $totals['discount_total'],
                'vat_total' => $totals['vat_total'],
                'grand_total' => $totals['grand_total'],
                'invoice_date' => now()->toDateString(),
                'due_date' => now()->addDays(30)->toDateString(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('waybills')->where('id', $waybill->id)->update(['is_invoiced' => true]);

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
        });

        return back()->with('success', 'Fatura kesildi ve müşteri cari hesabı borçlandırıldı.');
    }

    public function downloadUblXml(int $invoiceId)
    {
        $invoice = DB::table('invoices')->where('id', $invoiceId)->firstOrFail();
        $account = DB::table('accounts')->where('id', $invoice->account_id)->first();
        $items = DB::table('waybill_items')
            ->join('order_items', 'waybill_items.order_item_id', '=', 'order_items.id')
            ->join('products', 'waybill_items.product_id', '=', 'products.id')
            ->where('waybill_items.waybill_id', $invoice->waybill_id)
            ->select('products.name', 'products.code', 'waybill_items.quantity', 'order_items.unit_price', 'order_items.vat_rate')
            ->get();

        $xml = view('trade.ubl_xml', compact('invoice', 'account', 'items'))->render();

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

        DB::transaction(function () use ($data) {
            $receiptNo = 'TAH-' . now()->format('Y') . '-' . str_pad((string) (DB::table('collections')->count() + 1), 4, '0', STR_PAD_LEFT);

            DB::table('collections')->insert([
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

            // Müşteri carisini alacaklandır (borcunu düş)
            DB::table('account_transactions')->insert([
                'account_id' => $data['account_id'],
                'type' => 'collection',
                'document_no' => $receiptNo,
                'debit' => 0,
                'credit' => $data['amount'],
                'currency' => 'TRY',
                'exchange_rate' => 1.0000,
                'transaction_date' => $data['collection_date'],
                'due_date' => $data['check_due_date'] ?? $data['collection_date'],
                'description' => "Tahsilat ({$data['method']}) " . ($data['check_bank_no'] ?? ''),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Tahsilat kaydedildi ve müşteri bakiyesinden düşüldü.');
    }
}