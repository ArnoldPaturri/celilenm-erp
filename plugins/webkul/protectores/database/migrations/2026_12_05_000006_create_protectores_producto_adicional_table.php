<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('protectores_producto_adicional', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_id')
                ->constrained('products_products')
                ->cascadeOnDelete();

            $table->foreignId('adicional_id')
                ->constrained('protectores_adicionales')
                ->cascadeOnDelete();

            $table->timestamps();

            $table->unique(['product_id', 'adicional_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('protectores_producto_adicional');
    }
};
