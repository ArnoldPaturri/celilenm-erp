<?php

namespace Webkul\Peru\Filament\Clusters\Peru\Resources;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Webkul\Peru\Filament\Clusters\Peru;
use Webkul\Peru\Filament\Clusters\Peru\Resources\CompanyProfileResource\Pages\CreateCompanyProfile;
use Webkul\Peru\Filament\Clusters\Peru\Resources\CompanyProfileResource\Pages\EditCompanyProfile;
use Webkul\Peru\Filament\Clusters\Peru\Resources\CompanyProfileResource\Pages\ListCompanyProfiles;
use Webkul\Peru\Filament\Clusters\Peru\Resources\CompanyProfileResource\Schemas\CompanyProfileForm;
use Webkul\Peru\Filament\Clusters\Peru\Resources\CompanyProfileResource\Tables\CompanyProfilesTable;
use Webkul\Peru\Models\CompanyProfile;
use Webkul\Support\Support\AccesoAdministrador;

class CompanyProfileResource extends Resource
{
    protected static ?string $model = CompanyProfile::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office';

    protected static ?string $navigationLabel = 'Empresa (SUNAT)';

    protected static ?string $label = 'Empresa';

    protected static ?string $pluralLabel = 'Empresas';

    protected static ?string $navigationParent = 'Peru';

    protected static ?int $navigationSort = 1;

    protected static ?string $cluster = Peru::class;

    protected static ?string $recordTitleAttribute = 'ruc';

    public static function canAccess(): bool
    {
        return AccesoAdministrador::permitido();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('company_id', auth()->user()->default_company_id);
    }

    public static function form(Schema $schema): Schema
    {
        return CompanyProfileForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CompanyProfilesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListCompanyProfiles::route('/'),
            'create' => CreateCompanyProfile::route('/create'),
            'edit'   => EditCompanyProfile::route('/{record}/edit'),
        ];
    }
}
