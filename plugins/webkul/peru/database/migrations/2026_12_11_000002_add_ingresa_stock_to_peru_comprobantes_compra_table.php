<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peru_comprobantes_compra', function (Blueprint $table): void {
            $table->boolean('ingresa_stock')->default(true)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('peru_comprobantes_compra', function (Blueprint $table): void {
            $table->dropColumn('ingresa_stock');
        });
    }
};
