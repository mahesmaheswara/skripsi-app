<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel ini menyimpan HASIL KOMPUTASI algoritma Apriori.
        // Dashboard membaca dari sini, bukan menghitung ulang setiap request.
        // Diperbarui secara berkala oleh Artisan command / scheduled job.
        Schema::create('apriori_results', function (Blueprint $table) {
            $table->id();

            // Antecedent & Consequent disimpan sebagai JSON array nama menu
            // Contoh: antecedent = '["Kopi Susu", "Croissant"]', consequent = '["Matcha Latte"]'
            $table->json('antecedent')->comment('Array menu sebagai IF part dari aturan asosiasi');
            $table->json('consequent')->comment('Array menu sebagai THEN part dari aturan asosiasi');

            // Metrik utama Apriori
            $table->decimal('support', 8, 6)->comment('Frekuensi kemunculan itemset / total transaksi');
            $table->decimal('confidence', 8, 6)->comment('P(consequent | antecedent)');
            $table->decimal('lift', 8, 4)->comment('Seberapa lebih kuat dari kebetulan. lift > 1 = positif');

            // Metadata komputasi
            $table->unsignedInteger('transaction_count')
                  ->comment('Jumlah transaksi yang dianalisis dalam batch ini');
            $table->decimal('min_support_used', 8, 6)
                  ->comment('Parameter min support yang dipakai saat komputasi');
            $table->decimal('min_confidence_used', 8, 6)
                  ->comment('Parameter min confidence yang dipakai saat komputasi');

            // Tanggal periode data yang dianalisis
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();

            $table->timestamp('computed_at')->useCurrent()
                  ->comment('Waktu komputasi dijalankan');

            $table->index('support');
            $table->index('confidence');
            $table->index('lift');
            $table->index('computed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apriori_results');
    }
};