<?php

namespace Webkul\Protectores\Filament\Clusters\Protectores\Resources\MaterialResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\MaterialResource;

class CreateMaterial extends CreateRecord
{
    protected static string $resource = MaterialResource::class;

    protected static ?string $navigationLabel = null;
}
