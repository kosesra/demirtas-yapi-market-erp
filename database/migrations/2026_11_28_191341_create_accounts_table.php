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
    Schema::create('accounts', function (Blueprint $table) {
        $table->id();
        $table->string('code')->unique(); // 120.01.068 (Boş/mükerrer gelenlere otomatik yeni kod üretip raporlayacağız)
        $table->string('name'); // Ünvan
        $table->enum('type', ['customer', 'supplier']); // Müşteri veya Tedarikçi
        $table->string('tax_number', 20)->nullable(); // VKN / TCKN
        $table->string('tax_office')->nullable();
        $table->string('phone', 30)->nullable();
        $table->string('email')->nullable();
        $table->string('city')->nullable();
        $table->string('district')->nullable();
        $table->decimal('risk_limit', 15, 2)->nullable(); // null = limitsiz
        $table->boolean('is_unlimited_risk')->default(false);
        $table->string('currency', 3)->default('TRY'); // TRY, EUR
        $table->decimal('opening_balance', 15, 2)->default(0); // + bize borçlu (B), - bizim borcumuz (A)
        $table->string('salesperson_name')->nullable();
        $table->boolean('is_blocked')->default(false); // Konkordato / Kapalı hesap kontrolü!
        $table->text('notes')->nullable();
        $table->date('last_transaction_date')->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
