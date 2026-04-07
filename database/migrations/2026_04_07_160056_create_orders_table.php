<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            // --- Identitas order ---
            $table->string('order_code', 20)->unique()
                  ->comment('Format: RHN-XXXXXX, ditampilkan ke pelanggan');
            $table->string('session_id', 100)->nullable()
                  ->comment('Browser session ID pelanggan — untuk cart tanpa login');

            // --- Info meja & pelanggan ---
            $table->string('table_number', 10)->nullable()
                  ->comment('Nomor meja dari QR Code');
            $table->string('customer_name', 100)->nullable()
                  ->comment('Nama pelanggan — opsional, bisa diisi atau dikosongkan');

            // --- Status siklus hidup order ---
            $table->enum('status', ['pending', 'confirmed', 'completed', 'cancelled'])
                  ->default('pending')
                  ->comment('pending=baru masuk | confirmed=kasir setuju | completed=selesai | cancelled=batal');

            // --- Tipe pemesanan ---
            $table->enum('order_type', ['qr', 'cashier'])
                  ->default('qr')
                  ->comment('qr=pelanggan scan QR | cashier=input manual kasir');

            // --- Keuangan ---
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2)->default(0);

            // --- Catatan ---
            $table->text('notes')->nullable()->comment('Catatan pesanan dari pelanggan');

            // --- Timestamp proses ---
            $table->timestamp('confirmed_at')->nullable()
                  ->comment('Waktu kasir konfirmasi — digunakan untuk analitik');
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            // --- Siapa yang konfirmasi ---
            $table->foreignId('confirmed_by')
                  ->nullable()
                  ->constrained('admins')
                  ->nullOnDelete()
                  ->comment('Admin/kasir yang mengonfirmasi');

            $table->timestamps();

            // Indexes untuk query dashboard & filter
            $table->index('status');
            $table->index('order_type');
            $table->index('table_number');
            $table->index('confirmed_at');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};