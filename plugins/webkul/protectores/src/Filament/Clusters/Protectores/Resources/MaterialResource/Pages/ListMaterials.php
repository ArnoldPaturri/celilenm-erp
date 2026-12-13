<?php

namespace Webkul\Protectores\Filament\Clusters\Protectores\Resources\MaterialResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\MaterialResource;

class ListMaterials extends ListRecords
{
    protected static string $resource = MaterialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
