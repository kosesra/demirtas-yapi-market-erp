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
    Schema::create('import_logs', function (Blueprint $table) {
        $table->id();
        $table->string('batch_id'); // Aynı aktarım oturumunu gruplar
        $table->string('sheet_name'); // Cariler veya Ürünler
        $table->unsignedInteger('row_number'); // Excel satır numarası
        $table->string('record_identifier')->nullable(); // Ünvan veya Ürün Adı
        $table->enum('status', ['imported', 'corrected', 'skipped']); // Aktarıldı, Düzeltilerek Aktarıldı, Atlandı
        $table->text('reason')->nullable(); // Gerekçe (Örn: Mükerrer kod yeniden üretildi, %18 KDV -> %20 düzeltildi)
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('import_logs');
    }
};
