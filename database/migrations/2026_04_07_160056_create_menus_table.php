<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')
                  ->constrained('menu_categories')
                  ->onDelete('restrict')
                  ->comment('FK ke menu_categories');
            $table->string('name', 150);
            $table->string('slug', 150)->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->comment('Harga saat ini');
            $table->string('image_url', 500)->nullable();
            $table->boolean('is_available')->default(true)->comment('Toggle ketersediaan menu');
            $table->unsignedInteger('sold_count')->default(0)->comment('Denormalisasi untuk performa dashboard');
            $table->timestamps();

            $table->index('category_id');
            $table->index('is_available');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};