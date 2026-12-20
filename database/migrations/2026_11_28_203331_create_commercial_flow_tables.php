<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    // 1. Siparişler (Risk limiti aşımında patron onayına düşer)
    Schema::create('orders', function (Blueprint $table) {
        $table->id();
        $table->string('order_no')->unique(); // SIP-2026-0001
        $table->foreignId('account_id')->constrained('accounts');
        $table->foreignId('warehouse_id')->constrained('warehouses');
        $table->foreignId('created_by')->constrained('users');
        $table->enum('status', ['pending_approval', 'approved', 'partially_shipped', 'completed', 'rejected'])->default('approved');
        $table->decimal('general_discount_rate', 5, 2)->default(0); // Fatura altı genel iskonto %
        $table->decimal('subtotal', 15, 2)->default(0);
        $table->decimal('discount_total', 15, 2)->default(0);
        $table->decimal('vat_total', 15, 2)->default(0);
        $table->decimal('grand_total', 15, 2)->default(0);
        $table->text('notes')->nullable();
        $table->timestamps();
    });

    // 2. Sipariş Kalemleri (Kısmi sevkiyat takibi için shipped_quantity tutar)
    Schema::create('order_items', function (Blueprint $table) {
        $table->id();
        $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
        $table->foreignId('product_id')->constrained('products');
        $table->decimal('quantity', 12, 3);
        $table->decimal('shipped_quantity', 12, 3)->default(0); // Kısmi sevk edilen miktar
        $table->decimal('unit_price', 15, 2);
        $table->decimal('discount_rate', 5, 2)->default(0); // Satır iskontosu %
        $table->unsignedTinyInteger('vat_rate')->default(20);
        $table->timestamps();
    });

    // 3. İrsaliyeler (Sevkiyat Belgeleri)
    Schema::create('waybills', function (Blueprint $table) {
        $table->id();
        $table->string('waybill_no')->unique(); // IRS-2026-0001
        $table->foreignId('order_id')->constrained('orders');
        $table->foreignId('warehouse_id')->constrained('warehouses');
        $table->foreignId('created_by')->constrained('users');
        $table->boolean('is_invoiced')->default(false);
        $table->date('shipment_date');
        $table->timestamps();
    });

    Schema::create('waybill_items', function (Blueprint $table) {
        $table->id();
        $table->foreignId('waybill_id')->constrained('waybills')->cascadeOnDelete();
        $table->foreignId('order_item_id')->constrained('order_items');
        $table->foreignId('product_id')->constrained('products');
        $table->decimal('quantity', 12, 3);
        $table->timestamps();
    });

    // 4. Faturalar
    Schema::create('invoices', function (Blueprint $table) {
        $table->id();
        $table->string('invoice_no')->unique(); // GIB2026000000001
        $table->foreignId('order_id')->constrained('orders');
        $table->foreignId('waybill_id')->nullable()->constrained('waybills');
        $table->foreignId('account_id')->constrained('accounts');
        $table->decimal('subtotal', 15, 2);
        $table->decimal('discount_total', 15, 2);
        $table->decimal('vat_total', 15, 2);
        $table->decimal('grand_total', 15, 2);
        $table->date('invoice_date');
        $table->date('due_date');
        $table->timestamps();
    });

    // 5. Tahsilatlar ve Çek Vade Takibi
    Schema::create('collections', function (Blueprint $table) {
        $table->id();
        $table->string('receipt_no')->unique(); // TAH-2026-0001
        $table->foreignId('account_id')->constrained('accounts');
        $table->enum('method', ['cash', 'bank_transfer', 'credit_card', 'check']); // Nakit, Havale, KK, Çek
        $table->decimal('amount', 15, 2);
        $table->date('collection_date');
        $table->date('check_due_date')->nullable(); // Çek vadesi (Nakit akışı tahmininde kullanılacak!)
        $table->string('check_bank_no')->nullable();
        $table->text('description')->nullable();
        $table->foreignId('created_by')->constrained('users');
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('collections');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('waybill_items');
        Schema::dropIfExists('waybills');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
