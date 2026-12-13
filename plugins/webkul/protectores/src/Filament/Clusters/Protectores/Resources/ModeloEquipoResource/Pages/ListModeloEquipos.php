<?php

namespace Webkul\Protectores\Filament\Clusters\Protectores\Resources\ModeloEquipoResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\ModeloEquipoResource;

class ListModeloEquipos extends ListRecords
{
    protected static string $resource = ModeloEquipoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
