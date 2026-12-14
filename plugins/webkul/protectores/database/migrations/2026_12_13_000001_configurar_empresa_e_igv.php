<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tablasRequeridas = [
            'companies',
            'partners_partners',
            'accounts_taxes',
            'accounts_accounts',
            'accounts_tax_partition_lines',
            'accounts_product_taxes',
            'products_products',
            'inventories_warehouses',
        ];

        foreach ($tablasRequeridas as $tabla) {
            if (! Schema::hasTable($tabla)) {
                return;
            }
        }

        $perfil = Schema::hasTable('peru_company_profiles')
            ? DB::table('peru_company_profiles')->first()
            : null;

        $companyId = $perfil->company_id ?? DB::table('companies')->value('id');

        if (! $companyId) {
            return;
        }

        $this->configurarEmpresa($companyId, $perfil);
        $this->configurarIgv($companyId);

        DB::table('inventories_warehouses')
            ->where('company_id', $companyId)
            ->where('name', 'Your Company')
            ->update(['name' => 'TIENDA PRINCIPAL', 'updated_at' => now()]);
    }

    private function configurarEmpresa(int $companyId, ?object $perfil): void
    {
        $empresa = DB::table('companies')->where('id', $companyId)->first();

        if (! $empresa || $empresa->name !== 'My Company') {
            return;
        }

        $datos = [
            'name'                => "CELILEN'M COMERCIAL",
            'company_id'          => 'CELILENM',
            'tax_id'              => $perfil->ruc ?? '10402039847',
            'registration_number' => $perfil->ruc ?? '10402039847',
            'email'               => null,
            'phone'               => null,
            'mobile'              => null,
            'website'             => null,
            'street1'             => $perfil->address ?? null,
            'city'                => $perfil->provincia ?? 'AREQUIPA',
            'zip'                 => null,
            'updated_at'          => now(),
        ];

        DB::table('companies')->where('id', $companyId)->update($datos);

        if (Schema::hasTable('partners_partners')) {
            DB::table('partners_partners')
                ->where('id', $empresa->partner_id)
                ->update([
                    'name'             => $datos['name'],
                    'tax_id'           => $datos['tax_id'],
                    'company_registry' => $datos['registration_number'],
                    'email'            => null,
                    'phone'            => null,
                    'mobile'           => null,
                    'website'          => null,
                    'street1'          => $datos['street1'],
                    'city'             => $datos['city'],
                    'updated_at'       => now(),
                ]);
        }
    }

    private function configurarIgv(int $companyId): void
    {
        $taxId = DB::table('accounts_taxes')
            ->where('company_id', $companyId)
            ->where('type_tax_use', 'sale')
            ->where('name', 'like', 'IGV%')
            ->orderBy('id')
            ->value('id');

        if (! $taxId) {
            return;
        }

        DB::table('accounts_taxes')
            ->where('id', $taxId)
            ->update(['price_include_override' => 'tax_included', 'updated_at' => now()]);

        $accountId = DB::table('accounts_accounts')->where('code', '252000')->value('id')
            ?? DB::table('accounts_accounts')->where('name', 'like', '%IMPUESTO POR PAGAR%')->value('id')
            ?? DB::table('accounts_accounts')->where('account_type', 'liability_current')->orderBy('code')->value('id');

        if ($accountId) {
            foreach (['invoice', 'refund'] as $documento) {
                $existe = DB::table('accounts_tax_partition_lines')
                    ->where('tax_id', $taxId)
                    ->where('document_type', $documento)
                    ->where('repartition_type', 'tax')
                    ->exists();

                if (! $existe) {
                    DB::table('accounts_tax_partition_lines')->insert([
                        'account_id'       => $accountId,
                        'tax_id'           => $taxId,
                        'company_id'       => $companyId,
                        'sort'             => 1,
                        'repartition_type' => 'tax',
                        'document_type'    => $documento,
                        'factor_percent'   => 100,
                        'created_at'       => now(),
                        'updated_at'       => now(),
                    ]);
                }
            }
        }

        $productos = DB::table('products_products')->where('type', 'goods')->pluck('id');

        foreach ($productos as $productoId) {
            $existe = DB::table('accounts_product_taxes')
                ->where('product_id', $productoId)
                ->where('tax_id', $taxId)
                ->exists();

            if (! $existe) {
                DB::table('accounts_product_taxes')->insert([
                    'product_id' => $productoId,
                    'tax_id'     => $taxId,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Los datos de la empresa y del impuesto se configuran una vez; no se revierten.
    }
};
