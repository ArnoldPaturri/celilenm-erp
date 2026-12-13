<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('protectores_alias_proveedor', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('partner_id')->index();
            $table->string('clave', 255);
            $table->unsignedBigInteger('product_id')->index();
            $table->unsignedInteger('usos')->default(1);
            $table->timestamps();

            $table->unique(['partner_id', 'clave']);
            $table->foreign('product_id')->references('id')->on('products_products')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('protectores_alias_proveedor');
    }
};
