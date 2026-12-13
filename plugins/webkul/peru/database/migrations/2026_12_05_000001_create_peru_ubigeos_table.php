<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peru_ubigeos', function (Blueprint $table) {
            $table->id();
            $table->string('code', 6)->unique();
            $table->string('department');
            $table->string('province');
            $table->string('district');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peru_ubigeos');
    }
};
