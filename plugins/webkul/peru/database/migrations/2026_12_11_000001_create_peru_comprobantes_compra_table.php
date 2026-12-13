<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peru_company_profiles', function (Blueprint $table): void {
            $table->text('gemini_api_key')->nullable()->after('sire_client_secret');
        });

        Schema::create('peru_comprobantes_compra', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('creator_id')->nullable();
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type')->nullable();
            $table->string('status', 30)->default('pendiente_lectura')->index();
            $table->json('extraido')->nullable();
            $table->text('error')->nullable();
            $table->unsignedBigInteger('move_id')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peru_comprobantes_compra');

        Schema::table('peru_company_profiles', function (Blueprint $table): void {
            $table->dropColumn('gemini_api_key');
        });
    }
};
