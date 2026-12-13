<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $country = DB::table('countries')->where('code', 'PE')->value('id');
        $oldId = DB::table('currencies')->where('name', 'PEN')->value('id');

        if (! $country || ! $oldId || $country === $oldId) {
            return;
        }

        DB::transaction(function () use ($country, $oldId): void {
            $groups = DB::table('accounts_tax_groups')->where('key', 'peru_igv')->pluck('id');
            DB::table('accounts_taxes')->whereIn('tax_group_id', $groups)
                ->where('country_id', $oldId)->whereIn('name', [
                    'IGV 18%', 'IGV 18% (Compra)', 'Exonerado (0%)', 'Inafecto (0%)',
                ])->update(['country_id' => $country]);
            DB::table('accounts_tax_groups')->whereIn('id', $groups)
                ->where('country_id', $oldId)->update(['country_id' => $country]);
        });
    }

    public function down(): void
    {
        // La corrección de país se conserva al revertir la versión del plugin.
    }
};
