<?php

namespace Webkul\Protectores\Filament\Clusters\Protectores\Resources;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Webkul\Protectores\Filament\Clusters\Protectores;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\MaterialResource\Pages\CreateMaterial;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\MaterialResource\Pages\EditMaterial;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\MaterialResource\Pages\ListMaterials;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\MaterialResource\Schemas\MaterialForm;
use Webkul\Protectores\Filament\Clusters\Protectores\Resources\MaterialResource\Tables\MaterialsTable;
use Webkul\Protectores\Models\Material;

class MaterialResource extends Resource
{
    protected static ?string $model = Material::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationLabel = 'Materiales';

    protected static ?string $label = 'Material';

    protected static ?string $pluralLabel = 'Materiales';

    protected static ?string $navigationParent = 'Protectores y Accesorios';

    protected static ?int $navigationSort = 2;

    protected static ?string $cluster = Protectores::class;

    protected static ?string $recordTitleAttribute = 'nombre';

    public static function form(Schema $schema): Schema
    {
        return MaterialForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MaterialsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListMaterials::route('/'),
            'create' => CreateMaterial::route('/create'),
            'edit'   => EditMaterial::route('/{record}/edit'),
        ];
    }
}
