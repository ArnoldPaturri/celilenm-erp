<?php

namespace Webkul\Peru\Filament\Clusters\Peru\Resources\CompanyProfileResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Webkul\Peru\Filament\Clusters\Peru\Resources\CompanyProfileResource;

class ListCompanyProfiles extends ListRecords
{
    protected static string $resource = CompanyProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
