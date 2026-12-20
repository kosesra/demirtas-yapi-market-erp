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
    // 1. Depolar (Merkez Depo ve Organize Sanayi Depo)
    Schema::create('warehouses', function (Blueprint $table) {
        $table->id();
        $table->string('code')->unique(); // MERKEZ, OSB
        $table->string('name');
        $table->timestamps();
    });

    // 2. Ürün Kartları
    Schema::create('products', function (Blueprint $table) {
        $table->id();
        $table->string('code')->unique(); // Stok Kodu
        $table->string('name');
        $table->string('category')->nullable();
        $table->string('unit'); // Ana satış birimi (Torba, Adet, Kg, Kova vb.)
        $table->string('sub_unit')->nullable(); // Alt birim (kg, m2, m, adet)
        $table->decimal('conversion_rate', 12, 4)->default(1); // Örn: 1 torba = 50 kg ise 50.0000
        $table->decimal('purchase_price', 15, 2)->default(0);
        $table->decimal('sale_price', 15, 2)->default(0);
        $table->unsignedTinyInteger('vat_rate')->default(20); // 1, 10, 20
        $table->decimal('critical_stock', 12, 3)->default(0);
        $table->string('barcode')->nullable();
        $table->string('supplier_name')->nullable();
        $table->timestamps();
    });

    // 3. Stok Hareketleri (Geriye dönük hangi gün hangi depoda kaç adet olduğu buradan hesaplanır!)
    Schema::create('stock_movements', function (Blueprint $table) {
        $table->id();
        $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
        $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
        $table->enum('type', ['opening', 'purchase', 'sale', 'transfer_in', 'transfer_out', 'adjustment']);
        $table->decimal('quantity', 12, 3); // Girişler +, çıkışlar -
        $table->string('reference_type')->nullable(); // Import, Invoice, Transfer
        $table->unsignedBigInteger('reference_id')->nullable();
        $table->text('description')->nullable();
        $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
        $table->timestamp('movement_date');
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('products');
        Schema::dropIfExists('warehouses');
    }
};
