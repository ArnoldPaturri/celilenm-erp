<?php

namespace Webkul\Peru\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;
use Webkul\Account\Models\Move;
use Webkul\Account\Models\Partner;
use Webkul\Peru\Filament\Clusters\Peru;
use Webkul\Peru\Models\CompanyProfile;
use Webkul\Peru\Services\SireService;
use Webkul\Support\Support\AccesoAdministrador;

class SireReports extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static ?string $navigationLabel = 'Compras y Ventas SIRE';

    protected static ?string $title = 'Compras y Ventas (SIRE)';

    protected static ?string $cluster = Peru::class;

    protected static ?int $navigationSort = 20;

    protected string $view = 'peru::filament.pages.sire-reports';

    public ?string $periodo = null;

    public ?string $archivo_tipo = 'compra';

    public ?string $archivo_fecha = null;

    public ?string $archivo_doc = null;

    public ?string $archivo_serie_numero = null;

    /** @var array<string, mixed>|null */
    public ?array $rvie = null;

    /** @var array<string, mixed>|null */
    public ?array $rce = null;

    /** @var array<int, array<string, mixed>> */
    public array $ventasErp = [];

    /** @var array<int, array<string, mixed>> */
    public array $comprasErp = [];

    public static function canAccess(): bool
    {
        return AccesoAdministrador::permitido();
    }

    public function mount(): void
    {
        $this->periodo = now()->subMonth()->format('Ym');
        $this->archivo_fecha = now()->format('Y-m-d');
        $this->form->fill(['periodo' => $this->periodo]);
        $this->cargarReportes();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('cargar')
                ->label('Cargar reportes')
                ->icon('heroicon-o-arrow-path')
                ->action('cargarReportes'),
            Action::make('conciliarAhora')
                ->label('Conciliar ahora')
                ->icon('heroicon-o-document-magnifying-glass')
                ->color('warning')
                ->requiresConfirmation()
                ->modalDescription('Genera la conciliación RVIE y RCE para el periodo indicado usando los archivos SIRE ya descargados.')
                ->action('conciliarAhora'),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Periodo')
                    ->description('Selecciona el periodo AAAAMM (ejemplo: 202611). Se muestran los últimos reportes de conciliación guardados.')
                    ->schema([
                        TextInput::make('periodo')
                            ->label('Periodo (AAAAMM)')
                            ->required()
                            ->regex('/^\d{6}$/')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state): void {
                                $this->periodo = is_string($state) ? $state : $this->periodo;
                                $this->cargarReportes();
                            }),
                    ])->columns(2),
            ]);
    }

    public function cargarReportes(): void
    {
        $data = $this->form->getState();
        $this->periodo = $data['periodo'] ?? $this->periodo;

        $profile = $this->getProfile();
        if (! $profile || ! $this->periodo) {
            $this->rvie = null;
            $this->rce = null;
            $this->ventasErp = [];
            $this->comprasErp = [];

            return;
        }

        $this->rvie = $this->enriquecerNombres($this->leerUltimoReporte($profile, $this->periodo, 'rvie-conciliacion'));
        $this->rce = $this->enriquecerNombres($this->leerUltimoReporte($profile, $this->periodo, 'rce-conciliacion'));
        $this->ventasErp = $this->leerMovimientosErp($profile, (string) $this->periodo, ['out_invoice', 'out_refund']);
        $this->comprasErp = $this->leerMovimientosErp($profile, (string) $this->periodo, ['in_invoice', 'in_refund']);
    }

    public function conciliarAhora(): void
    {
        $data = $this->form->getState();
        $this->periodo = $data['periodo'] ?? $this->periodo;

        $profile = $this->getProfile();
        if (! $profile) {
            Notification::make()->title('No hay empresa configurada')->danger()->send();

            return;
        }

        try {
            $service = app(SireService::class);
            $errores = [];

            try {
                $service->reconciliarRvie($profile, (string) $this->periodo);
            } catch (\Throwable $e) {
                $errores[] = 'RVIE: '.$e->getMessage();
            }

            try {
                $service->reconciliarRce($profile, (string) $this->periodo);
            } catch (\Throwable $e) {
                $errores[] = 'RCE: '.$e->getMessage();
            }

            $this->cargarReportes();

            if ($errores) {
                Notification::make()
                    ->title('Conciliación con observaciones')
                    ->body(implode("\n", $errores))
                    ->warning()
                    ->persistent()
                    ->send();

                return;
            }

            Notification::make()->title('Conciliación actualizada')->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('No se pudo conciliar')->body($e->getMessage())->danger()->persistent()->send();
        }
    }

    public function nombreArchivoSugerido(): string
    {
        $tipo = in_array($this->archivo_tipo, ['compra', 'venta'], true) ? $this->archivo_tipo : 'comprobante';
        $fecha = trim((string) $this->archivo_fecha);
        $doc = preg_replace('/[^0-9A-Za-z]/', '', (string) $this->archivo_doc) ?: 'SIN-DOC';
        $num = preg_replace('/[^0-9A-Za-z-]/', '', (string) $this->archivo_serie_numero) ?: 'SIN-NUMERO';

        $periodo = '';
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fecha, $m)) {
            $periodo = $m[1].'-'.$m[2];
            $fechaFmt = $fecha;
        } elseif (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $fecha, $m)) {
            $periodo = $m[3].'-'.$m[2];
            $fechaFmt = $m[3].'-'.$m[2].'-'.$m[1];
        } else {
            $fechaFmt = $fecha !== '' ? preg_replace('/[^0-9A-Za-z-]/', '', $fecha) : now()->format('Y-m-d');
            $periodo = substr($fechaFmt, 0, 7);
        }

        return strtolower($periodo.'_'.$doc.'_'.$num.'_'.$tipo);
    }

    public function getProfile(): ?CompanyProfile
    {
        $user = auth()->user();

        return CompanyProfile::query()
            ->when($user?->default_company_id, fn ($q) => $q->where('company_id', $user->default_company_id))
            ->first()
            ?? CompanyProfile::query()->first();
    }

    /**
     * @param  array<string, mixed>|null  $report
     * @return array<string, mixed>|null
     */
    private function enriquecerNombres(?array $report): ?array
    {
        if (! $report) {
            return null;
        }

        $docs = collect($report['faltan_en_erp'] ?? [])->pluck('ruc')->filter()->unique()->values();
        $partners = Partner::query()
            ->whereIn('tax_id', $docs->all())
            ->get(['tax_id', 'name'])
            ->keyBy('tax_id');

        $report['faltan_en_erp'] = collect($report['faltan_en_erp'] ?? [])->map(function (array $row) use ($partners): array {
            $doc = $row['ruc'] ?? '';
            $row['partner_name'] = $row['cliente_nombre'] ?? ($partners[$doc]->name ?? null);

            return $row;
        })->all();

        return $report;
    }

    /**
     * @param  array<int, string>  $moveTypes
     * @return array<int, array<string, mixed>>
     */
    public function leerMovimientosErp(CompanyProfile $profile, string $periodo, array $moveTypes): array
    {
        $moves = Move::query()
            ->with(['lines.product', 'partner'])
            ->where('company_id', $profile->company_id)
            ->whereIn('move_type', $moveTypes)
            ->whereMonth('invoice_date', (int) substr($periodo, 4, 2))
            ->whereYear('invoice_date', (int) substr($periodo, 0, 4))
            ->where('state', '!=', 'cancel')
            ->orderBy('invoice_date')
            ->orderBy('id')
            ->get();

        return $moves->map(function ($move): array {
            $lines = $move->lines
                ->filter(fn ($line): bool => (($line->display_type->value ?? $line->display_type) === 'product') || ($line->product_id && ! $line->display_type))
                ->map(fn ($line): array => [
                    'producto'        => $line->product?->name ?? $line->name ?? '-',
                    'cantidad'        => (float) $line->quantity,
                    'precio_unitario' => (float) $line->price_unit,
                    'total'           => (float) ($line->price_total ?? $line->price_subtotal ?? 0),
                ])->values()->all();

            return [
                'fecha'     => optional($move->invoice_date)->format('d/m/Y'),
                'documento' => $move->name ?: ($move->reference ?: 'Borrador #'.$move->id),
                'partner'   => $move->partner?->name ?? '-',
                'estado'    => $move->state->value ?? (string) $move->state,
                'total'     => (float) $move->amount_total,
                'lineas'    => $lines,
            ];
        })->values()->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function leerUltimoReporte(CompanyProfile $profile, string $periodo, string $kind): ?array
    {
        $dir = 'peru/sire/'.($profile->ruc ?? 'sin-ruc');
        $disk = Storage::disk('local');

        if (! $disk->exists($dir)) {
            return null;
        }

        $file = collect($disk->files($dir))
            ->filter(fn (string $file): bool => str_contains($file, '-'.$periodo.'-'.$kind.'.json'))
            ->sortDesc()
            ->first();

        if (! $file) {
            return null;
        }

        $json = json_decode((string) $disk->get($file), true);

        return is_array($json) ? $json + ['_archivo' => $file] : null;
    }
}
