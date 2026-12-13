<?php

namespace Webkul\Protectores\Filament\Clusters\Protectores\Resources\AdicionalResource\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Webkul\Protectores\Filament\Components\ProductosCompatibles;

class AdicionalForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Adicional / Función')
                    ->schema([
                        TextInput::make('nombre')
                            ->label('Nombre del adicional')
                            ->required()
                            ->maxLength(100)
                            ->helperText('Ej: MagSafe, Mica de vidrio, Cadena, Protector de cámara, PopSocket, Anillo')
                            ->unique(ignoreRecord: true),
                        ProductosCompatibles::make(),
                    ])->columns(1),
            ])->columns(1);
    }
}
