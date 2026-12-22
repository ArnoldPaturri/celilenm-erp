<?php

namespace Webkul\Protectores\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Throwable;
use Webkul\PointOfSale\Facades\PointOfSale;
use Webkul\PointOfSale\Filament\Admin\Pages\Registers;
use Webkul\PointOfSale\Models\Session;
use Webkul\Protectores\Filament\Clusters\Protectores;
use Webkul\Support\Support\AccesoAdministrador;

class CajaDelDia extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Caja del día';

    protected static ?string $title = 'Caja del día';

    protected static ?string $cluster = Protectores::class;

    protected static ?int $navigationSort = 82;

    protected string $view = 'protectores::caja-del-dia';

    public static function canAccess(): bool
    {
        return AccesoAdministrador::permitido();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('cerrar')
                ->label('Cerrar caja')
                ->icon('heroicon-o-lock-closed')
                ->color('danger')
                ->visible(fn (): bool => $this->sesion() !== null)
                ->requiresConfirmation()
                ->modalHeading('Cerrar la caja del día')
                ->modalDescription('Cuenta el dinero de la caja y escríbelo aquí. Si el monto no coincide con lo esperado, quedará anotada la diferencia.')
                ->modalSubmitActionLabel('Sí, cerrar caja')
                ->fillForm(fn (): array => [
                    'cash_balance_end_real' => round($this->sesion()?->expectedCashBalance() ?? 0, 2),
                ])
                ->schema([
                    TextInput::make('cash_balance_end_real')
                        ->label('Efectivo contado (S/)')
                        ->helperText(fn (): string => 'El sistema espera S/ '.number_format($this->sesion()?->expectedCashBalance() ?? 0, 2).'.')
                        ->numeric()
                        ->minValue(0)
                        ->required(),
                    Textarea::make('closing_notes')
                        ->label('Notas del cierre (opcional)')
                        ->rows(2),
                ])
                ->action(function (array $data): void {
                    abort_unless(AccesoAdministrador::permitido(), 403);

                    $sesion = $this->sesion();

                    if (! $sesion) {
                        Notification::make()->title('No hay caja abierta')->warning()->send();

                        return;
                    }

                    try {
                        PointOfSale::closeSessionWithAccounting(
                            $sesion,
                            (float) $data['cash_balance_end_real'],
                            $data['closing_notes'] ?? null,
                        );

                        Notification::make()
                            ->title('Caja cerrada')
                            ->body('Se guardó el cierre y el asiento contable del día.')
                            ->success()
                            ->send();
                    } catch (Throwable $exception) {
                        Notification::make()
                            ->title('No se pudo cerrar la caja')
                            ->body($exception->getMessage())
                            ->danger()
                            ->persistent()
                            ->send();

                        return;
                    }

                    $this->redirect(self::getUrl(panel: 'admin'));
                }),
        ];
    }

    protected function getViewData(): array
    {
        $sesion = $this->sesion();
        $ordenes = $sesion
            ? $sesion->orders()->with('payments.paymentMethod')->orderByDesc('id')->get()
            : collect();

        $pagos = $sesion
            ? $sesion->payments()->with('paymentMethod')->get()
                ->reject(fn ($pago): bool => (bool) $pago->is_change)
                ->groupBy(fn ($pago): string => $pago->paymentMethod?->name ?? 'Otro')
                ->map(fn ($grupo, string $metodo): array => [
                    'metodo' => $metodo,
                    'total'  => (float) $grupo->sum('amount'),
                ])
                ->values()
                ->all()
            : [];

        return [
            'sesion'        => $sesion,
            'ordenes'       => $ordenes,
            'pagos'         => $pagos,
            'esperado'      => $sesion ? (float) $sesion->expectedCashBalance() : 0.0,
            'totalCobrado'  => $sesion ? (float) $sesion->total_payments_amount : 0.0,
            'urlAbrirCaja'  => Registers::getUrl(panel: 'admin'),
        ];
    }

    private function sesion(): ?Session
    {
        return Session::query()
            ->where('state', 'opened')
            ->latest('id')
            ->first();
    }
}
