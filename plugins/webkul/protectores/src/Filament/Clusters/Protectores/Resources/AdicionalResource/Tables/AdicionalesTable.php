<?php

namespace Webkul\Protectores\Filament\Clusters\Protectores\Resources\AdicionalResource\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AdicionalesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nombre')
                    ->label('Adicional')
                    ->searchable(),
                TextColumn::make('productos.name')
                    ->label('Productos vinculados')
                    ->listWithLineBreaks()
                    ->placeholder('Sin productos')
                    ->searchable(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
