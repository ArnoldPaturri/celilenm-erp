<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('protectores_fichas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id')->unique();
            $table->string('categoria', 50)->index();
            $table->string('marca', 100)->nullable()->index();
            $table->json('atributos')->nullable();
            $table->string('estado', 20)->default('borrador')->index();
            $table->string('origen', 30)->default('manual');
            $table->unsignedBigInteger('aprobado_por')->nullable();
            $table->timestamp('aprobado_at')->nullable();
            $table->timestamps();

            $table->foreign('product_id')->references('id')->on('products_products')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('protectores_fichas');
    }
};
