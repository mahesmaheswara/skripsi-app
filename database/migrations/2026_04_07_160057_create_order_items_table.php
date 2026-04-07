<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                  ->constrained('orders')
                  ->onDelete('cascade')
                  ->comment('FK ke orders');

            $table->foreignId('menu_id')
                  ->nullable()
                  ->constrained('menus')
                  ->nullOnDelete()
                  ->comment('FK ke menus — nullable agar data historis aman jika menu dihapus');

            // --- Snapshot harga saat order dibuat ---
            // PENTING: Jangan ambil dari tabel menus saat tampil order lama,
            // karena harga menu bisa berubah. Selalu gunakan kolom snapshot ini.
            $table->string('menu_name', 150)->comment('Snapshot nama menu saat order dibuat');
            $table->decimal('unit_price', 10, 2)->comment('Snapshot harga satuan saat order dibuat');

            $table->unsignedSmallInteger('quantity')->default(1);
            $table->decimal('subtotal', 10, 2)->comment('unit_price × quantity');

            $table->text('notes')->nullable()->comment('Catatan khusus item, mis: tanpa gula');

            $table->timestamp('created_at')->useCurrent();

            $table->index('order_id');
            $table->index('menu_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};