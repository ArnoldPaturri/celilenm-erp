<?php

namespace Webkul\Protectores\Filament\Clusters\Protectores\Resources;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Webkul\Protectores\Filament\Clusters\Protectores;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\AdicionalResource\Pages\CreateAdicional;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\AdicionalResource\Pages\EditAdicional;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\AdicionalResource\Pages\ListAdicionales;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\AdicionalResource\Schemas\AdicionalForm;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\AdicionalResource\Tables\AdicionalesTable;
use Webkul\Protectores\Models\Adicional;

class AdicionalResource extends Resource
{
    protected static ?string $model = Adicional::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-plus';

    protected static ?string $navigationLabel = 'Adicionales';

    protected static ?string $label = 'Adicional';

    protected static ?string $pluralLabel = 'Adicionales';

    protected static ?string $navigationParent = 'Protectores y Accesorios';

    protected static ?int $navigationSort = 3;

    protected static ?string $cluster = Protectores::class;

    protected static ?string $recordTitleAttribute = 'nombre';

    public static function form(Schema $schema): Schema
    {
        return AdicionalForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AdicionalesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListAdicionales::route('/'),
            'create' => CreateAdicional::route('/create'),
            'edit'   => EditAdicional::route('/{record}/edit'),
        ];
    }
}
