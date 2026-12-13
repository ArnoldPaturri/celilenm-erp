<?php

namespace Webkul\Protectores\Filament\Clusters\Protectores\Resources\ModeloEquipoResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\ModeloEquipoResource;

class CreateModeloEquipo extends CreateRecord
{
    protected static string $resource = ModeloEquipoResource::class;

    protected static ?string $navigationLabel = null;
}
