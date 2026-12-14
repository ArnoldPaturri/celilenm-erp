<?php

namespace Webkul\Peru\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Url;
use RuntimeException;
use Webkul\Account\Models\Account;
use Webkul\Account\Models\Journal;
use Webkul\Account\Models\Move;
use Webkul\Account\Models\MoveLine;
use Webkul\Account\Models\Partner;
use Webkul\Account\Models\Tax;
use Webkul\Peru\Filament\Clusters\Peru;
use Webkul\Peru\Models\ComprobanteCompra;
use Webkul\Peru\Services\RecepcionCompraService;
use Webkul\Peru\Support\AccesoAdministrador;
use Webkul\Product\Models\Product;
use Webkul\Protectores\Catalogo\Catalogo;
use Webkul\Protectores\Models\Adicional;
use Webkul\Protectores\Models\Ficha;
use Webkul\Protectores\Models\Material;
use Webkul\Protectores\Models\ModeloEquipo;
use Webkul\Protectores\Services\AliasService;
use Webkul\Protectores\Services\FichaService;
use Webkul\Support\Models\Company;

class RevisarComprobante extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationLabel = 'Revisar comprobantes';

    protected static ?string $title = 'Revisar comprobantes de compra';

    protected static ?string $cluster = Peru::class;

    protected static ?int $navigationSort = 16;

    protected string $view = 'peru::filament.pages.revisar-comprobante';

    #[Url(as: 'comprobante')]
    public ?int $comprobanteId = null;

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return AccesoAdministrador::permitido();
    }

    public function mount(): void
    {
        if ($this->comprobanteId) {
            $this->cargarFormulario();
        }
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
                Section::make('Datos del comprobante')
                    ->schema([
                        Select::make('partner_id')
                            ->label('Proveedor')
                            ->searchable()
                            ->options(fn (): array => Partner::query()->orderBy('name')->limit(500)->pluck('name', 'id')->all())
                            ->required(),
                        TextInput::make('ref')
                            ->label('Serie y número')
                            ->required()
                            ->maxLength(50),
                        DatePicker::make('invoice_date')
                            ->label('Fecha')
                            ->required(),
                        TextInput::make('subtotal')
                            ->label('Subtotal sin IGV (S/)')
                            ->numeric()
                            ->minValue(0)
                            ->helperText('Total gravado impreso en la factura. Si lo dejas vacío, se calcula desde las líneas.'),
                        TextInput::make('igv')
                            ->label('IGV (S/)')
                            ->numeric()
                            ->minValue(0)
                            ->helperText('IGV impreso en la factura. Si lo dejas vacío, se calcula desde las líneas.'),
                        Toggle::make('ingresa_stock')
                            ->label('Ingresar al inventario')
                            ->helperText('Apágalo en compras históricas ya vendidas: solo se registrará la factura para conciliar SIRE.')
                            ->default(true)
                            ->inline(false),
                    ])->columns(2),

                Section::make('Productos del comprobante')
                    ->description('Revisa cada línea. Si el producto sugerido no es el correcto, elige el correcto. Lo que confirmes se recuerda para la próxima vez.')
                    ->schema([
                        Repeater::make('lineas')
                            ->addable()
                            ->addActionLabel('Agregar línea')
                            ->deletable()
                            ->reorderable(false)
                            ->columns(2)
                            ->schema([
                                Textarea::make('descripcion')
                                    ->label('Lo que dice la factura')
                                    ->placeholder('Descripción según la factura')
                                    ->rows(2)
                                    ->columnSpanFull(),
                                Select::make('producto_id')
                                    ->columnSpanFull()
                                    ->label('Nuestro producto')
                                    ->helperText('Elige uno existente o usa “Crear opción” para registrarlo aquí mismo. Quedará aprobado y seleccionado.')
                                    ->searchable()
                                    ->options(fn (): array => $this->opcionesProductos())
                                    ->createOptionForm([
                                        Select::make('categoria')
                                            ->label('Categoría (grupo)')
                                            ->helperText('El grupo: sirve para pedir los datos correctos.')
                                            ->options(Catalogo::opcionesCategoria())
                                            ->live()
                                            ->required(),
                                        TextInput::make('marca')
                                            ->label('Marca')
                                            ->placeholder('Ejemplo: Epson, Samsung, Genérico')
                                            ->maxLength(100)
                                            ->required(),
                                        Select::make('producto')
                                            ->label('Producto (qué es)')
                                            ->helperText('Elige el tipo según la categoría. Si no está, crea la opción. Nunca “Otro” a secas.')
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
                                        Select::make('equipos')
                                            ->label('Equipo compatible')
                                            ->helperText('Si no está, créalo con “Crear opción”.')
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
                                            ->visible(fn (Get $get): bool => array_key_exists('equipos', Catalogo::campos((string) $get('categoria'))))
                                            ->required(fn (Get $get): bool => (bool) (Catalogo::campos((string) $get('categoria'))['equipos']['requerido'] ?? false)),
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
                                            ->visible(fn (Get $get): bool => array_key_exists('material', Catalogo::campos((string) $get('categoria'))))
                                            ->required(fn (Get $get): bool => (bool) (Catalogo::campos((string) $get('categoria'))['material']['requerido'] ?? false)),
                                        Select::make('adicionales')
                                            ->label('Adicional')
                                            ->helperText('Si no está, créalo con “Crear opción”.')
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
                                            ->visible(fn (Get $get): bool => array_key_exists('adicionales', Catalogo::campos((string) $get('categoria')))),
                                        TextInput::make('atributos.tamano_pantalla')
                                            ->label('Tamaño de pantalla')
                                            ->placeholder('Ejemplo: 15.6"')
                                            ->maxLength(20)
                                            ->visible(fn (Get $get): bool => array_key_exists('tamano_pantalla', Catalogo::campos((string) $get('categoria'))))
                                            ->required(fn (Get $get): bool => (bool) (Catalogo::campos((string) $get('categoria'))['tamano_pantalla']['requerido'] ?? false)),
                                        Select::make('atributos.cobertura')
                                            ->label('Tipo de cobertura')
                                            ->options(fn (Get $get): array => $this->opcionesListaCategoria((string) $get('categoria'), 'cobertura'))
                                            ->createOptionForm([TextInput::make('valor')->label('Nuevo valor')->placeholder('Escribe el valor tal como es')->maxLength(50)->required()])
                                            ->createOptionUsing(fn (array $data): string => mb_strtoupper(trim((string) $data['valor']), 'UTF-8'))
                                            ->visible(fn (Get $get): bool => array_key_exists('cobertura', Catalogo::campos((string) $get('categoria'))))
                                            ->required(fn (Get $get): bool => (bool) (Catalogo::campos((string) $get('categoria'))['cobertura']['requerido'] ?? false)),
                                        Select::make('atributos.conector')
                                            ->label('Conector')
                                            ->options(fn (Get $get): array => $this->opcionesListaCategoria((string) $get('categoria'), 'conector'))
                                            ->createOptionForm([TextInput::make('valor')->label('Nuevo valor')->placeholder('Escribe el valor tal como es')->maxLength(50)->required()])
                                            ->createOptionUsing(fn (array $data): string => mb_strtoupper(trim((string) $data['valor']), 'UTF-8'))
                                            ->visible(fn (Get $get): bool => array_key_exists('conector', Catalogo::campos((string) $get('categoria'))))
                                            ->required(fn (Get $get): bool => (bool) (Catalogo::campos((string) $get('categoria'))['conector']['requerido'] ?? false)),
                                        Select::make('atributos.conector_a')
                                            ->label('Conector A')
                                            ->options(fn (Get $get): array => $this->opcionesListaCategoria((string) $get('categoria'), 'conector_a'))
                                            ->createOptionForm([TextInput::make('valor')->label('Nuevo valor')->placeholder('Escribe el valor tal como es')->maxLength(50)->required()])
                                            ->createOptionUsing(fn (array $data): string => mb_strtoupper(trim((string) $data['valor']), 'UTF-8'))
                                            ->visible(fn (Get $get): bool => array_key_exists('conector_a', Catalogo::campos((string) $get('categoria'))))
                                            ->required(fn (Get $get): bool => (bool) (Catalogo::campos((string) $get('categoria'))['conector_a']['requerido'] ?? false)),
                                        Select::make('atributos.conector_b')
                                            ->label('Conector B')
                                            ->options(fn (Get $get): array => $this->opcionesListaCategoria((string) $get('categoria'), 'conector_b'))
                                            ->createOptionForm([TextInput::make('valor')->label('Nuevo valor')->placeholder('Escribe el valor tal como es')->maxLength(50)->required()])
                                            ->createOptionUsing(fn (array $data): string => mb_strtoupper(trim((string) $data['valor']), 'UTF-8'))
                                            ->visible(fn (Get $get): bool => array_key_exists('conector_b', Catalogo::campos((string) $get('categoria'))))
                                            ->required(fn (Get $get): bool => (bool) (Catalogo::campos((string) $get('categoria'))['conector_b']['requerido'] ?? false)),
                                        TextInput::make('atributos.modelo')
                                            ->label('Modelo')
                                            ->placeholder('Ejemplo: M90, DX110')
                                            ->maxLength(50)
                                            ->visible(fn (Get $get): bool => array_key_exists('modelo', Catalogo::campos((string) $get('categoria')))),
                                        Select::make('atributos.conexion')
                                            ->label('Conexión')
                                            ->options(fn (Get $get): array => $this->opcionesListaCategoria((string) $get('categoria'), 'conexion'))
                                            ->createOptionForm([TextInput::make('valor')->label('Nuevo valor')->placeholder('Escribe el valor tal como es')->maxLength(50)->required()])
                                            ->createOptionUsing(fn (array $data): string => mb_strtoupper(trim((string) $data['valor']), 'UTF-8'))
                                            ->visible(fn (Get $get): bool => array_key_exists('conexion', Catalogo::campos((string) $get('categoria'))))
                                            ->required(fn (Get $get): bool => (bool) (Catalogo::campos((string) $get('categoria'))['conexion']['requerido'] ?? false)),
                                        TextInput::make('atributos.codigo_modelo')
                                            ->label('Código / modelo')
                                            ->placeholder('Ejemplo: T544120-AL, 664')
                                            ->maxLength(50)
                                            ->visible(fn (Get $get): bool => array_key_exists('codigo_modelo', Catalogo::campos((string) $get('categoria'))))
                                            ->required(fn (Get $get): bool => (bool) (Catalogo::campos((string) $get('categoria'))['codigo_modelo']['requerido'] ?? false)),
                                        TextInput::make('atributos.presentacion')
                                            ->label('Presentación')
                                            ->placeholder('Ejemplo: Plomo, 120 ml, blíster')
                                            ->maxLength(80)
                                            ->visible(fn (Get $get): bool => array_key_exists('presentacion', Catalogo::campos((string) $get('categoria')))),
                                        Select::make('atributos.color_tinta')
                                            ->label('Color de tinta')
                                            ->options(fn (Get $get): array => $this->opcionesListaCategoria((string) $get('categoria'), 'color_tinta'))
                                            ->createOptionForm([TextInput::make('valor')->label('Nuevo valor')->placeholder('Escribe el valor tal como es')->maxLength(50)->required()])
                                            ->createOptionUsing(fn (array $data): string => mb_strtoupper(trim((string) $data['valor']), 'UTF-8'))
                                            ->visible(fn (Get $get): bool => array_key_exists('color_tinta', Catalogo::campos((string) $get('categoria'))))
                                            ->required(fn (Get $get): bool => (bool) (Catalogo::campos((string) $get('categoria'))['color_tinta']['requerido'] ?? false)),
                                        TextInput::make('atributos.compatibilidad')
                                            ->label('Compatibilidad (impresora)')
                                            ->placeholder('Ejemplo: L3110')
                                            ->maxLength(100)
                                            ->visible(fn (Get $get): bool => array_key_exists('compatibilidad', Catalogo::campos((string) $get('categoria')))),
                                        TextInput::make('atributos.capacidad')
                                            ->label('Capacidad')
                                            ->placeholder('Ejemplo: 64GB, 20000mAh')
                                            ->maxLength(30)
                                            ->visible(fn (Get $get): bool => array_key_exists('capacidad', Catalogo::campos((string) $get('categoria'))))
                                            ->required(fn (Get $get): bool => (bool) (Catalogo::campos((string) $get('categoria'))['capacidad']['requerido'] ?? false)),
                                        Select::make('atributos.interfaz')
                                            ->label('Interfaz')
                                            ->options(fn (Get $get): array => $this->opcionesListaCategoria((string) $get('categoria'), 'interfaz'))
                                            ->createOptionForm([TextInput::make('valor')->label('Nuevo valor')->placeholder('Escribe el valor tal como es')->maxLength(50)->required()])
                                            ->createOptionUsing(fn (array $data): string => mb_strtoupper(trim((string) $data['valor']), 'UTF-8'))
                                            ->visible(fn (Get $get): bool => array_key_exists('interfaz', Catalogo::campos((string) $get('categoria')))),
                                        TextInput::make('atributos.puertos')
                                            ->label('Puertos incluidos')
                                            ->maxLength(120)
                                            ->visible(fn (Get $get): bool => array_key_exists('puertos', Catalogo::campos((string) $get('categoria')))),
                                        TextInput::make('atributos.color')
                                            ->label('Color')
                                            ->maxLength(50)
                                            ->visible(fn (Get $get): bool => array_key_exists('color', Catalogo::campos((string) $get('categoria')))),
                                        TextInput::make('atributos.potencia')
                                            ->label('Potencia (W)')
                                            ->maxLength(20)
                                            ->visible(fn (Get $get): bool => array_key_exists('potencia', Catalogo::campos((string) $get('categoria')))),
                                        TextInput::make('atributos.longitud')
                                            ->label('Longitud')
                                            ->placeholder('Ejemplo: 1.5 m')
                                            ->maxLength(20)
                                            ->visible(fn (Get $get): bool => array_key_exists('longitud', Catalogo::campos((string) $get('categoria')))),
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
                                    ])
                                    ->createOptionUsing(function (array $data): int {
                                        $servicio = app(FichaService::class);
                                        $ficha = $servicio->crearBorrador([
                                            'categoria'     => $data['categoria'],
                                            'marca'         => $data['marca'],
                                            'producto'      => $data['producto'] ?? null,
                                            'precio_compra' => $data['precio_compra'],
                                            'precio_venta'  => $data['precio_venta'],
                                            'equipos'       => $data['equipos'] ?? [],
                                            'material'      => $data['material'] ?? null,
                                            'adicionales'   => $data['adicionales'] ?? [],
                                            'atributos'     => collect($data['atributos'] ?? [])->filter(fn ($v): bool => filled($v))->all(),
                                        ], 'revision');
                                        $servicio->aprobar($ficha);

                                        return $ficha->product_id;
                                    })
                                    ->required(),
                                TextInput::make('cantidad')
                                    ->label('Cantidad')
                                    ->numeric()
                                    ->minValue(0.01)
                                    ->required(),
                                TextInput::make('precio_unitario')
                                    ->label('Precio unitario mostrado (S/)')
                                    ->helperText('Tal como aparece en la factura, con IGV. El costo se guarda sin IGV.')
                                    ->numeric()
                                    ->minValue(0)
                                    ->required(),
                                TextInput::make('codigo_proveedor')
                                    ->label('Código del proveedor')
                                    ->placeholder('Ejemplo: T544120-AL')
                                    ->maxLength(80),
                            ]),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        if (! $this->comprobanteId) {
            return [];
        }

        return [
            Action::make('confirmar')
                ->label('Confirmar y registrar compra')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->modalDescription('Se creará la factura de proveedor separando subtotal e IGV. Si “Ingresar al inventario” está activo, también entrará stock; si está apagado (compra histórica), solo quedará el registro para conciliar SIRE. El comprobante quedará adjunto.')
                ->action('confirmar'),
            Action::make('crearProductos')
                ->label('Crear productos de las líneas')
                ->icon('heroicon-o-sparkles')
                ->color('warning')
                ->visible(fn (): bool => $this->filasSinProducto() !== [])
                ->modalHeading('Crear los productos que faltan')
                ->modalDescription('Elige la categoría, el producto y la marca de cada línea. Se crearán aprobados y quedarán seleccionados en la factura. Después confirma la compra.')
                ->modalWidth('4xl')
                ->modalSubmitActionLabel('Crear y seleccionar')
                ->fillForm(fn (): array => ['filas' => $this->filasSinProducto()])
                ->schema([
                    Repeater::make('filas')
                        ->label('Líneas sin producto')
                        ->addable(false)
                        ->deletable(false)
                        ->reorderable(false)
                        ->columns(2)
                        ->schema([
                            Textarea::make('descripcion')
                                ->label('Lo que dice la factura')
                                ->rows(2)
                                ->disabled()
                                ->dehydrated()
                                ->columnSpanFull(),
                            Select::make('categoria')
                                ->label('Categoría (grupo)')
                                ->options(Catalogo::opcionesCategoria())
                                ->live()
                                ->required(),
                            Select::make('producto')
                                ->label('Producto (qué es)')
                                ->options(fn (Get $get): array => Catalogo::opcionesProductosPara((string) $get('categoria')))
                                ->searchable()
                                ->required(),
                            TextInput::make('marca')
                                ->label('Marca')
                                ->placeholder('Ejemplo: Epson, Genérico')
                                ->maxLength(100)
                                ->required(),
                            TextInput::make('detalle')
                                ->label('Detalle (color, modelo, presentación)')
                                ->maxLength(120),
                            TextInput::make('precio_compra')
                                ->label('Precio de compra con IGV (S/)')
                                ->numeric()
                                ->minValue(0.01)
                                ->required(),
                            TextInput::make('margen')
                                ->label('Ganancia (%)')
                                ->numeric()
                                ->minValue(0)
                                ->default(40)
                                ->required(),
                        ]),
                ])
                ->action(function (array $data): void {
                    $servicio = app(FichaService::class);
                    $creados = 0;
                    $errores = [];

                    foreach ($data['filas'] ?? [] as $fila) {
                        $precioCompra = (float) ($fila['precio_compra'] ?? 0);
                        $margen = (float) ($fila['margen'] ?? 40);
                        $precioVenta = round($precioCompra * (1 + ($margen / 100)), 2);

                        try {
                            $ficha = $servicio->crearAprobadoDesdeCompra([
                                'categoria'     => $fila['categoria'],
                                'producto'      => $fila['producto'],
                                'marca'         => $fila['marca'],
                                'detalle'       => $fila['detalle'] ?? null,
                                'precio_compra' => $precioCompra,
                                'precio_venta'  => $precioVenta,
                                'origen'        => 'revision',
                            ]);

                            $this->asignarProductoALinea((string) ($fila['descripcion'] ?? ''), (int) $ficha->product_id);
                            $creados++;
                        } catch (\Throwable $exception) {
                            $errores[] = ($fila['descripcion'] ?? 'Línea').': '.$exception->getMessage();
                        }
                    }

                    $this->form->fill($this->data);

                    $notification = Notification::make()
                        ->title("Productos creados: {$creados}");

                    if ($errores) {
                        $notification
                            ->body('No se pudieron crear: '.implode(' | ', $errores))
                            ->warning()
                            ->persistent();
                    } else {
                        $notification
                            ->body('Ya están aprobados y seleccionados en las líneas. Revisa precios y confirma la compra.')
                            ->success();
                    }

                    $notification->send();
                }),
        ];
    }

    public function seleccionar(int $id): void
    {
        $this->comprobanteId = $id;
        $this->cargarFormulario();
    }

    public function confirmar(): void
    {
        $comprobante = $this->comprobante();
        $datos = $this->form->getState();

        try {
            $move = $this->crearCompra($comprobante, $datos);
        } catch (RuntimeException $e) {
            Notification::make()->title('No se pudo registrar')->body($e->getMessage())->danger()->persistent()->send();

            return;
        }

        Notification::make()
            ->title('Compra registrada')
            ->body(($datos['ingresa_stock'] ?? true)
                ? 'Quedó como borrador de factura de proveedor, con el comprobante adjunto y el stock ingresado.'
                : 'Quedó como borrador de factura de proveedor (histórica, sin ingreso de stock), con el comprobante adjunto.')
            ->success()
            ->send();

        $siguiente = ComprobanteCompra::query()
            ->whereIn('status', [ComprobanteCompra::LEIDO, ComprobanteCompra::MANUAL])
            ->orderBy('id')
            ->first();

        $this->redirect($siguiente
            ? self::getUrl(['comprobante' => $siguiente->id], panel: 'admin')
            : SubirComprobante::getUrl(panel: 'admin'));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function pendientes(): array
    {
        return ComprobanteCompra::query()
            ->whereIn('status', [ComprobanteCompra::LEIDO, ComprobanteCompra::MANUAL])
            ->latest()
            ->get()
            ->all();
    }

    private function cargarFormulario(): void
    {
        $comprobante = $this->comprobante();
        $extraido = $comprobante->extraido ?? [];

        $partnerId = filled($extraido['proveedor_ruc'] ?? null)
            ? Partner::query()->where('tax_id', $extraido['proveedor_ruc'])->value('id')
            : null;

        $fecha = $extraido['fecha'] ?? now()->format('Y-m-d');
        $esPasada = false;
        try {
            $esPasada = Carbon::parse($fecha)->lt(now()->startOfDay());
        } catch (\Throwable) {
            $esPasada = false;
        }

        $this->form->fill([
            'partner_id'    => $partnerId,
            'ref'           => $this->normalizarReferencia($extraido['serie_numero'] ?? null),
            'invoice_date'  => $fecha,
            'subtotal'      => $extraido['subtotal'] ?? null,
            'igv'           => $extraido['igv'] ?? null,
            'ingresa_stock' => $esPasada ? false : ($comprobante->ingresa_stock ?? true),
            'lineas'        => collect($extraido['lineas'] ?? [])->map(fn (array $l): array => [
                'descripcion'      => $l['descripcion'] ?? '',
                'producto_id'      => $l['producto_id'] ?? null,
                'cantidad'         => $l['cantidad'] ?? 1,
                'precio_unitario'  => $l['precio_unitario'] ?? 0,
                'codigo_proveedor' => $l['codigo_proveedor'] ?? null,
                'fuente'           => $l['fuente'] ?? 'sin_coincidencia',
                'confianza'        => $l['confianza'] ?? 'baja',
            ])->values()->all(),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function opcionesListaCategoria(string $categoria, string $clave): array
    {
        $opciones = Catalogo::campos($categoria)[$clave]['opciones'] ?? [];

        return array_combine($opciones, $opciones) ?: [];
    }

    /**
     * @return array<int, string>
     */
    private function opcionesProductos(): array
    {
        return Ficha::query()->with('producto')->where('estado', Ficha::APROBADO)->get()
            ->mapWithKeys(fn (Ficha $f): array => [$f->product_id => $f->producto->name])
            ->sort()
            ->all();
    }

    /**
     * Líneas del comprobante que todavía no tienen un producto elegido.
     *
     * @return array<int, array<string, mixed>>
     */
    private function filasSinProducto(): array
    {
        return collect($this->data['lineas'] ?? [])
            ->filter(fn (array $linea): bool => blank($linea['producto_id'] ?? null))
            ->map(fn (array $linea): array => [
                'descripcion'   => (string) ($linea['descripcion'] ?? ''),
                'categoria'     => null,
                'producto'      => null,
                'marca'         => '',
                'detalle'       => '',
                'precio_compra' => (float) ($linea['precio_unitario'] ?? 0),
                'margen'        => 40,
            ])
            ->values()
            ->all();
    }

    private function asignarProductoALinea(string $descripcion, int $productoId): void
    {
        $buscada = mb_strtoupper(trim($descripcion), 'UTF-8');

        foreach ($this->data['lineas'] ?? [] as $clave => $linea) {
            $actual = mb_strtoupper(trim((string) ($linea['descripcion'] ?? '')), 'UTF-8');

            if ($actual === $buscada) {
                $this->data['lineas'][$clave]['producto_id'] = $productoId;
            }
        }
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function crearCompra(ComprobanteCompra $comprobante, array $datos): Move
    {
        $lineas = $datos['lineas'] ?? [];
        if (! $lineas) {
            throw new RuntimeException('El comprobante no tiene líneas.');
        }

        $companyId = Auth::user()?->default_company_id ?: Company::query()->value('id');
        $journal = Journal::query()->where('company_id', $companyId)->where('type', 'purchase')->first();
        $cuentaGasto = Account::query()->where('id', $journal?->default_account_id)->first()
            ?? Account::query()->where('account_type', 'expense')->orderBy('code')->first();
        $partner = Partner::query()->findOrFail($datos['partner_id']);
        $cuentaPorPagar = Account::query()->where('id', $partner->property_account_payable_id)->first()
            ?? Account::query()->where('account_type', 'liability_payable')->orderBy('code')->first();

        if (! $journal || ! $cuentaGasto || ! $cuentaPorPagar) {
            throw new RuntimeException('Falta configuración contable (diario de compras o cuentas).');
        }

        $moneda = $journal->currency_id ?: Company::query()->whereNotNull('currency_id')->value('currency_id');
        $referencia = $this->normalizarReferencia($datos['ref'] ?? null);
        $ingresaStock = (bool) ($datos['ingresa_stock'] ?? true);
        $distribucion = $this->distribuirImpuesto($lineas, $datos['subtotal'] ?? null, $datos['igv'] ?? null);
        [$impuesto, $cuentaIgv] = $distribucion['igv'] > 0
            ? $this->impuestoCompra($companyId)
            : [null, null];

        $yaRegistrada = Move::query()
            ->where('partner_id', $partner->id)
            ->where('reference', $referencia)
            ->whereIn('move_type', ['in_invoice', 'in_refund'])
            ->where('amount_total', $distribucion['total'])
            ->exists();

        if ($yaRegistrada) {
            throw new RuntimeException("Esta compra ({$referencia}) ya está registrada para este proveedor por el mismo total. Revisa antes de duplicarla.");
        }

        return DB::transaction(function () use ($comprobante, $datos, $distribucion, $referencia, $ingresaStock, $impuesto, $cuentaIgv, $companyId, $journal, $cuentaGasto, $cuentaPorPagar, $partner, $moneda): Move {
            $move = new Move;
            $move->move_type = 'in_invoice';
            $move->state = 'draft';
            $move->company_id = $companyId;
            $move->journal_id = $journal->id;
            $move->partner_id = $partner->id;
            $move->currency_id = $moneda;
            $move->invoice_date = $datos['invoice_date'];
            $move->invoice_date_due = $datos['invoice_date'];
            $move->date = $datos['invoice_date'];
            $move->reference = $referencia;
            $move->invoice_origin = $ingresaStock ? 'Comprobante escaneado' : 'Compra histórica (sin stock)';
            $move->save();

            foreach ($distribucion['lineas'] as $linea) {
                $producto = Product::query()->findOrFail($linea['producto_id']);
                $cantidad = (float) $linea['cantidad'];
                $importeNeto = (float) $linea['neto'];
                $precioNetoUnitario = $cantidad > 0 ? $importeNeto / $cantidad : 0.0;

                MoveLine::query()->create([
                    'move_id'         => $move->id,
                    'company_id'      => $companyId,
                    'journal_id'      => $journal->id,
                    'partner_id'      => $partner->id,
                    'account_id'      => $cuentaGasto->id,
                    'currency_id'     => $moneda,
                    'product_id'      => $producto->id,
                    'name'            => $producto->name,
                    'display_type'    => 'product',
                    'quantity'        => $cantidad,
                    'price_unit'      => $precioNetoUnitario,
                    'price_subtotal'  => $importeNeto,
                    'price_total'     => $importeNeto,
                    'debit'           => $importeNeto,
                    'credit'          => 0,
                    'balance'         => $importeNeto,
                    'amount_currency' => $importeNeto,
                    'tax_base_amount' => $importeNeto,
                ]);

                if (filled($linea['codigo_proveedor'] ?? null) || filled($linea['descripcion'] ?? null)) {
                    app(AliasService::class)->recordar($partner->id, $linea['codigo_proveedor'] ?? null, $linea['descripcion'] ?? null, $producto->id);
                }
            }

            $total = (float) $distribucion['total'];
            $subtotal = (float) $distribucion['subtotal'];
            $igv = (float) $distribucion['igv'];

            if ($igv > 0 && $impuesto && $cuentaIgv) {
                MoveLine::query()->create([
                    'move_id'         => $move->id,
                    'company_id'      => $companyId,
                    'journal_id'      => $journal->id,
                    'partner_id'      => $partner->id,
                    'account_id'      => $cuentaIgv->id,
                    'currency_id'     => $moneda,
                    'name'            => $impuesto->name,
                    'display_type'    => 'tax',
                    'tax_line_id'     => $impuesto->id,
                    'tax_group_id'    => $impuesto->tax_group_id,
                    'group_tax_id'    => $impuesto->tax_group_id,
                    'quantity'        => 1,
                    'price_unit'      => $igv,
                    'price_subtotal'  => $igv,
                    'price_total'     => $igv,
                    'debit'           => $igv,
                    'credit'          => 0,
                    'balance'         => $igv,
                    'amount_currency' => $igv,
                    'tax_base_amount' => $subtotal,
                ]);
            }

            MoveLine::query()->create([
                'move_id'                  => $move->id,
                'company_id'               => $companyId,
                'journal_id'               => $journal->id,
                'partner_id'               => $partner->id,
                'account_id'               => $cuentaPorPagar->id,
                'currency_id'              => $moneda,
                'name'                     => $referencia,
                'display_type'             => 'payment_term',
                'quantity'                 => 1,
                'price_unit'               => -$total,
                'price_subtotal'           => -$total,
                'price_total'              => -$total,
                'debit'                    => 0,
                'credit'                   => $total,
                'balance'                  => -$total,
                'amount_currency'          => -$total,
                'amount_residual'          => $total,
                'amount_residual_currency' => $total,
            ]);

            $move->amount_untaxed = $subtotal;
            $move->amount_tax = $igv;
            $move->amount_total = $total;
            $move->amount_residual = $total;
            $move->save();

            if ($ingresaStock) {
                app(RecepcionCompraService::class)->registrar($move, collect($distribucion['lineas'])->map(fn (array $l): array => [
                    'product_id' => (int) $l['producto_id'],
                    'cantidad'   => (float) $l['cantidad'],
                    'precio'     => (float) $l['precio_neto_unitario'],
                ])->all());
            }

            $this->adjuntar($move, $comprobante);

            $comprobante->update([
                'status'        => ComprobanteCompra::CONFIRMADO,
                'ingresa_stock' => $ingresaStock,
                'move_id'       => $move->id,
            ]);

            return $move;
        });
    }

    private function normalizarReferencia(mixed $valor): ?string
    {
        $texto = strtoupper(trim((string) ($valor ?? '')));
        if ($texto === '') {
            return null;
        }

        if (preg_match('/^([A-Z]+)(\d+)-0*(\d+)$/', $texto, $m)) {
            $serie = $m[1].str_pad($m[2], max(0, 4 - strlen($m[1])), '0', STR_PAD_LEFT);

            return $serie.'-'.(int) $m[3];
        }

        if (preg_match('/^([A-Z0-9]+)-0*(\d+)$/', $texto, $m)) {
            return $m[1].'-'.(int) $m[2];
        }

        return $texto;
    }

    /**
     * Separa el precio mostrado (con IGV) en neto e impuesto por línea.
     * Si la factura trae subtotal/IGV impresos, se respeta ese subtotal ajustando la línea mayor.
     *
     * @param  array<int, array<string, mixed>>  $lineas
     * @return array{subtotal: float, igv: float, total: float, lineas: array<int, array<string, mixed>>}
     */
    private function distribuirImpuesto(array $lineas, mixed $subtotalManual, mixed $igvManual): array
    {
        $tasa = (float) config('peru.igv_tasa', 0.18);
        $calculadas = [];
        $totalBruto = 0.0;

        foreach ($lineas as $linea) {
            $cantidad = (float) ($linea['cantidad'] ?? 0);
            $bruto = round($cantidad * (float) ($linea['precio_unitario'] ?? 0), 2);
            $neto = round($bruto / (1 + $tasa), 2);
            $totalBruto += $bruto;

            $calculadas[] = $linea + [
                'bruto'                => $bruto,
                'neto'                 => $neto,
                'impuesto'             => round($bruto - $neto, 2),
                'precio_neto_unitario' => $cantidad > 0 ? $neto / $cantidad : 0.0,
            ];
        }

        $netoTotal = round(array_sum(array_column($calculadas, 'neto')), 2);
        $subtotal = filled($subtotalManual) ? round((float) $subtotalManual, 2) : $netoTotal;
        $diferencia = round($subtotal - $netoTotal, 2);

        if ($diferencia !== 0.0 && $calculadas) {
            $indiceMayor = (int) collect($calculadas)->pluck('bruto')->search(collect($calculadas)->pluck('bruto')->max());
            $calculadas[$indiceMayor]['neto'] = round($calculadas[$indiceMayor]['neto'] + $diferencia, 2);
            $calculadas[$indiceMayor]['impuesto'] = round($calculadas[$indiceMayor]['bruto'] - $calculadas[$indiceMayor]['neto'], 2);
            $calculadas[$indiceMayor]['precio_neto_unitario'] = ((float) $calculadas[$indiceMayor]['cantidad'] ?? 0) > 0
                ? $calculadas[$indiceMayor]['neto'] / (float) $calculadas[$indiceMayor]['cantidad']
                : 0.0;
            $netoTotal = $subtotal;
        }

        $igv = filled($igvManual) ? round((float) $igvManual, 2) : round($totalBruto - $netoTotal, 2);

        if (abs(($netoTotal + $igv) - $totalBruto) > 0.05) {
            throw new RuntimeException('Subtotal + IGV no coincide con el total de las líneas. Revisa los montos ingresados.');
        }

        return [
            'subtotal' => $netoTotal,
            'igv'      => $igv,
            'total'    => round($totalBruto, 2),
            'lineas'   => $calculadas,
        ];
    }

    /**
     * Impuesto de compra y su cuenta contable (partición de la factura, o cuenta IGV del plan).
     *
     * @return array{0: Tax|null, 1: Account|null}
     */
    private function impuestoCompra(int $companyId): array
    {
        $tax = Tax::query()
            ->where('company_id', $companyId)
            ->where('name', 'IGV 18% (Compra)')
            ->first()
            ?? Tax::query()
                ->where('company_id', $companyId)
                ->where('amount', 18)
                ->first()
            ?? Tax::query()->where('name', 'IGV 18% (Compra)')->first();

        $cuenta = $tax?->invoiceRepartitionLines()
            ->where('repartition_type', 'tax')
            ->with('account')
            ->first()?->account
            ?? Account::query()->where('code', '2105')->first()
            ?? Account::query()->where('name', 'like', '%IGV%')->orderBy('code')->first();

        if (! $tax || ! $cuenta) {
            throw new RuntimeException('Falta configurar el impuesto IGV de compra o su cuenta contable.');
        }

        return [$tax, $cuenta];
    }

    private function adjuntar(Move $move, ComprobanteCompra $comprobante): void
    {
        $disco = Storage::disk('local');
        if (! $disco->exists($comprobante->file_path)) {
            return;
        }

        $move->attachments()->create([
            'company_id'         => $move->company_id,
            'creator_id'         => Auth::id(),
            'file_size'          => $disco->size($comprobante->file_path),
            'name'               => $comprobante->original_name,
            'file_path'          => $comprobante->file_path,
            'original_file_name' => $comprobante->original_name,
            'mime_type'          => $comprobante->mime_type ?: 'application/octet-stream',
        ]);
    }

    public function comprobanteActual(): ?ComprobanteCompra
    {
        return $this->comprobanteId
            ? ComprobanteCompra::query()->find($this->comprobanteId)
            : null;
    }

    private function comprobante(): ComprobanteCompra
    {
        return ComprobanteCompra::query()->findOrFail($this->comprobanteId);
    }
}
