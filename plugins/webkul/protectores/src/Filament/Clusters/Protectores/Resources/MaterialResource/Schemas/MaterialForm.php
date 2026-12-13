<?php

namespace Webkul\Protectores\Filament\Clusters\Protectores\Resources\MaterialResource\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Webkul\Protectores\Filament\Components\ProductosCompatibles;

class MaterialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Material')
                    ->schema([
                        TextInput::make('nombre')
                            ->label('Nombre del material')
                            ->required()
                            ->maxLength(100)
                            ->helperText('Ej: TPU, Goma, Policarbonato, Vidrio, Silicón')
                            ->unique(ignoreRecord: true),
                        ProductosCompatibles::make(),
                    ])->columns(1),
            ])->columns(1);
    }
}
