<?php

namespace Webkul\Protectores\Filament\Clusters\Protectores\Resources\AdicionalResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\AdicionalResource;

class ListAdicionales extends ListRecords
{
    protected static string $resource = AdicionalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
