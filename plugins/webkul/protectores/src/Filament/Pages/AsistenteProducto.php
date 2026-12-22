<?php

namespace Webkul\Protectores\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;
use RuntimeException;
use Webkul\Product\Models\Product;
use Webkul\Protectores\Catalogo\Catalogo;
use Webkul\Protectores\Models\Adicional;
use Webkul\Protectores\Models\Ficha;
use Webkul\Protectores\Models\Material;
use Webkul\Protectores\Models\ModeloEquipo;
use Webkul\Protectores\Services\DuplicadosService;
use Webkul\Protectores\Services\FichaService;
use Webkul\Support\Support\AccesoAdministrador;

class AsistenteProducto extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-sparkles';

    protected static ?string $navigationLabel = 'Alta de producto';

    protected static ?string $title = 'Alta de producto (asistente)';

    protected static ?int $navigationSort = 30;

    protected string $view = 'protectores::asistente-producto';

    public static function canAccess(): bool
    {
        return AccesoAdministrador::permitido();
    }

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** @var array<int, array<string, mixed>> */
    public array $duplicados = [];

    public function mount(): void
    {
        $this->form->fill([]);
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('1. ¿Qué producto es?')
                    ->description('Empieza por la categoría. Los campos cambian según lo que elijas.')
                    ->schema([
                        Select::make('categoria')
                            ->label('Categoría (grupo)')
                            ->helperText('El grupo: sirve para pedir los datos correctos. Ej.: Insumo, Tinta, Cable.')
                            ->options(Catalogo::opcionesCategoria())
                            ->live()
                            ->afterStateUpdated(fn () => $this->duplicados = [])
                            ->required(),
                        TextInput::make('marca')
                            ->label('Marca')
                            ->helperText('Ejemplo: Samsung, Anker, Xiaomi, Genérico.')
                            ->maxLength(100)
                            ->required(),
                        Select::make('producto')
                            ->label('Producto (qué es)')
                            ->helperText('Elige el tipo según la categoría. Si no está, usa “Crear opción” y escríbelo. Nunca “Otro” a secas.')
                            ->options(fn (Get $get): array => Catalogo::opcionesProductosPara((string) $get('categoria')))
                            ->searchable()
                            ->createOptionForm([
                                TextInput::make('producto')
                                    ->label('Nuevo tipo de producto')
                                    ->placeholder('Ejemplo: Pasta térmica')
                                    ->maxLength(100)
                                    ->required(),
                            ])
                            ->createOptionUsing(fn (array $data): string => trim((string) $data['producto']))
                            ->createOptionAction(fn (Action $action) => $action->modalWidth('5xl'))
                            ->required(),
                        Textarea::make('descripcion')
                            ->label('Descripción (como lo llama el proveedor o tú)')
                            ->helperText('Ejemplo: "mica 20 pulgadas vidrio" o "protector pantalla tablet".')
                            ->rows(2)
                            ->maxLength(255),
                    ])->columns(2),

                Section::make('2. Detalles')
                    ->description('Solo aparecen los campos que esta categoría necesita.')
                    ->schema([
                        Select::make('equipos')
                            ->label('Equipo compatible')
                            ->helperText('Celular, tablet o laptop. Puedes elegir varios. Si no está, créalo con “Crear opción”.')
                            ->multiple()
                            ->searchable()
                            ->options(fn (): array => ModeloEquipo::query()->orderBy('marca')->orderBy('modelo')
                                ->get()->mapWithKeys(fn ($m) => [$m->id => "{$m->marca} {$m->modelo}"])->all())
                            ->createOptionForm([
                                TextInput::make('marca')
                                    ->label('Marca del equipo')
                                    ->placeholder('Ejemplo: Samsung')
                                    ->maxLength(100)
                                    ->required(),
                                TextInput::make('modelo')
                                    ->label('Modelo exacto')
                                    ->placeholder('Ejemplo: Galaxy A15')
                                    ->maxLength(100)
                                    ->required(),
                            ])
                            ->createOptionUsing(fn (array $data): int => ModeloEquipo::firstOrCreate([
                                'marca'  => mb_strtoupper(trim((string) $data['marca']), 'UTF-8'),
                                'modelo' => mb_strtoupper(trim((string) $data['modelo']), 'UTF-8'),
                            ])->id)
                            ->visible(fn (Get $get): bool => $this->tieneCampo($get, 'equipos'))
                            ->required(fn (Get $get): bool => $this->esRequerido($get, 'equipos')),
                        Select::make('material')
                            ->label('Material')
                            ->helperText('Si no está, créalo con “Crear opción”.')
                            ->searchable()
                            ->options(fn (): array => Material::query()->orderBy('nombre')->pluck('nombre', 'id')->all())
                            ->createOptionForm([
                                TextInput::make('nombre')
                                    ->label('Nombre del material')
                                    ->placeholder('Ejemplo: Film PET')
                                    ->maxLength(100)
                                    ->required(),
                            ])
                            ->createOptionUsing(fn (array $data): int => Material::firstOrCreate([
                                'nombre' => mb_strtoupper(trim((string) $data['nombre']), 'UTF-8'),
                            ])->id)
                            ->visible(fn (Get $get): bool => $this->tieneCampo($get, 'material'))
                            ->required(fn (Get $get): bool => $this->esRequerido($get, 'material')),
                        Select::make('adicionales')
                            ->label('Adicional')
                            ->helperText('Por ejemplo: MagSafe, kit de instalación. Opcional. Si no está, créalo con “Crear opción”.')
                            ->multiple()
                            ->searchable()
                            ->options(fn (): array => Adicional::query()->orderBy('nombre')->pluck('nombre', 'id')->all())
                            ->createOptionForm([
                                TextInput::make('nombre')
                                    ->label('Nombre del adicional')
                                    ->placeholder('Ejemplo: MagSafe')
                                    ->maxLength(100)
                                    ->required(),
                            ])
                            ->createOptionUsing(fn (array $data): int => Adicional::firstOrCreate([
                                'nombre' => mb_strtoupper(trim((string) $data['nombre']), 'UTF-8'),
                            ])->id)
                            ->visible(fn (Get $get): bool => $this->tieneCampo($get, 'adicionales')),
                        Select::make('atributos.cobertura')
                            ->label('Tipo de cobertura')
                            ->options(fn (Get $get): array => $this->opcionesLista($get, 'cobertura'))
                            ->createOptionForm([TextInput::make('valor')->label('Nuevo valor')->placeholder('Escribe el valor tal como es')->maxLength(50)->required()])
                            ->createOptionUsing(fn (array $data): string => mb_strtoupper(trim((string) $data['valor']), 'UTF-8'))
                            ->visible(fn (Get $get): bool => $this->tieneCampo($get, 'cobertura'))
                            ->required(fn (Get $get): bool => $this->esRequerido($get, 'cobertura')),
                        Select::make('atributos.conector')
                            ->label('Tipo de conector')
                            ->options(fn (Get $get): array => $this->opcionesLista($get, 'conector'))
                            ->createOptionForm([TextInput::make('valor')->label('Nuevo valor')->placeholder('Escribe el valor tal como es')->maxLength(50)->required()])
                            ->createOptionUsing(fn (array $data): string => mb_strtoupper(trim((string) $data['valor']), 'UTF-8'))
                            ->visible(fn (Get $get): bool => $this->tieneCampo($get, 'conector'))
                            ->required(fn (Get $get): bool => $this->esRequerido($get, 'conector')),
                        TextInput::make('atributos.modelo')
                            ->label('Modelo')
                            ->placeholder('Ejemplo: M90, DX110, M704-3')
                            ->maxLength(50)
                            ->visible(fn (Get $get): bool => $this->tieneCampo($get, 'modelo')),
                        Select::make('atributos.conexion')
                            ->label('Conexión')
                            ->options(fn (Get $get): array => $this->opcionesLista($get, 'conexion'))
                            ->createOptionForm([TextInput::make('valor')->label('Nuevo valor')->placeholder('Escribe el valor tal como es')->maxLength(50)->required()])
                            ->createOptionUsing(fn (array $data): string => mb_strtoupper(trim((string) $data['valor']), 'UTF-8'))
                            ->visible(fn (Get $get): bool => $this->tieneCampo($get, 'conexion'))
                            ->required(fn (Get $get): bool => $this->esRequerido($get, 'conexion')),
                        TextInput::make('atributos.tamano_pantalla')
                            ->label('Tamaño de pantalla')
                            ->placeholder('Ejemplo: 15.6"')
                            ->maxLength(20)
                            ->visible(fn (Get $get): bool => $this->tieneCampo($get, 'tamano_pantalla'))
                            ->required(fn (Get $get): bool => $this->esRequerido($get, 'tamano_pantalla')),
                        Select::make('atributos.conector_a')
                            ->label('Conector A')
                            ->options(fn (Get $get): array => $this->opcionesLista($get, 'conector_a'))
                            ->createOptionForm([TextInput::make('valor')->label('Nuevo valor')->placeholder('Escribe el valor tal como es')->maxLength(50)->required()])
                            ->createOptionUsing(fn (array $data): string => mb_strtoupper(trim((string) $data['valor']), 'UTF-8'))
                            ->visible(fn (Get $get): bool => $this->tieneCampo($get, 'conector_a'))
                            ->required(fn (Get $get): bool => $this->esRequerido($get, 'conector_a')),
                        Select::make('atributos.conector_b')
                            ->label('Conector B')
                            ->options(fn (Get $get): array => $this->opcionesLista($get, 'conector_b'))
                            ->createOptionForm([TextInput::make('valor')->label('Nuevo valor')->placeholder('Escribe el valor tal como es')->maxLength(50)->required()])
                            ->createOptionUsing(fn (array $data): string => mb_strtoupper(trim((string) $data['valor']), 'UTF-8'))
                            ->visible(fn (Get $get): bool => $this->tieneCampo($get, 'conector_b'))
                            ->required(fn (Get $get): bool => $this->esRequerido($get, 'conector_b')),
                        TextInput::make('atributos.codigo_modelo')
                            ->label('Código / modelo')
                            ->helperText('Ejemplo: T544120-AL, 664, BT5000.')
                            ->maxLength(50)
                            ->visible(fn (Get $get): bool => $this->tieneCampo($get, 'codigo_modelo'))
                            ->required(fn (Get $get): bool => $this->esRequerido($get, 'codigo_modelo')),
                        TextInput::make('atributos.presentacion')
                            ->label('Presentación')
                            ->placeholder('Ejemplo: Plomo, 120 ml, blíster')
                            ->maxLength(80)
                            ->visible(fn (Get $get): bool => $this->tieneCampo($get, 'presentacion')),
                        Select::make('atributos.color_tinta')
                            ->label('Color de tinta')
                            ->options(fn (Get $get): array => $this->opcionesLista($get, 'color_tinta'))
                            ->createOptionForm([TextInput::make('valor')->label('Nuevo valor')->placeholder('Escribe el valor tal como es')->maxLength(50)->required()])
                            ->createOptionUsing(fn (array $data): string => mb_strtoupper(trim((string) $data['valor']), 'UTF-8'))
                            ->visible(fn (Get $get): bool => $this->tieneCampo($get, 'color_tinta'))
                            ->required(fn (Get $get): bool => $this->esRequerido($get, 'color_tinta')),
                        TextInput::make('atributos.compatibilidad')
                            ->label('Compatibilidad (impresora)')
                            ->placeholder('Ejemplo: L3110')
                            ->maxLength(100)
                            ->visible(fn (Get $get): bool => $this->tieneCampo($get, 'compatibilidad')),
                        TextInput::make('atributos.capacidad')
                            ->label('Capacidad')
                            ->placeholder('Ejemplo: 64GB, 20000mAh')
                            ->maxLength(30)
                            ->visible(fn (Get $get): bool => $this->tieneCampo($get, 'capacidad'))
                            ->required(fn (Get $get): bool => $this->esRequerido($get, 'capacidad')),
                        Select::make('atributos.interfaz')
                            ->label('Interfaz')
                            ->options(fn (Get $get): array => $this->opcionesLista($get, 'interfaz'))
                            ->createOptionForm([TextInput::make('valor')->label('Nuevo valor')->placeholder('Escribe el valor tal como es')->maxLength(50)->required()])
                            ->createOptionUsing(fn (array $data): string => mb_strtoupper(trim((string) $data['valor']), 'UTF-8'))
                            ->visible(fn (Get $get): bool => $this->tieneCampo($get, 'interfaz')),
                        TextInput::make('atributos.puertos')
                            ->label('Puertos incluidos')
                            ->placeholder('Ejemplo: USB 3.0 x2, HDMI, Ethernet')
                            ->maxLength(120)
                            ->visible(fn (Get $get): bool => $this->tieneCampo($get, 'puertos')),
                        TextInput::make('atributos.color')
                            ->label('Color')
                            ->maxLength(50)
                            ->visible(fn (Get $get): bool => $this->tieneCampo($get, 'color')),
                        TextInput::make('atributos.potencia')
                            ->label('Potencia (W)')
                            ->maxLength(20)
                            ->visible(fn (Get $get): bool => $this->tieneCampo($get, 'potencia')),
                        TextInput::make('atributos.longitud')
                            ->label('Longitud')
                            ->placeholder('Ejemplo: 1 m')
                            ->maxLength(20)
                            ->visible(fn (Get $get): bool => $this->tieneCampo($get, 'longitud')),
                    ])->columns(2),

                Section::make('3. Precios')
                    ->schema([
                        TextInput::make('precio_compra')
                            ->label('Precio de compra con IGV (S/)')
                            ->helperText('Tal como aparece en la factura. El costo en inventario se guarda sin IGV.')
                            ->numeric()
                            ->minValue(0.01)
                            ->required(),
                        TextInput::make('precio_venta')
                            ->label('Precio de venta (S/)')
                            ->numeric()
                            ->minValue(0.01)
                            ->required(),
                    ])->columns(2),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('buscarDuplicados')
                ->label('Revisar si ya existe')
                ->icon('heroicon-o-magnifying-glass')
                ->color('gray')
                ->action('buscarDuplicados'),
            Action::make('guardar')
                ->label('Guardar como borrador')
                ->icon('heroicon-o-document-check')
                ->color('primary')
                ->action('guardarBorrador'),
        ];
    }

    public function buscarDuplicados(): void
    {
        $datos = $this->form->getState();
        $this->duplicados = app(DuplicadosService::class)->buscar($datos)->all();

        if (! $this->duplicados) {
            Notification::make()->title('No encontré productos parecidos')->body('Puedes guardarlo como borrador.')->success()->send();

            return;
        }

        Notification::make()
            ->title('Hay productos parecidos')
            ->body('Revisa la lista de abajo antes de guardar. Si es el mismo, no lo crees de nuevo.')
            ->warning()
            ->persistent()
            ->send();
    }

    public function guardarBorrador(): void
    {
        abort_unless(AccesoAdministrador::permitido(), 403);
        $datos = $this->form->getState();

        try {
            $ficha = app(FichaService::class)->crearBorrador($datos, 'asistente');
        } catch (RuntimeException $e) {
            Notification::make()->title('Falta información')->body($e->getMessage())->danger()->persistent()->send();

            return;
        }

        Notification::make()
            ->title('Guardado como borrador')
            ->body("{$ficha->producto->name}. Quedará pendiente hasta que lo apruebes abajo.")
            ->success()
            ->send();

        $this->form->fill([]);
        $this->duplicados = [];
    }

    public function aprobar(int $fichaId): void
    {
        abort_unless(AccesoAdministrador::permitido(), 403);

        $ficha = Ficha::query()->findOrFail($fichaId);

        try {
            app(FichaService::class)->aprobar($ficha);
        } catch (RuntimeException $e) {
            Notification::make()->title('No se pudo aprobar')->body($e->getMessage())->danger()->persistent()->send();

            return;
        }

        Notification::make()->title('Producto aprobado')->body('Ya se puede vender y tiene stock.')->success()->send();
    }

    /**
     * @return Collection<int, Ficha>
     */
    public function unirCon(int $fichaId, int $productoId): void
    {
        abort_unless(AccesoAdministrador::permitido(), 403);

        $borrador = Ficha::query()->findOrFail($fichaId);
        $destino = Product::query()->findOrFail($productoId);

        try {
            app(FichaService::class)->unir($borrador, $destino);
        } catch (RuntimeException $e) {
            Notification::make()->title('No se pudo unir')->body($e->getMessage())->danger()->persistent()->send();

            return;
        }

        Notification::make()->title('Unido')->body("Se descartó el borrador. Quedó como «{$destino->name}».")->success()->send();
    }

    /**
     * Aprobados que se parecen a un borrador (para ofrecer "es el mismo que...").
     *
     * @return array<int, array<string, mixed>>
     */
    public function parecidosA(Ficha $ficha): array
    {
        $datos = app(FichaService::class)->datosDeFicha($ficha);
        $datos['descripcion'] = $ficha->producto->name;

        return app(DuplicadosService::class)->buscar($datos)
            ->filter(fn (array $c): bool => $c['estado'] === Ficha::APROBADO && $c['product_id'] !== $ficha->product_id)
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, Ficha>
     */
    public function borradores()
    {
        return Ficha::query()->with('producto')->where('estado', Ficha::BORRADOR)->latest()->get();
    }

    private function tieneCampo(Get $get, string $clave): bool
    {
        return array_key_exists($clave, Catalogo::campos((string) $get('categoria')));
    }

    private function esRequerido(Get $get, string $clave): bool
    {
        return (bool) (Catalogo::campos((string) $get('categoria'))[$clave]['requerido'] ?? false);
    }

    /**
     * @return array<string, string>
     */
    private function opcionesLista(Get $get, string $clave): array
    {
        $opciones = Catalogo::campos((string) $get('categoria'))[$clave]['opciones'] ?? [];

        return array_combine($opciones, $opciones) ?: [];
    }
}
