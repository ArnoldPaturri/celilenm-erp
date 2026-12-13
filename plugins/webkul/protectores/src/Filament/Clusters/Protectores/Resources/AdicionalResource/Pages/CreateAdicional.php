<?php

namespace Webkul\Protectores\Filament\Clusters\Protectores\Resources\AdicionalResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\AdicionalResource;

class CreateAdicional extends CreateRecord
{
    protected static string $resource = AdicionalResource::class;

    protected static ?string $navigationLabel = null;
}
