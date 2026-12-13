<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peru_sunat_documents', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id')
                ->constrained('companies')
                ->cascadeOnDelete();

            $table->foreignId('move_id')
                ->nullable()
                ->constrained('accounts_account_moves')
                ->nullOnDelete();

            $table->string('cpe_type', 2);
            $table->string('serie');
            $table->string('correlativo');

            $table->string('status', 16)->default('pending');

            $table->longText('ubl_xml')->nullable();
            $table->longText('cdr_xml')->nullable();
            $table->string('ticket')->nullable();

            $table->string('response_code')->nullable();
            $table->text('response_description')->nullable();

            $table->unsignedInteger('attempts')->default(0);

            $table->timestamp('sent_at')->nullable();
            $table->timestamp('accepted_at')->nullable();

            $table->timestamps();

            $table->index(['move_id', 'cpe_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peru_sunat_documents');
    }
};
