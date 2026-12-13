<?php

namespace Webkul\Protectores\Filament\Clusters\Protectores\Resources\ModeloEquipoResource\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;
use Webkul\Protectores\Filament\Components\ProductosCompatibles;

class ModeloEquipoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del modelo')
                    ->schema([
                        TextInput::make('marca')
                            ->label('Marca del celular / tablet')
                            ->required()
                            ->maxLength(100)
                            ->helperText('Ej: Samsung, Huawei, Apple, Xiaomi'),
                        TextInput::make('modelo')
                            ->label('Modelo exacto')
                            ->required()
                            ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('marca', $get('marca')))
                            ->validationMessages(['unique' => 'Este modelo ya está registrado para esa marca.'])
                            ->maxLength(100)
                            ->helperText('Ej: A37, A56, A22 5G, iPhone 15'),
                        ProductosCompatibles::make(),
                    ])->columns(2),
            ])->columns(1);
    }
}
