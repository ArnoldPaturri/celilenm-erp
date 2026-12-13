<?php

namespace Webkul\Protectores\Filament\Clusters\Protectores\Resources;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Webkul\Protectores\Filament\Clusters\Protectores;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\ModeloEquipoResource\Pages\CreateModeloEquipo;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\ModeloEquipoResource\Pages\EditModeloEquipo;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\ModeloEquipoResource\Pages\ListModeloEquipos;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\ModeloEquipoResource\Schemas\ModeloEquipoForm;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\ModeloEquipoResource\Tables\ModeloEquiposTable;
use Webkul\Protectores\Models\ModeloEquipo;

class ModeloEquipoResource extends Resource
{
    protected static ?string $model = ModeloEquipo::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-phone';

    protected static ?string $navigationLabel = 'Modelos de equipo';

    protected static ?string $label = 'Modelo de equipo';

    protected static ?string $pluralLabel = 'Modelos de equipo';

    protected static ?string $navigationParent = 'Protectores y Accesorios';

    protected static ?int $navigationSort = 1;

    protected static ?string $cluster = Protectores::class;

    protected static ?string $recordTitleAttribute = 'modelo';

    public static function form(Schema $schema): Schema
    {
        return ModeloEquipoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ModeloEquiposTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListModeloEquipos::route('/'),
            'create' => CreateModeloEquipo::route('/create'),
            'edit'   => EditModeloEquipo::route('/{record}/edit'),
        ];
    }
}
