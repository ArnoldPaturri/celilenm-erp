<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peru_company_profiles', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id')
                ->unique()
                ->constrained('companies')
                ->cascadeOnDelete();

            $table->string('ruc', 11)->unique()->nullable();
            $table->string('legal_name')->nullable();
            $table->string('trade_name')->nullable();
            $table->string('address')->nullable();

            $table->foreignId('ubigeo_id')
                ->nullable()
                ->constrained('peru_ubigeos')
                ->nullOnDelete();

            $table->string('urbanizacion')->nullable();
            $table->string('departamento')->nullable();
            $table->string('provincia')->nullable();
            $table->string('distrito')->nullable();

            $table->string('certificate_path')->nullable();
            $table->text('certificate_password')->nullable();

            $table->string('ose_endpoint')->nullable();
            $table->string('ose_username')->nullable();
            $table->text('ose_password')->nullable();

            $table->string('sunat_mode', 16)->default('beta');

            $table->string('default_series_factura', 4)->default('F001');
            $table->string('default_series_boleta', 4)->default('B001');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peru_company_profiles');
    }
};
