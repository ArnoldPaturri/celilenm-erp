<?php

namespace Webkul\Protectores\Filament\Clusters\Protectores\Resources\ModeloEquipoResource\Pages;

use Filament\Resources\Pages\EditRecord;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\ModeloEquipoResource;

class EditModeloEquipo extends EditRecord
{
    protected static string $resource = ModeloEquipoResource::class;

    protected static ?string $navigationLabel = null;
}
