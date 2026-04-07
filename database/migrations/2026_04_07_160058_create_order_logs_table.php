<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel ini adalah AUDIT TRAIL setiap perubahan status order.
        // Hanya baris dengan action='confirmed' yang akan diproses oleh algoritma Apriori.
        // Jangan hapus baris dari tabel ini — ini adalah dataset historis permanen.
        Schema::create('order_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                  ->constrained('orders')
                  ->onDelete('cascade');

            $table->enum('action', [
                'created',       // Order baru dibuat oleh pelanggan
                'confirmed',     // Kasir mengonfirmasi — INI yang masuk dataset Apriori
                'completed',     // Order selesai disajikan
                'cancelled',     // Order dibatalkan
                'item_updated',  // Item dalam order diubah kasir
            ]);

            // Snapshot data order saat action ini terjadi
            // Disimpan sebagai JSON agar bisa diaudit tanpa join
            $table->json('snapshot')->nullable()
                  ->comment('Snapshot order_items saat action ini terjadi');

            $table->text('notes')->nullable()->comment('Keterangan tambahan dari kasir');

            $table->foreignId('admin_id')
                  ->nullable()
                  ->constrained('admins')
                  ->nullOnDelete()
                  ->comment('Siapa yang melakukan action — null jika sistem otomatis');

            $table->boolean('is_analytics_eligible')->default(false)
                  ->comment('true hanya untuk action=confirmed — dipakai sebagai flag filter Apriori');

            $table->timestamp('created_at')->useCurrent();

            $table->index('order_id');
            $table->index('action');
            $table->index('is_analytics_eligible');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_logs');
    }
};