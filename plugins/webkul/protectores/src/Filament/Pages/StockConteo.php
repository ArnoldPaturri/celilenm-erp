<?php

namespace Webkul\Protectores\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Webkul\Inventory\Models\Product;
use Webkul\Inventory\Models\ProductQuantity;
use Webkul\Inventory\Models\Warehouse;
use Webkul\Protectores\Filament\Clusters\Protectores;
use Webkul\Protectores\Models\Ficha;

class StockConteo extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = 'Stock y conteo';

    protected static ?string $title = 'Stock y conteo de la tienda';

    protected static ?string $cluster = Protectores::class;

    protected static ?int $navigationSort = 81;

    protected string $view = 'protectores::stock-conteo';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Product::query()
                    ->whereIn('id', Ficha::query()->where('estado', Ficha::APROBADO)->select('product_id'))
                    ->where('is_storable', true)
                    ->withSum([
                        'quantities as stock_tienda' => fn ($query) => $query
                            ->where('location_id', $this->ubicacionId())
                            ->whereNull('lot_id')
                            ->whereNull('package_id'),
                    ], 'quantity')
            )
            ->columns([
                TextColumn::make('name')
                    ->label('Producto')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('stock_tienda')
                    ->label('En tienda')
                    ->state(fn (Product $record): float => (float) ($record->stock_tienda ?? 0))
                    ->numeric(decimalPlaces: 0)
                    ->badge()
                    ->color(fn ($state): string => (float) $state > 0 ? 'success' : 'danger')
                    ->sortable(),
                TextColumn::make('price')
                    ->label('Precio de venta (S/)')
                    ->money('PEN')
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('contar')
                    ->label('Contar')
                    ->icon('heroicon-o-pencil-square')
                    ->modalHeading(fn (Product $record): string => 'Contar: '.$record->name)
                    ->modalDescription('Escribe cuántas unidades hay físicamente en la tienda. Si no coincide con el sistema, se corrige y queda un registro del ajuste.')
                    ->modalSubmitActionLabel('Guardar conteo')
                    ->fillForm(fn (Product $record): array => [
                        'cantidad' => (float) ($record->stock_tienda ?? 0),
                    ])
                    ->schema([
                        TextInput::make('cantidad')
                            ->label('Unidades que hay')
                            ->numeric()
                            ->minValue(0)
                            ->required()
                            ->autofocus(),
                    ])
                    ->action(fn (Product $record, array $data) => $this->contar($record, (float) $data['cantidad'])),
            ])
            ->paginated([25, 50, 100])
            ->defaultSort('name')
            ->emptyStateHeading('Todavía no hay productos aprobados')
            ->emptyStateDescription('Cuando apruebes un producto en el catálogo, aparecerá aquí para contar.');
    }

    private function contar(Product $producto, float $cantidad): void
    {
        $ubicacionId = $this->ubicacionId();

        $registro = ProductQuantity::query()
            ->where('product_id', $producto->id)
            ->where('location_id', $ubicacionId)
            ->whereNull('lot_id')
            ->whereNull('package_id')
            ->first();

        $anterior = $registro ? (float) $registro->quantity : 0.0;
        $diferencia = round($cantidad - $anterior, 4);

        if ($registro) {
            if (abs($diferencia) < 0.0001) {
                Notification::make()
                    ->title('Sin cambios')
                    ->body("{$producto->name}: el sistema ya tenía {$anterior}.")
                    ->info()
                    ->send();

                return;
            }

            $registro->update([
                'quantity'                => $cantidad,
                'inventory_diff_quantity' => $diferencia,
            ]);
        } else {
            ProductQuantity::query()->create([
                'product_id'              => $producto->id,
                'location_id'             => $ubicacionId,
                'company_id'              => $producto->company_id ?: Auth::user()?->default_company_id,
                'creator_id'              => Auth::id(),
                'quantity'                => $cantidad,
                'inventory_diff_quantity' => $cantidad,
            ]);
        }

        $signo = $diferencia > 0 ? '+' : '';
        Notification::make()
            ->title('Conteo guardado')
            ->body("{$producto->name}: ahora hay {$cantidad}. Diferencia: {$signo}{$diferencia}.")
            ->success()
            ->send();
    }

    private function ubicacionId(): int
    {
        return (int) (Warehouse::query()
            ->where('company_id', Auth::user()?->default_company_id)
            ->value('lot_stock_location_id')
            ?: Warehouse::query()->value('lot_stock_location_id'));
    }
}
