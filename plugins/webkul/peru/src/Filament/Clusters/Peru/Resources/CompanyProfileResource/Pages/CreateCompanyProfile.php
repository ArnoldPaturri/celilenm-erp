<?php

namespace Webkul\Peru\Filament\Clusters\Peru\Resources\CompanyProfileResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Webkul\Peru\Filament\Clusters\Peru\Resources\CompanyProfileResource;

class CreateCompanyProfile extends CreateRecord
{
    protected static string $resource = CompanyProfileResource::class;

    protected static ?string $navigationLabel = null;
}
