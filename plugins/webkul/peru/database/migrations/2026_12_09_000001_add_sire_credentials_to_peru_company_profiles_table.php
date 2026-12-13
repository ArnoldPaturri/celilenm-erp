<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peru_company_profiles', function (Blueprint $table): void {
            $table->string('sol_user')->nullable()->after('ose_password');
            $table->text('sol_password')->nullable()->after('sol_user');
            $table->string('sire_client_id')->nullable()->after('sol_password');
            $table->text('sire_client_secret')->nullable()->after('sire_client_id');
        });
    }

    public function down(): void
    {
        Schema::table('peru_company_profiles', function (Blueprint $table): void {
            $table->dropColumn([
                'sol_user',
                'sol_password',
                'sire_client_id',
                'sire_client_secret',
            ]);
        });
    }
};
