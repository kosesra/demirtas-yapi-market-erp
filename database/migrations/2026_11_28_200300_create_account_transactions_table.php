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
    Schema::create('account_transactions', function (Blueprint $table) {
        $table->id();
        $table->foreignId('account_id')->constrained('accounts')->cascadeOnDelete();
        $table->enum('type', ['opening', 'invoice', 'collection', 'payment']); // Açılış, Fatura, Tahsilat, Ödeme
        $table->string('document_no')->nullable();
        $table->decimal('debit', 15, 2)->default(0);  // Borç (Müşterinin bize borcu artar)
        $table->decimal('credit', 15, 2)->default(0); // Alacak (Tahsilat veya tedarikçi alacağı)
        $table->string('currency', 3)->default('TRY');
        $table->decimal('exchange_rate', 10, 4)->default(1.0000); // TCMB kuru
        $table->date('transaction_date');
        $table->date('due_date')->nullable(); // Vade tarihi (Yaşlandırma raporu buradan hesaplanır!)
        $table->text('description')->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('account_transactions');
    }
};
