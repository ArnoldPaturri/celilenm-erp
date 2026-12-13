<?php

namespace Webkul\Protectores\Filament\Clusters\Protectores\Resources\AdicionalResource\Pages;

use Filament\Resources\Pages\EditRecord;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\AdicionalResource;

class EditAdicional extends EditRecord
{
    protected static string $resource = AdicionalResource::class;

    protected static ?string $navigationLabel = null;
}
