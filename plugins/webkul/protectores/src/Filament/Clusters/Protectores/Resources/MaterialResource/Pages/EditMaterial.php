<?php

namespace Webkul\Protectores\Filament\Clusters\Protectores\Resources\MaterialResource\Pages;

use Filament\Resources\Pages\EditRecord;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\MaterialResource;

class EditMaterial extends EditRecord
{
    protected static string $resource = MaterialResource::class;

    protected static ?string $navigationLabel = null;
}
