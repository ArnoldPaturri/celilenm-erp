<?php

namespace Webkul\Peru\Database\Seeders;

use Illuminate\Database\Seeder;
use Webkul\Account\Enums\AmountType;
use Webkul\Account\Enums\TaxIncludeOverride;
use Webkul\Account\Enums\TypeTaxUse;
use Webkul\Account\Models\Tax;
use Webkul\Account\Models\TaxGroup;
use Webkul\Support\Models\Company;
use Webkul\Support\Models\Country;

class PeruTaxSeeder extends Seeder
{
    public function run(): void
    {
        $peru = Country::where('code', 'PE')->firstOrFail();
        $company = Company::query()->firstOrFail();

        // Crear grupo de impuestos para Perú
        $taxGroup = TaxGroup::updateOrCreate(
            ['key' => 'peru_igv', 'company_id' => $company->id],
            [
                'name'       => 'IGV Perú',
                'key'        => 'peru_igv',
                'company_id' => $company->id,
                'country_id' => $peru->id,
                'sort'       => 1,
            ]
        );

        // IGV 18% - Operación gravada (Venta)
        Tax::updateOrCreate(
            ['name' => 'IGV 18%', 'company_id' => $company->id, 'tax_group_id' => $taxGroup->id],
            [
                'amount_type'            => AmountType::PERCENT,
                'amount'                 => 18.00,
                'type_tax_use'           => TypeTaxUse::SALE,
                'price_include_override' => TaxIncludeOverride::TAX_EXCLUDED,
                'tax_group_id'           => $taxGroup->id,
                'is_active'              => true,
                'country_id'             => $peru->id,
                'company_id'             => $company->id,
            ]
        );

        // IGV 18% - Operación gravada (Compra)
        Tax::updateOrCreate(
            ['name' => 'IGV 18% (Compra)', 'company_id' => $company->id, 'tax_group_id' => $taxGroup->id],
            [
                'amount_type'            => AmountType::PERCENT,
                'amount'                 => 18.00,
                'type_tax_use'           => TypeTaxUse::PURCHASE,
                'price_include_override' => TaxIncludeOverride::TAX_EXCLUDED,
                'tax_group_id'           => $taxGroup->id,
                'is_active'              => true,
                'country_id'             => $peru->id,
                'company_id'             => $company->id,
            ]
        );

        // Exonerado 0%
        Tax::updateOrCreate(
            ['name' => 'Exonerado (0%)', 'company_id' => $company->id, 'tax_group_id' => $taxGroup->id],
            [
                'amount_type'            => AmountType::PERCENT,
                'amount'                 => 0.00,
                'type_tax_use'           => TypeTaxUse::SALE,
                'price_include_override' => TaxIncludeOverride::TAX_EXCLUDED,
                'tax_group_id'           => $taxGroup->id,
                'is_active'              => true,
                'country_id'             => $peru->id,
                'company_id'             => $company->id,
            ]
        );

        // Inafecto 0%
        Tax::updateOrCreate(
            ['name' => 'Inafecto (0%)', 'company_id' => $company->id, 'tax_group_id' => $taxGroup->id],
            [
                'amount_type'            => AmountType::PERCENT,
                'amount'                 => 0.00,
                'type_tax_use'           => TypeTaxUse::SALE,
                'price_include_override' => TaxIncludeOverride::TAX_EXCLUDED,
                'tax_group_id'           => $taxGroup->id,
                'is_active'              => true,
                'country_id'             => $peru->id,
                'company_id'             => $company->id,
            ]
        );
    }
}
