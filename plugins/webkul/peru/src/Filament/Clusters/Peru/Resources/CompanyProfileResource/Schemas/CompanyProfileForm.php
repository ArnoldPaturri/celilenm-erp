<?php

namespace Webkul\Peru\Filament\Clusters\Peru\Resources\CompanyProfileResource\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Webkul\Peru\Models\Ubigeo;

class CompanyProfileForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos de la empresa')
                    ->schema([
                        Select::make('company_id')
                            ->label('Empresa del ERP')
                            ->relationship('company', 'name', fn (Builder $query): Builder => $query->whereKey(auth()->user()->default_company_id))
                            ->default(fn () => auth()->user()->default_company_id)
                            ->in(fn (): array => [auth()->user()->default_company_id])
                            ->unique(ignoreRecord: true)
                            ->required(),
                        TextInput::make('ruc')
                            ->label('RUC')
                            ->required()
                            ->maxLength(11)
                            ->minLength(11)
                            ->regex('/^[0-9]{11}$/')
                            ->helperText('11 dígitos, sin espacios')
                            ->unique(ignoreRecord: true),
                        TextInput::make('legal_name')
                            ->label('Razón social')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('trade_name')
                            ->label('Nombre comercial')
                            ->maxLength(255),
                        TextInput::make('address')
                            ->label('Dirección fiscal')
                            ->required()
                            ->maxLength(255),
                        Select::make('ubigeo_id')
                            ->label('Ubigeo')
                            ->required()
                            ->relationship('ubigeo', 'district')
                            ->getOptionLabelFromRecordUsing(fn (Ubigeo $record): string => "{$record->code} · {$record->district}, {$record->province}")
                            ->searchable(['code', 'district', 'province']),
                        TextInput::make('urbanizacion')
                            ->label('Urbanización')
                            ->maxLength(100),
                        TextInput::make('departamento')
                            ->label('Departamento')
                            ->maxLength(100),
                        TextInput::make('provincia')
                            ->label('Provincia')
                            ->maxLength(100),
                        TextInput::make('distrito')
                            ->label('Distrito')
                            ->maxLength(100),
                    ])
                    ->columns(2),

                Section::make('Certificado digital')
                    ->schema([
                        FileUpload::make('certificate_path')
                            ->label('Certificado digital (.pfx / .pem)')
                            ->disk('local')
                            ->visibility('private')
                            ->preventFilePathTampering()
                            ->directory('peru/certificados')
                            ->rules(['extensions:pfx,pem'])
                            ->maxSize(1024),
                        TextInput::make('certificate_password')
                            ->label('Contraseña del certificado')
                            ->password()
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->autocomplete('new-password')
                            ->revealable()
                            ->maxLength(255),
                    ])
                    ->columns(2),

                Section::make('OSE / PSE')
                    ->schema([
                        TextInput::make('ose_endpoint')
                            ->label('Endpoint del OSE / PSE')
                            ->placeholder('https://ose.ejemplo.com/api')
                            ->url()
                            ->maxLength(255),
                        TextInput::make('ose_username')
                            ->label('Usuario OSE')
                            ->maxLength(255),
                        TextInput::make('ose_password')
                            ->label('Contraseña OSE')
                            ->password()
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->autocomplete('new-password')
                            ->revealable()
                            ->maxLength(255),
                    ])
                    ->columns(2),

                Section::make('SIRE (credenciales API)')
                    ->description('Se usan para descargar RVIE/RCE desde SUNAT. Se guardan cifradas.')
                    ->schema([
                        TextInput::make('sol_user')
                            ->label('Usuario SOL secundario')
                            ->helperText('Solo el usuario secundario, sin el RUC.')
                            ->maxLength(50),
                        TextInput::make('sol_password')
                            ->label('Clave SOL del usuario secundario')
                            ->password()
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->autocomplete('new-password')
                            ->revealable()
                            ->maxLength(255),
                        TextInput::make('sire_client_id')
                            ->label('Client ID (API SUNAT)')
                            ->maxLength(255),
                        TextInput::make('sire_client_secret')
                            ->label('Client Secret (API SUNAT)')
                            ->password()
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->autocomplete('new-password')
                            ->revealable()
                            ->maxLength(255),
                    ])
                    ->columns(2),

                Section::make('Lectura de facturas (Gemini)')
                    ->description('Clave de Google AI Studio para leer fotos y PDFs de compras. Se guarda cifrada. Si se acaba la cuota, el sistema pasa a ingreso manual.')
                    ->schema([
                        TextInput::make('gemini_api_key')
                            ->label('Clave API de Gemini')
                            ->password()
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->autocomplete('new-password')
                            ->revealable()
                            ->maxLength(255),
                    ]),

                Section::make('Configuración SUNAT')
                    ->schema([
                        Select::make('sunat_mode')
                            ->label('Modo SUNAT')
                            ->options([
                                'beta'       => 'Beta (pruebas)',
                                'production' => 'Producción',
                            ])
                            ->default('beta')
                            ->required(),
                        TextInput::make('default_series_factura')
                            ->label('Serie predeterminada Factura')
                            ->default('F001')
                            ->maxLength(4),
                        TextInput::make('default_series_boleta')
                            ->label('Serie predeterminada Boleta')
                            ->default('B001')
                            ->maxLength(4),
                    ])
                    ->columns(2),
            ])->columns(1);
    }
}
