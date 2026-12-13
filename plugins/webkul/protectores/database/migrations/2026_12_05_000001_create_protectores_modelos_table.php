<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('protectores_modelos', function (Blueprint $table) {
            $table->id();
            $table->string('marca');
            $table->string('modelo');
            $table->timestamps();

            $table->unique(['marca', 'modelo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('protectores_modelos');
    }
};
