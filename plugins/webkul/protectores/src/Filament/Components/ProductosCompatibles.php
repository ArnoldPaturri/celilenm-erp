<?php

namespace Webkul\Protectores\Filament\Components;

use Filament\Forms\Components\Select;
use Webkul\Product\Models\Product;

class ProductosCompatibles
{
    public static function make(): Select
    {
        return Select::make('productos')
            ->label('Productos del catálogo')
            ->helperText('Busca por nombre o SKU. Puedes vincular varios productos existentes.')
            ->multiple()
            ->relationship('productos', 'name')
            ->searchable(['name', 'reference'])
            ->getOptionLabelFromRecordUsing(fn (Product $record): string => filled($record->reference)
                ? "{$record->reference} · {$record->name}"
                : $record->name)
            ->columnSpanFull();
    }
}
