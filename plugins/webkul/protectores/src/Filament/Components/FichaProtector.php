<?php

namespace Webkul\Protectores\Filament\Components;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Unique;
use Webkul\Product\Enums\ProductType;
use Webkul\Protectores\Models\Adicional;
use Webkul\Protectores\Models\Material;
use Webkul\Protectores\Models\ModeloEquipo;

class FichaProtector
{
    public static function make(): Section
    {
        return Section::make('Ficha de protector')
            ->description('Vincula un mismo SKU a todos los equipos compatibles.')
            ->collapsible()
            ->visible(fn (Get $get): bool => in_array($get('type'), [ProductType::GOODS, ProductType::GOODS->value], true))
            ->schema([
                Select::make('modelosCompatibles')
                    ->label('Marcas y modelos compatibles')
                    ->multiple()
                    ->relationship('modelosCompatibles', 'modelo')
                    ->getOptionLabelFromRecordUsing(fn (ModeloEquipo $record): string => "{$record->marca} {$record->modelo}")
                    ->searchable(['marca', 'modelo'])
                    ->preload()
                    ->createOptionForm([
                        TextInput::make('marca')->label('Marca del equipo')->required()->maxLength(100),
                        TextInput::make('modelo')->label('Modelo exacto')->required()->maxLength(100)
                            ->unique(table: ModeloEquipo::class, modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('marca', $get('marca')))
                            ->validationMessages(['unique' => 'Este modelo ya está registrado para esa marca.']),
                    ])
                    ->createOptionAction(fn (Action $action) => $action->authorize(fn (): bool => Gate::allows('create', ModeloEquipo::class)))
                    ->createOptionUsing(function (array $data): int {
                        Gate::authorize('create', ModeloEquipo::class);

                        return ModeloEquipo::firstOrCreate(['marca' => mb_strtoupper(trim((string) $data['marca']), 'UTF-8'), 'modelo' => mb_strtoupper(trim((string) $data['modelo']), 'UTF-8')])->getKey();
                    }),
                static::opciones('materialesProtector', 'Materiales', Material::class),
                static::opciones('adicionalesProtector', 'Adicionales', Adicional::class),
            ]);
    }

    private static function opciones(string $relation, string $label, string $model): Select
    {
        return Select::make($relation)
            ->label($label)
            ->multiple()
            ->relationship($relation, 'nombre')
            ->searchable()
            ->preload()
            ->createOptionForm([
                TextInput::make('nombre')->label('Nombre')->required()->maxLength(100)
                    ->unique(table: $model),
            ])
            ->createOptionAction(fn (Action $action) => $action->authorize(fn (): bool => Gate::allows('create', $model)))
            ->createOptionUsing(function (array $data) use ($model): int {
                Gate::authorize('create', $model);

                return $model::firstOrCreate(['nombre' => mb_strtoupper(trim((string) $data['nombre']), 'UTF-8')])->getKey();
            });
    }
}
