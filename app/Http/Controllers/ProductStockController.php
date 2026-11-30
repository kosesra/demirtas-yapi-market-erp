<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProductStockController extends Controller
{
    public function index(Request $request)
    {
        $asOfDate = $request->input('date', now()->format('Y-m-d'));
        $merkezId = DB::table('warehouses')->where('code', 'MERKEZ')->value('id');
        $osbId = DB::table('warehouses')->where('code', 'OSB')->value('id');

        $query = DB::table('products')
            ->select(
                'products.*',
                DB::raw("(SELECT COALESCE(SUM(quantity), 0) FROM stock_movements WHERE product_id = products.id AND warehouse_id = {$merkezId} AND DATE(movement_date) <= '{$asOfDate}') as merkez_stock"),
                DB::raw("(SELECT COALESCE(SUM(quantity), 0) FROM stock_movements WHERE product_id = products.id AND warehouse_id = {$osbId} AND DATE(movement_date) <= '{$asOfDate}') as osb_stock")
            );

        if ($request->filled('search')) {
            $s = '%' . $request->search . '%';
            $query->where(fn($q) => $q->where('name', 'like', $s)->orWhere('code', 'like', $s)->orWhere('barcode', 'like', $s));
        }

        $products = $query->orderBy('code')->paginate(25)->withQueryString();
        $warehouses = DB::table('warehouses')->get();

        return view('products.index', compact('products', 'warehouses', 'asOfDate'));
    }

    public function transfer(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'from_warehouse_id' => 'required|exists:warehouses,id|different:to_warehouse_id',
            'to_warehouse_id' => 'required|exists:warehouses,id',
            'quantity' => 'required|numeric|min:0.001',
            'description' => 'nullable|string|max:255',
        ]);

        // Kaynak depoda yeterli stok var mı kontrol et
        $currentStock = DB::table('stock_movements')
            ->where('product_id', $data['product_id'])
            ->where('warehouse_id', $data['from_warehouse_id'])
            ->sum('quantity');

        if ($currentStock < $data['quantity']) {
            return back()->withErrors(['quantity' => "Kaynak depoda yetersiz stok! Mevcut: {$currentStock}"]);
        }

        DB::transaction(function () use ($data) {
            $now = now();
            // Çıkış hareketi
            DB::table('stock_movements')->insert([
                'product_id' => $data['product_id'],
                'warehouse_id' => $data['from_warehouse_id'],
                'type' => 'transfer_out',
                'quantity' => -$data['quantity'],
                'reference_type' => 'Transfer',
                'description' => $data['description'] ?? 'Depolar arası transfer çıkışı',
                'created_by' => Auth::id(),
                'movement_date' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // Giriş hareketi
            DB::table('stock_movements')->insert([
                'product_id' => $data['product_id'],
                'warehouse_id' => $data['to_warehouse_id'],
                'type' => 'transfer_in',
                'quantity' => $data['quantity'],
                'reference_type' => 'Transfer',
                'description' => $data['description'] ?? 'Depolar arası transfer girişi',
                'created_by' => Auth::id(),
                'movement_date' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });

        return back()->with('success', 'Depolar arası stok transferi başarıyla kaydedildi.');
    }
}