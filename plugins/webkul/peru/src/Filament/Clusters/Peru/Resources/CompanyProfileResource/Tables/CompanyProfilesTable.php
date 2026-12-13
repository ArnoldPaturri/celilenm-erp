<?php

namespace Webkul\Peru\Filament\Clusters\Peru\Resources\CompanyProfileResource\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CompanyProfilesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('ruc')
                    ->label('RUC')
                    ->searchable(),
                TextColumn::make('legal_name')
                    ->label('Razón social')
                    ->searchable(),
                TextColumn::make('trade_name')
                    ->label('Nombre comercial')
                    ->searchable(),
                TextColumn::make('sunat_mode')
                    ->label('Modo')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'beta'       => 'Pruebas',
                        'production' => 'Producción',
                        default      => $state,
                    }),
                TextColumn::make('default_series_factura')
                    ->label('Serie Factura'),
                TextColumn::make('default_series_boleta')
                    ->label('Serie Boleta'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
